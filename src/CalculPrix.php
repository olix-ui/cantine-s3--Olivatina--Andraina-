<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;

/** Calcul du prix selon R5, R6 et R7. Tous les montants restent des entiers. */
final class CalculPrix
{
    public static function calculer(
        int $prixCouvert,
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour
    ): int {
        if ($prixCouvert <= 0 || $couverts <= 0) {
            throw new InvalidArgumentException('Le prix et les couverts doivent être positifs.');
        }

        $debut = self::convertirDate($dateDebut);
        $fin = self::convertirDate($dateFin);
        $jour = self::convertirDate($dateJour);

        if ($debut === null || $fin === null || $jour === null || $fin < $debut) {
            throw new InvalidArgumentException('Les dates fournies au calcul du prix sont invalides.');
        }

        // R5 : prix de base = nombre de repas × prix d'un couvert.
        $nombreJours = (int) $debut->diff($fin)->days + 1;
        $nombreRepas = $couverts * $nombreJours;
        $montant = $nombreRepas * $prixCouvert;

        // R5 : majoration de 10 % si le début est dans 2 à 4 jours.
        $ecart = (int) $jour->diff($debut)->format('%r%a');
        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : remise de 10 % à partir de 100 repas.
        if ($nombreRepas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // R7 : arrondi à la centaine supérieure, sans changer un montant déjà rond.
        return intdiv($montant + 99, 100) * 100;
    }

    private static function convertirDate(string $date): ?DateTimeImmutable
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
