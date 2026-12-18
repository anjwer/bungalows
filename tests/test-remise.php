<?php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Remise;

// R8 : pourcentage
$cas = [
    [1, 0],
    [6, 0],
    [7, 10],
    [13, 10],
    [14, 15],
    [20, 15],
];

foreach ($cas as [$nuits, $attendu]) {
    $obtenu = Remise::pourcentageLongueDuree($nuits);
    $ok = $obtenu === $attendu ? 'OK' : 'ÉCHEC';
    echo "[$ok] $nuits nuits → $obtenu % (attendu $attendu %)\n";
}

// R8 : montant (jeu d'essai B : 7 nuits, sous-total 1 332 000 → 133 200)
echo "\n";
echo "Remise B : " . Remise::appliquer(1332000, 10) . " (attendu 133200)\n";
echo "Remise F : " . Remise::appliquer(3700000, 15) . " (attendu 555000)\n";