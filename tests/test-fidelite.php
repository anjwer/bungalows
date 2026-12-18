<?php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Remise;

$db = Base::ouvrir();
$jour = '2026-12-18';

// 1) Compter les séjours terminés
echo "faly : " . Remise::compterSejoursTermines($db, 'faly@exemple.mg', $jour) . " (attendu 5)\n";
echo "rakoto : " . Remise::compterSejoursTermines($db, 'rakoto@exemple.mg', $jour) . " (attendu 2)\n";
echo "inconnu : " . Remise::compterSejoursTermines($db, 'inconnu@exemple.mg', $jour) . " (attendu 0)\n";
echo "FALY@EXEMPLE.MG (majuscules) : " . Remise::compterSejoursTermines($db, '  FALY@EXEMPLE.MG  ', $jour) . " (attendu 5)\n";

// 2) Pourcentage
echo "\n";
foreach ([[0,0],[1,0],[2,5],[4,5],[5,8],[10,8]] as [$n, $att]) {
    $ob = Remise::pourcentageFidelite($n);
    echo ($ob === $att ? '[OK]' : '[ÉCHEC]') . " $n séjours → $ob % (attendu $att)\n";
}

// 3) Haute saison
echo "\n";
$cas = [
    ['2027-07-14', false],
    ['2027-07-15', true],
    ['2027-09-15', true],
    ['2027-09-16', false],
    ['2027-12-15', true],
    ['2028-01-05', true],
    ['2028-01-06', false],
];
foreach ($cas as [$nuit, $att]) {
    $ob = Remise::estHauteSaison($nuit);
    echo ($ob === $att ? '[OK]' : '[ÉCHEC]') . " $nuit → " . ($ob ? 'haute' : 'pas haute') . "\n";
}