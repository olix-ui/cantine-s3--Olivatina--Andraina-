<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Disponibilite;
use App\Database;
use App\CalculPrix;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $clientSaisi = (string) ($donnees['client'] ?? '');
    $client = trim($clientSaisi);
    $menu = (string) ($donnees['menu'] ?? '');
    $couvertsSaisis = (string) ($donnees['couverts'] ?? '');
    $couvertsTexte = trim($couvertsSaisis);
    $dateDebut = (string) ($donnees['date_debut'] ?? '');
    $dateFin = (string) ($donnees['date_fin'] ?? '');
    $dateJour = (string) ($donnees['date_jour'] ?? '2026-03-02');

    $pdo = Database::connexion();

    $afficherPage = static function (?string $message, string $type, array $saisie) use ($pdo, $dateJour): void {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $dateJour,
        ]);
    };

    $saisie = [
        'client' => $clientSaisi,
        'menu' => $menu,
        'couverts' => $couvertsSaisis,
        'date_debut' => $dateDebut,
        'date_fin' => $dateFin,
    ];

    if ($client === '' || mb_strlen($client, 'UTF-8') > 40) {
        $afficherPage('R1 : le nom du client doit contenir de 1 à 40 caractères.', 'erreur', $saisie);
        return;
    }

    if (!preg_match('/^[0-9]+$/D', $couvertsTexte) || (int) $couvertsTexte < 1 || (int) $couvertsTexte > 50) {
        $afficherPage('R1 : les couverts doivent être un entier de 1 à 50.', 'erreur', $saisie);
        return;
    }
    $couverts = (int) $couvertsTexte;

$stmtMenu = $pdo->prepare(
    'SELECT prix FROM menus WHERE code = :menu'
);

$stmtMenu->execute([':menu' => $menu]);

$prixMenu = $stmtMenu->fetchColumn();

if ($prixMenu === false) {
    $afficherPage(
        'R1 : le menu choisi n’existe pas.',
        'erreur',
        $saisie
    );
    return;
}

$prixCouvert = (int) $prixMenu;

    $formatDateValide = static function (string $date): bool {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            return false;
        }

        $dateParsee = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
        $erreurs = DateTimeImmutable::getLastErrors();

        return $dateParsee !== false
            && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0))
            && $dateParsee->format('Y-m-d') === $date;
    };

    if (!$formatDateValide($dateDebut) || !$formatDateValide($dateFin)) {
        $afficherPage('R2 : les dates doivent être valides au format AAAA-MM-JJ.', 'erreur', $saisie);
        return;
    }

    $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut, new DateTimeZone('UTC'));
    $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin, new DateTimeZone('UTC'));
    if ($fin < $debut) {
        $afficherPage('R2 : la date de fin ne peut pas précéder la date de début.', 'erreur', $saisie);
        return;
    }

    $duree = (int) $debut->diff($fin)->days + 1;
    if ($duree > 5) {
        $afficherPage('R2 : une réservation ne peut pas dépasser 5 jours.', 'erreur', $saisie);
        return;
    }

    $erreurR3 = Disponibilite::verifierDelai($dateDebut, $dateJour);
    if ($erreurR3 !== null) {
        $afficherPage($erreurR3, 'erreur', $saisie);
        return;
    }

    $erreurR4 = Disponibilite::verifierDisponibilite($pdo, $dateDebut, $dateFin, $couverts);
    if ($erreurR4 !== null) {
        $afficherPage($erreurR4, 'erreur', $saisie);
        return;
    }


if ($erreurR3 !== null) {
    $afficherPage($erreurR3, 'erreur', $saisie);
    return;
}


$erreurR4 = Disponibilite::verifierDisponibilite(
    $pdo,
    $dateDebut,
    $dateFin,
    $couverts
);

if ($erreurR4 !== null) {
    $afficherPage($erreurR4, 'erreur', $saisie);
    return;
}
=======
    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, 0, 'confirmee', :date_reservation)"
    );
    $stmt->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':date_reservation' => $dateJour,
    ]);


$montant = CalculPrix::calculer(
    $prixCouvert,
    $couverts,
    $dateDebut,
    $dateFin,
    $dateJour
);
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

   $afficherPage(
    'Réservation enregistrée. Montant à payer : '
        . number_format($montant, 0, ',', ' ')
        . ' Ar.',
    'succes',
    []
);
});

Flight::start();
