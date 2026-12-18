<?php
declare(strict_types=1);

require __DIR__ . '/../src/CalculRemboursement.php';

use App\CalculRemboursement;

$cas = [
    ['R8-01', 8, 648000, 100, 648000],
    ['R8-02', 7, 120000, 100, 120000],
    ['R8-03', 6, 60000, 50, 30000],
    ['R8-04', 3, 54000, 50, 27000],
    ['R8-05', 5, 405000, 50, 202500],
    ['R8-06', 2, 82500, 0, 0],
    ['R8-07', 0, 45000, 0, 0],
];

$echecs = 0;
foreach ($cas as [$numero, $ecart, $montant, $tauxAttendu, $remboursementAttendu]) {
    $taux = CalculRemboursement::pourcentage($ecart);
    $remboursement = CalculRemboursement::calculer($montant, (int) $taux);
    $ok = $taux === $tauxAttendu && $remboursement === $remboursementAttendu;
    echo ($ok ? 'OK ' : 'ÉCHEC ') . $numero . ' : taux ' . $taux . ' %, remboursement '
        . $remboursement . ' Ar' . PHP_EOL;
    if (!$ok) {
        $echecs++;
    }
}

if (CalculRemboursement::pourcentage(-1) !== null) {
    echo 'ÉCHEC R8-08 : une réservation commencée doit être refusée.' . PHP_EOL;
    $echecs++;
} else {
    echo 'OK R8-08 : réservation commencée refusée.' . PHP_EOL;
}

if ($echecs > 0) {
    exit(1);
}

echo 'Tous les tests du barème R8 sont réussis.' . PHP_EOL;
