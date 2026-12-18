<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\CalculPrix;
use App\CalculRemboursement;
use App\Database;
use App\Disponibilite;

Flight::set('flight.views.path', __DIR__ . '/../views');

/** Réaffiche la page avec les réservations actualisées. */
$afficherAccueil = static function (?string $message, string $type, array $saisie, string $dateJour): void {
    $pdo = Database::connexion();
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
};

/** Valide strictement une date AAAA-MM-JJ. */
$dateValide = static function (string $date): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
        return false;
    }
    $objet = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
    $erreurs = DateTimeImmutable::getLastErrors();

    return $objet !== false
        && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0))
        && $objet->format('Y-m-d') === $date;
};

Flight::route('GET /', function () use ($afficherAccueil): void {
    $afficherAccueil(null, 'succes', [], '2026-03-02');
});

// T1 à T5 : réservation, validations R1 à R4 et calcul R5 à R7.
Flight::route('POST /reserver', function () use ($afficherAccueil, $dateValide): void {
    $donnees = Flight::request()->data->getData();
    $clientSaisi = (string) ($donnees['client'] ?? '');
    $client = trim($clientSaisi);
    $menu = (string) ($donnees['menu'] ?? '');
    $couvertsSaisis = (string) ($donnees['couverts'] ?? '');
    $couvertsTexte = trim($couvertsSaisis);
    $dateDebut = (string) ($donnees['date_debut'] ?? '');
    $dateFin = (string) ($donnees['date_fin'] ?? '');
    $dateJour = (string) ($donnees['date_jour'] ?? '2026-03-02');

    $saisie = [
        'client' => $clientSaisi,
        'menu' => $menu,
        'couverts' => $couvertsSaisis,
        'date_debut' => $dateDebut,
        'date_fin' => $dateFin,
    ];
    $refuser = static function (string $message) use ($afficherAccueil, $saisie, $dateJour): void {
        $afficherAccueil($message, 'erreur', $saisie, $dateJour);
    };

    // R1 : nom, couverts et existence du menu.
    if ($client === '' || mb_strlen($client, 'UTF-8') > 40) {
        $refuser('R1 : le nom du client doit contenir de 1 à 40 caractères.');
        return;
    }
    if (!preg_match('/^[0-9]+$/D', $couvertsTexte) || (int) $couvertsTexte < 1 || (int) $couvertsTexte > 50) {
        $refuser('R1 : les couverts doivent être un entier de 1 à 50.');
        return;
    }
    $couverts = (int) $couvertsTexte;

    $pdo = Database::connexion();
    $stmtMenu = $pdo->prepare('SELECT prix FROM menus WHERE code = :menu');
    $stmtMenu->execute([':menu' => $menu]);
    $prixMenu = $stmtMenu->fetchColumn();
    if ($prixMenu === false) {
        $refuser('R1 : le menu choisi n’existe pas.');
        return;
    }
    $prixCouvert = (int) $prixMenu;

    // R2 : format réel, ordre et durée des dates.
    if (!$dateValide($dateDebut) || !$dateValide($dateFin) || !$dateValide($dateJour)) {
        $refuser('R2 : les dates doivent être valides au format AAAA-MM-JJ.');
        return;
    }
    $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut, new DateTimeZone('UTC'));
    $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin, new DateTimeZone('UTC'));
    if ($fin < $debut) {
        $refuser('R2 : la date de fin ne peut pas précéder la date de début.');
        return;
    }
    $duree = (int) $debut->diff($fin)->days + 1;
    if ($duree > 5) {
        $refuser('R2 : une réservation ne peut pas dépasser 5 jours.');
        return;
    }

    // R3 : au moins deux jours de préparation.
    $erreurR3 = Disponibilite::verifierDelai($dateDebut, $dateJour);
    if ($erreurR3 !== null) {
        $refuser($erreurR3);
        return;
    }

    // R4 : capacité de 120 couverts par jour, les annulations sont ignorées.
    $erreurR4 = Disponibilite::verifierDisponibilite($pdo, $dateDebut, $dateFin, $couverts);
    if ($erreurR4 !== null) {
        $refuser($erreurR4);
        return;
    }

    // T5 : R5, R6 et R7. Le montant est calculé seulement après R1-R4.
    $montant = CalculPrix::calculer($prixCouvert, $couverts, $dateDebut, $dateFin, $dateJour);

    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, :montant, 'confirmee', :date_reservation)"
    );
    $stmt->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':montant' => $montant,
        ':date_reservation' => $dateJour,
    ]);

    $afficherAccueil(
        'Réservation enregistrée. Montant à payer : ' . number_format($montant, 0, ',', ' ') . ' Ar.',
        'succes',
        [],
        $dateJour
    );
});

// T6 : annulation d'une réservation selon R8.
Flight::route('POST /annuler/@id', function (string $id) use ($afficherAccueil, $dateValide): void {
    $donnees = Flight::request()->data->getData();
    $dateJour = (string) ($donnees['date_jour'] ?? '2026-03-02');

    $refuser = static function (string $message) use ($afficherAccueil, $dateJour): void {
        $afficherAccueil($message, 'erreur', [], $dateJour);
    };

    // R8 : date de référence obligatoire et valide.
    if (!$dateValide($dateJour)) {
        $refuser('R8 : la date du jour doit être valide au format AAAA-MM-JJ.');
        return;
    }

    if (!ctype_digit($id) || (int) $id < 1) {
        $refuser('R8 : le numéro de réservation est inconnu.');
        return;
    }

    $pdo = Database::connexion();
    $stmt = $pdo->prepare('SELECT id, montant, statut, date_debut FROM reservations WHERE id = :id');
    $stmt->execute([':id' => (int) $id]);
    $reservation = $stmt->fetch();

    if ($reservation === false) {
        $refuser('R8 : cette réservation n’existe pas.');
        return;
    }
    if ($reservation['statut'] === 'annulee') {
        $refuser('R8 : cette réservation est déjà annulée.');
        return;
    }

    $jour = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);
    $debut = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $reservation['date_debut']);
    if ($jour === false || $debut === false) {
        $refuser('R8 : la date de début de la réservation est invalide.');
        return;
    }

    // Écart signé : négatif si la réservation a déjà commencé.
    $ecart = (int) $jour->diff($debut)->format('%r%a');
    $pourcentage = CalculRemboursement::pourcentage($ecart);
    if ($pourcentage === null) {
        $refuser('R8 : cette réservation a déjà commencé ; son annulation est refusée.');
        return;
    }

    $montant = (int) $reservation['montant'];
    $remboursement = CalculRemboursement::calculer($montant, $pourcentage);

    $maj = $pdo->prepare(
        "UPDATE reservations
         SET statut = 'annulee', date_annulation = :date_annulation, remboursement = :remboursement
         WHERE id = :id AND statut = 'confirmee'"
    );
    $maj->execute([
        ':date_annulation' => $dateJour,
        ':remboursement' => $remboursement,
        ':id' => (int) $id,
    ]);

    if ($maj->rowCount() !== 1) {
        $refuser('R8 : cette réservation n’a pas pu être annulée. Vérifiez son statut.');
        return;
    }

    $afficherAccueil(
        'Réservation n° ' . (int) $id . ' annulée. Remboursement : '
            . number_format($remboursement, 0, ',', ' ') . ' Ar (' . $pourcentage . ' %).',
        'succes',
        [],
        $dateJour
    );
});

Flight::start();
