<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;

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
            throw new InvalidArgumentException(
                'Le prix et les couverts doivent être positifs.'
            );
        }

        $debut = self::convertirDate($dateDebut);
        $fin = self::convertirDate($dateFin);
        $jour = self::convertirDate($dateJour);

        if ($debut === null || $fin === null || $jour === null) {
            throw new InvalidArgumentException('Date invalide.');
        }

        if ($fin < $debut) {
            throw new InvalidArgumentException(
                'La date de fin précède la date de début.'
            );
        }

        $nombreJours = (int) $debut->diff($fin)->days + 1;

        $nombreRepas = $couverts * $nombreJours;
        $montant = $nombreRepas * $prixCouvert;

        $ecart = (int) $jour->diff($debut)->format('%r%a');

        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        if ($nombreRepas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        $montant = intdiv($montant + 99, 100) * 100;

        return $montant;
    }

    private static function convertirDate(string $date): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            return null;
        }

        $dateConvertie = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $erreurs = DateTimeImmutable::getLastErrors();

        if ($dateConvertie === false) {
            return null;
        }

        if (
            $erreurs !== false
            && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0)
        ) {
            return null;
        }

        if ($dateConvertie->format('Y-m-d') !== $date) {
            return null;
        }

        return $dateConvertie;
    }
}
