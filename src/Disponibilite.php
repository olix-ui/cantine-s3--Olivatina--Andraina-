<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

class Disponibilite
{
    public static function verifierDelai(string $dateDebut, string $dateJour): ?string
    {
        $jour  = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);
        $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);

        if (!$jour || !$debut) {
            return 'R3 : date invalide.';
        }

        return $debut < $jour->modify('+2 days')
            ? 'R3 : la réservation doit commencer au moins deux jours après la date du jour.'
            : null;
    }

    public static function verifierDisponibilite(PDO $pdo, string $dateDebut, string $dateFin, int $couverts): ?string
    {
        $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
        $fin   = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);

        if (!$debut || !$fin || $fin < $debut) {
            return 'R4 : période invalide.';
        }

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour_fin
               AND date_fin >= :jour_debut"
        );

        for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            $date = $jour->format('Y-m-d');
            $stmt->execute([
                ':jour_debut' => $date,
                ':jour_fin'   => $date,
            ]);

            $total = (int) $stmt->fetchColumn() + $couverts;

            if ($total > 120) {
                return "R4 : capacité dépassée le $date ($total couverts pour 120 disponibles).";
            }
        }

        return null;
    }
}
