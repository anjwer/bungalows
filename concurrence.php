<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;

$chemin = __DIR__ . '/data/bungalows.sqlite';

/**
 * Ouvre une connexion PDO sur le fichier SQLite.
 */
function connexion(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

/**
 * Vérifie si un bungalow est libre (même requête que Disponibilite).
 */
function estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart): bool
{
    $sql = 'SELECT COUNT(*) FROM reservation
            WHERE id_bungalow = ? AND statut = ? AND arrivee < ? AND depart > ?';
    $stmt = $db->prepare($sql);
    $stmt->execute([$idBungalow, 'CONFIRMEE', $depart, $arrivee]);
    $n = (int) $stmt->fetchColumn();
    return $n === 0;
}

// ============================================================
// PARTIE (a) : sans verrou → double réservation possible
// ============================================================
echo "=== (a) Sans verrou ===\n";

$db1 = connexion($chemin);
$db2 = connexion($chemin);

// On simule deux clients qui veulent le même bungalow (Ylang, id 1)
// sur des dates libres : 2027-06-01 → 2027-06-03
$arrivee = '2027-06-01';
$depart  = '2027-06-03';
$idBungalow = 1;

// C1 vérifie
$libre1 = estLibre($db1, $idBungalow, $arrivee, $depart);
echo "C1 vérifie : " . ($libre1 ? 'libre' : 'occupé') . "\n";

// C2 vérifie (avant que C1 n'insère)
$libre2 = estLibre($db2, $idBungalow, $arrivee, $depart);
echo "C2 vérifie : " . ($libre2 ? 'libre' : 'occupé') . "\n";

// C1 insère
$db1->prepare('INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$idBungalow, 'Client 1', 'c1@exemple.mg', $arrivee, $depart, 2, 0, 'CONFIRMEE', 100000, 12000, 30000, '2027-05-01']);
echo "C1 insère : OK\n";

// C2 insère aussi (car il avait vu libre)
$db2->prepare('INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$idBungalow, 'Client 2', 'c2@exemple.mg', $arrivee, $depart, 2, 0, 'CONFIRMEE', 100000, 12000, 30000, '2027-05-01']);
echo "C2 insère : OK\n";

// Compter les réservations sur ces dates
$stmt = $db1->prepare('SELECT COUNT(*) FROM reservation WHERE id_bungalow = ? AND arrivee < ? AND depart > ? AND statut = ?');
$stmt->execute([$idBungalow, $depart, $arrivee, 'CONFIRMEE']);
echo "Réservations en conflit : " . $stmt->fetchColumn() . " (double réservation !)\n\n";

// Nettoyage : supprimer les deux lignes de test
$db1->exec("DELETE FROM reservation WHERE email IN ('c1@exemple.mg', 'c2@exemple.mg')");

// ============================================================
// PARTIE (b) : avec BEGIN IMMEDIATE → seconde refusée
// ============================================================
echo "=== (b) Avec BEGIN IMMEDIATE ===\n";

$db1 = connexion($chemin);
$db2 = connexion($chemin);

$arrivee = '2027-06-10';
$depart  = '2027-06-12';

// C1 commence une transaction IMMEDIATE
$db1->exec('BEGIN IMMEDIATE');
echo "C1 : BEGIN IMMEDIATE\n";

// C1 vérifie (dans la transaction)
$libre1 = estLibre($db1, $idBungalow, $arrivee, $depart);
echo "C1 vérifie : " . ($libre1 ? 'libre' : 'occupé') . "\n";

// C1 insère (pas encore commit)
$db1->prepare('INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$idBungalow, 'Client 1', 'c1@exemple.mg', $arrivee, $depart, 2, 0, 'CONFIRMEE', 100000, 12000, 30000, '2027-05-01']);
echo "C1 insère : OK (pas encore commit)\n";

// C2 essaie BEGIN IMMEDIATE → doit bloquer ou échouer
echo "C2 : tentative BEGIN IMMEDIATE...\n";
try {
    $db2->exec('BEGIN IMMEDIATE');
    echo "C2 : BEGIN IMMEDIATE réussi (ne devrait pas arriver)\n";
    $db2->exec('ROLLBACK');
} catch (PDOException $e) {
    echo "C2 : bloqué/échoué → " . $e->getMessage() . "\n";
}

// C1 commit
$db1->exec('COMMIT');
echo "C1 : COMMIT\n";

// C2 réessaie après le commit de C1
try {
    $db2->exec('BEGIN IMMEDIATE');
    $libre2 = estLibre($db2, $idBungalow, $arrivee, $depart);
    echo "C2 vérifie après commit de C1 : " . ($libre2 ? 'libre' : 'occupé') . "\n";
    $db2->exec('ROLLBACK');
} catch (PDOException $e) {
    echo "C2 : toujours bloqué → " . $e->getMessage() . "\n";
}

// Nettoyage
$db1->exec("DELETE FROM reservation WHERE email = 'c1@exemple.mg'");