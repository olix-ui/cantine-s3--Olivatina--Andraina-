<?php
declare(strict_types=1);

namespace App;

/** Barème de remboursement de la règle R8. */
final class CalculRemboursement
{
    /**
     * Retourne le taux de remboursement, ou null si la réservation a commencé.
     */
    public static function pourcentage(int $ecartJours): ?int
    {
        if ($ecartJours < 0) {
            return null;
        }
        if ($ecartJours >= 7) {
            return 100;
        }
        if ($ecartJours >= 3) {
            return 50;
        }

        return 0;
    }

    /** Calcule un remboursement entier en Ariary. */
    public static function calculer(int $montant, int $pourcentage): int
    {
        if ($montant < 0 || !in_array($pourcentage, [0, 50, 100], true)) {
            throw new \InvalidArgumentException('Montant ou taux de remboursement invalide.');
        }

        return intdiv($montant * $pourcentage, 100);
    }
}
