<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

/** Règles R3 et R4 : délai de préparation et capacité quotidienne. */
final class Disponibilite
{
    public static function verifierDelai(string $dateDebut, string $dateJour): ?string
    {
        $debut = self::dateValide($dateDebut);
        $jour = self::dateValide($dateJour);

        if ($debut === null || $jour === null) {
            return 'R3 : la date du jour ou la date de début est invalide.';
        }

        $ecart = (int) $jour->diff($debut)->format('%r%a');
        if ($ecart < 2) {
            return 'R3 : le premier jour doit être au moins 2 jours après la date du jour.';
        }

        return null;
    }

    public static function verifierDisponibilite(
        PDO $pdo,
        string $dateDebut,
        string $dateFin,
        int $couverts
    ): ?string {
        $debut = self::dateValide($dateDebut);
        $fin = self::dateValide($dateFin);

        if ($debut === null || $fin === null || $fin < $debut) {
            return 'R4 : la période demandée est invalide.';
        }

        $requete = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour
               AND date_fin >= :jour"
        );

        for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            $date = $jour->format('Y-m-d');
            $requete->execute([':jour' => $date]);
            $dejaReserves = (int) $requete->fetchColumn();

            if ($dejaReserves + $couverts > 120) {
                return 'R4 : la capacité maximale de 120 couverts est dépassée le ' . $date . '.';
            }
        }

        return null;
    }

    private static function dateValide(string $date): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            return null;
        }

        $objet = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $erreurs = DateTimeImmutable::getLastErrors();

        if ($objet === false) {
            return null;
        }
        if ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0)) {
            return null;
        }

        return $objet->format('Y-m-d') === $date ? $objet : null;
    }
}
