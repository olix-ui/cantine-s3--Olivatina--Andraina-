<?php

declare(strict_types=1);

// Tests T3 : R3 (délai de préparation) et R4 (disponibilité).
// Lancer avec : php tests/test-t3.php
// Utilise une base en mémoire recréée à partir de schema.sql + seed.sql :
// aucun test n'influence les autres et data/cantine.db n'est jamais touchée.

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;

const JOUR = '2026-03-02';   // date du jour de tous les jeux d'essai

$total = 0;
$echecs = 0;

/**
 * @param string  $id       numéro du cas (N1-xx ou texte libre)
 * @param string  $libelle  description courte
 * @param ?string $obtenu   message renvoyé par la méthode (null = accepté)
 * @param ?string $attendu  null = accepté ; 'R3' ou 'R4' = refus commençant par ce préfixe
 */
function verifier(string $id, string $libelle, ?string $obtenu, ?string $attendu): void
{
    global $total, $echecs;
    $total++;

    $ok = $attendu === null
        ? $obtenu === null
        : ($obtenu !== null && str_starts_with($obtenu, $attendu . ' :'));

    if (!$ok) {
        $echecs++;
    }

    printf(
        "[%s] %-6s %-62s attendu=%-8s obtenu=%s\n",
        $ok ? ' OK ' : 'FAIL',
        $id,
        $libelle,
        $attendu ?? 'accepté',
        $obtenu ?? 'accepté'
    );
}

function r3(string $debut): ?string
{
    return Disponibilite::verifierDelai($debut, JOUR);
}

function r4(string $debut, string $fin, int $couverts): ?string
{
    return Disponibilite::verifierDisponibilite(Database::creer(':memory:'), $debut, $fin, $couverts);
}

echo "=== R3 : délai de préparation (date du jour " . JOUR . ") ===\n";
verifier('N1-15', 'Début le jour même (03-02)', r3('2026-03-02'), 'R3');
verifier('N1-16', 'Début demain (03-03)', r3('2026-03-03'), 'R3');
verifier('N1-17', 'Limite : début dans 2 jours (03-04)', r3('2026-03-04'), null);
verifier('R3-a', 'Début dans 3 jours (03-05)', r3('2026-03-05'), null);
verifier('R3-b', 'Début dans le passé (02-20)', r3('2026-02-20'), 'R3');
verifier('R3-c', 'Passage de mois : jour 02-28, début 03-02 accepté', Disponibilite::verifierDelai('2026-03-02', '2026-02-28'), null);
verifier('R3-d', 'Passage de mois : jour 02-28, début 03-01 refusé', Disponibilite::verifierDelai('2026-03-01', '2026-02-28'), 'R3');
verifier('R3-e', 'Passage d\'année : jour 12-31, début 01-02', Disponibilite::verifierDelai('2027-01-02', '2026-12-31'), null);
verifier('R3-f', 'Passage d\'année : jour 12-31, début 01-01 refusé', Disponibilite::verifierDelai('2027-01-01', '2026-12-31'), 'R3');
verifier('R3-g', 'Date du jour invalide', Disponibilite::verifierDelai('2026-03-04', 'abc'), 'R3');

echo "\n=== R4 : disponibilité (capacité 120 couverts / jour) ===\n";
verifier('N1-18', 'Dernier couvert dispo (110 + 10 = 120)', r4('2026-03-11', '2026-03-11', 10), null);
verifier('N1-19', 'Un couvert de trop (110 + 11 = 121)', r4('2026-03-11', '2026-03-11', 11), 'R4');
verifier('N1-20', '3 jours, un jour juste complet (03-12 à 03-14, 10)', r4('2026-03-12', '2026-03-14', 10), null);
verifier('N1-21', '3 jours, un jour dépassé (03-12 à 03-14, 11)', r4('2026-03-12', '2026-03-14', 11), 'R4');
verifier('N1-22', 'Annulée non comptée (80 + 40 = 120)', r4('2026-03-10', '2026-03-10', 40), null);
verifier('N1-23', 'Période recouvrant plusieurs réservations (03-08 à 03-12, 11)', r4('2026-03-08', '2026-03-12', 11), 'R4');
verifier('N1-24', 'Période sans autre réservation (03-20 à 03-22, 50)', r4('2026-03-20', '2026-03-22', 50), null);

echo "\n=== R4 : cas supplémentaires ===\n";
verifier('R4-a', 'Annulée comptée par erreur ? 03-10, 41 couverts (80+41=121)', r4('2026-03-10', '2026-03-10', 41), 'R4');
verifier('R4-b', 'Annulée n°10 (03-16) ignorée : 50 couverts', r4('2026-03-16', '2026-03-16', 50), null);
verifier('R4-c', 'Jour 03-13 (30 déjà) + 50 = 80', r4('2026-03-13', '2026-03-13', 50), null);
verifier('R4-d', 'Dernier jour d\'une résa : 03-13 (30 déjà) + 90 = 120', r4('2026-03-13', '2026-03-13', 90), null);
verifier('R4-e', 'Dernier jour d\'une résa : 03-13 (30 déjà) + 91 = 121', r4('2026-03-13', '2026-03-13', 91), 'R4');
verifier('R4-f', 'Dépassement seulement le 1er jour (03-11 -> 03-13, 11)', r4('2026-03-11', '2026-03-13', 11), 'R4');
verifier('R4-g', 'Dépassement seulement le dernier jour (03-09 -> 03-11, 11)', r4('2026-03-09', '2026-03-11', 11), 'R4');

// Le message de refus doit nommer le jour fautif et les totaux
$msg = r4('2026-03-11', '2026-03-11', 11);
$total++;
if ($msg !== null && str_contains($msg, '2026-03-11') && str_contains($msg, '121') && str_contains($msg, '120')) {
    echo "[ OK ] R4-h  Le message cite le jour, 121 et 120 : $msg\n";
} else {
    $echecs++;
    echo "[FAIL] R4-h  Message inattendu : " . ($msg ?? 'null') . "\n";
}

// Un refus ne doit rien enregistrer : la méthode ne doit pas écrire en base
$pdo = Database::creer(':memory:');
$avant = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
Disponibilite::verifierDisponibilite($pdo, '2026-03-11', '2026-03-11', 11);
$apres = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
$total++;
if ($avant === $apres) {
    echo "[ OK ] R4-i  Un contrôle R4 n'écrit rien en base ($avant lignes)\n";
} else {
    $echecs++;
    echo "[FAIL] R4-i  La base a changé : $avant -> $apres\n";
}

echo "\n" . ($total - $echecs) . " / $total tests réussis\n";
exit($echecs === 0 ? 0 : 1);
