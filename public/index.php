<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Acompte;
use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Remise;
use Bungalows\Tarification;
use Bungalows\Taxe;
use Bungalows\ValidationDemande;
use Bungalows\Tarification;


Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus

Flight::route('POST /devis', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    // Récupérer le bungalow (capacité + prix_base)
    $stmt = $db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = ?');
    $stmt->execute([$saisie['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if ($bungalow === false) {
        page([
            'saisie' => $saisie,
            'message' => ['type' => 'erreur', 'texte' => 'Bungalow inexistant.'],
        ]);
        return;
    }

    // 1) Validation (R1, R3, R4) — code de Anjara
    $erreurs = ValidationDemande::verifier(
        $saisie['arrivee'],
        $saisie['depart'],
        $jour,
        $saisie['adultes'],
        $saisie['enfants'],
        (int) $bungalow['capacite']
    );

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'Demande refusée.'],
        ]);
        return;
    }

    // 2) Disponibilité (R2) — code de B
    $dispo = new Disponibilite($db);
    if (!$dispo->estDisponible($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
        $erreurs[] = 'Bungalow occupé sur cette période.';
    }

    // r2 : séjour minimal 
    $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
    $minimum = ValidationDemande::sejourMinimum($saisie['arrivee'], $saisie['depart']);
    if (count($nuits) < $minimum) {
        $erreurs[] = "Séjour minimal non atteint ({$minimum} nuits minimum).";
    }

    $devis = Tarification::calculerSousTotal($saisie['arrivee'], $saisie['depart'], (int) $bungalow['prix_base']);
    // 3) Séjour minimal (R7) — code de A (à venir : Saison/Tarification)
    //    Pour l'instant, on peut le calculer avec Tarification::coefficientSaison
    $nbNuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
    $minNuits = 1;
    $hauteSaison = false;
    foreach (Dates::nuits($saisie['arrivee'], $saisie['depart']) as $nuit) {
        if (Tarification::coefficientSaison($nuit) === 150) {
            $hauteSaison = true;
        }
        $md = substr($nuit, 5);
        if ($md >= '12-24' || $md <= '01-01') {
            $minNuits = max($minNuits, 5);
        }
    }
    if ($hauteSaison) {
        $minNuits = max($minNuits, 3);
    }
    if ($nbNuits < $minNuits) {
        $erreurs[] = "Séjour trop court : minimum $minNuits nuits.";
    }

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'Demande refusée.'],
        ]);
        return;
    }

    // 4) Devis — calcul complet
    $prixBase = (int) $bungalow['prix_base'];
    $calc = Tarification::calculerSousTotal($saisie['arrivee'], $saisie['depart'], $prixBase);
    $sousTotal = $calc['sous_total'];
    $detail = $calc['detail'];

    // Remises
    $pctLongue = Remise::pourcentageLongueDuree($nbNuits);
    $nbTermines = Remise::compterSejoursTermines($db, $saisie['email'], $jour);
    $pctFidelite = Remise::pourcentageFidelite($nbTermines);
    [$pctRemise, $typeRemise] = Remise::choisir($pctLongue, $pctFidelite, $hauteSaison);
    $remise = Remise::appliquer($sousTotal, $pctRemise);
    $net = $sousTotal - $remise;

    // Taxe + total + acompte
    $taxe = Taxe::calculer($saisie['adultes'], $nbNuits);
    $total = $net + $taxe;
    $acompte = Acompte::calculer($net, $saisie['arrivee'], $jour);

    // 5) Affichage
    $libelleRemise = match ($typeRemise) {
        'longue_duree' => "Remise longue durée ($pctRemise %)",
        'fidelite' => "Remise fidélité ($pctRemise %)",
        default => 'Aucune remise',
    };

    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', $nbNuits],
                ['Sous-total', $sousTotal],
                [$libelleRemise, $remise],
                ['Net', $net],
                ['Taxe de séjour', $taxe],
                ['Total', $total],
                ['Acompte', $acompte],
            ],
            'detail' => $detail,
            'reservable' => true,
        ],
        'message' => ['type' => 'ok', 'texte' => 'Devis calculé.'],
    ]);
});

//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
