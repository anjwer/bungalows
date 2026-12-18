<?php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;

$db = Base::ouvrir();
$dispo = new Disponibilite($db);

// Ylang (id 1) : Rakoto 10→14 janv, Rasoa 14→16 janv
$tests = [
    ['Ylang 14→16 janv', 1, '2027-01-14', '2027-01-16', false],
    ['Ylang 13→15 janv', 1, '2027-01-13', '2027-01-15', false],
    ['Ylang 16→18 janv', 1, '2027-01-16', '2027-01-18', true],
    ['Vanille 2→4 mars',  2, '2027-03-02', '2027-03-04', false], // fermeture
    ['Vanille 27 fév→1 mars', 2, '2027-02-27', '2027-03-01', true],
    ['Vanille 8→10 mars', 2, '2027-03-08', '2027-03-10', true],
];

foreach ($tests as [$nom, $id, $arr, $dep, $attendu]) {
    $obtenu = $dispo->estDisponible($id, $arr, $dep);
    $ok = $obtenu === $attendu ? 'OK' : 'ÉCHEC';
    echo "[$ok] $nom : " . ($obtenu ? 'libre' : 'occupé') . "\n";
}