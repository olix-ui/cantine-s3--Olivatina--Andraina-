<?php
declare(strict_types=1);

require __DIR__ . '/../src/CalculPrix.php';

use App\CalculPrix;

$cas = [
    ['N2-01', 3000, 20, '2026-04-10', '2026-04-10', '2026-03-02', 60000],
    ['N2-02', 4500, 10, '2026-04-13', '2026-04-14', '2026-03-02', 90000],
    ['N2-03', 3000, 10, '2026-03-07', '2026-03-07', '2026-03-02', 30000],
    ['N2-04', 3000, 10, '2026-03-06', '2026-03-06', '2026-03-02', 33000],
    ['N2-05', 4500, 1, '2026-03-05', '2026-03-05', '2026-03-02', 5000],
    ['N2-06', 3000, 33, '2026-05-05', '2026-05-07', '2026-03-02', 297000],
    ['N2-07', 3000, 25, '2026-05-12', '2026-05-15', '2026-03-02', 270000],
    ['N2-08', 4500, 21, '2026-05-18', '2026-05-22', '2026-03-02', 425300],
    ['N2-09', 4500, 21, '2026-03-04', '2026-03-08', '2026-03-02', 467800],
];

$echecs = 0;
foreach ($cas as [$numero, $prix, $couverts, $debut, $fin, $jour, $attendu]) {
    $obtenu = CalculPrix::calculer($prix, $couverts, $debut, $fin, $jour);
    $ok = $obtenu === $attendu;
    echo ($ok ? 'OK ' : 'ÉCHEC ') . $numero . ' : attendu ' . $attendu . ', obtenu ' . $obtenu . PHP_EOL;
    if (!$ok) {
        $echecs++;
    }
}

if ($echecs > 0) {
    exit(1);
}

echo 'Tous les tests de calcul sont réussis.' . PHP_EOL;
