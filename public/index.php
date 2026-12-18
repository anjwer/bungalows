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
<<<<<<< HEAD
use Bungalows\Annulation;
=======
use Bungalows\Reservation;
>>>>>>> origin/dev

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

Flight::route('GET /', fn() => page());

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

    // 2) Disponibilité (R2) et séjour minimal (R7)
    $dispo = new Disponibilite($db);
    if (!$dispo->estDisponible($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
        $erreurs[] = 'Bungalow occupé sur cette période.';
    }

    $nbNuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
    $minimum = ValidationDemande::sejourMinimum($saisie['arrivee'], $saisie['depart']);
    if ($nbNuits < $minimum) {
        $erreurs[] = "Séjour minimal non atteint ({$minimum} nuits minimum).";
    }

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'Demande refusée.'],
        ]);
        return;
    }

    // 3) Calcul du devis
    $calc = Tarification::calculerSousTotal(
        $saisie['arrivee'],
        $saisie['depart'],
        (int) $bungalow['prix_base']
    );
    $sousTotal = $calc['sous_total'];
    $detail = $calc['detail'];

    // Remises
    $pctLongue = Remise::pourcentageLongueDuree($nbNuits);
    $nbTermines = Remise::compterSejoursTermines($db, $saisie['email'], $jour);
    $pctFidelite = Remise::pourcentageFidelite($nbTermines);
    $hauteSaison = Remise::sejourContientHauteSaison($saisie['arrivee'], $saisie['depart']);
    [$pctRemise, $typeRemise] = Remise::choisir($pctLongue, $pctFidelite, $hauteSaison);
    $remise = Remise::appliquer($sousTotal, $pctRemise);
    $net = $sousTotal - $remise;

    // Taxe + total + acompte
    $taxe = Taxe::calculer($saisie['adultes'], $nbNuits);
    $total = $net + $taxe;
    $acompte = Acompte::calculer($net, $saisie['arrivee'], $jour);

    // 4) Affichage du devis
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
Flight::route('POST /reserver', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $reservation = new \Bungalows\Reservation($db);
    $resultat = $reservation->reserver($saisie, $jour);

    if (!$resultat['ok']) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $resultat['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée.'],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
        'message' => ['type' => 'ok', 'texte' => 'Réservation enregistrée (n° ' . $resultat['id'] . ').'],
    ]);
});

//   POST /annuler/@id    annule une réservation

Flight::route('POST /annuler/@id', function (string $id) {
    $dateAnnulation = jourDuFormulaire();
    $db = Base::ouvrir();

    $idReservation = filter_var($id, FILTER_VALIDATE_INT);
    if ($idReservation === false || $idReservation < 1) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.'],
        ]);
        return;
    }

    $stmt = $db->prepare(
        'SELECT id, arrivee, depart, statut, net, verse
         FROM reservation
         WHERE id = ?'
    );
    $stmt->execute([$idReservation]);
    $resa = $stmt->fetch();

    if ($resa === false) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.'],
        ]);
        return;
    }

    if ($resa['statut'] === 'ANNULEE') {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Réservation déjà annulée.'],
        ]);
        return;
    }

    if (Dates::lire($dateAnnulation) === null) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Date d’annulation invalide (format attendu : AAAA-MM-JJ).'],
        ]);
        return;
    }

    if (Dates::lire($resa['arrivee']) === null || Dates::lire($resa['depart']) === null) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Les dates de la réservation sont invalides : annulation impossible.'],
        ]);
        return;
    }

    if ($dateAnnulation >= $resa['depart']) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'Séjour terminé : annulation impossible.'],
        ]);
        return;
    }

    // R14 : seule la nuit de la date d'arrivée détermine la haute saison.
    $arriveeHauteSaison = Tarification::coefficientSaison($resa['arrivee']) === 150;
    $calc = Annulation::calculerAnnulation(
        $resa['arrivee'],
        $dateAnnulation,
        (int) $resa['net'],
        (int) $resa['verse'],
        $arriveeHauteSaison
    );

    $upd = $db->prepare(
        'UPDATE reservation
         SET statut = :statut,
             annulee_le = :annulee_le,
             penalite = :penalite,
             remboursement = :remboursement
         WHERE id = :id AND statut = :statut_actuel'
    );
    $upd->execute([
        ':statut' => 'ANNULEE',
        ':annulee_le' => $dateAnnulation,
        ':penalite' => $calc['penalite'],
        ':remboursement' => $calc['remboursement'],
        ':id' => $idReservation,
        ':statut_actuel' => 'CONFIRMEE',
    ]);

    if ($upd->rowCount() !== 1) {
        page([
            'message' => ['type' => 'erreur', 'texte' => 'La réservation n’est plus confirmée et ne peut pas être annulée.'],
        ]);
        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => 'Réservation annulée.'],
        'resultat' => [
            'erreurs' => [],
            'detail' => [],
            'reservable' => false,
            'lignes' => [
                ['Taux de pénalité', $calc['taux'] . ' %'],
                ['Pénalité', $calc['penalite']],
                ['Remboursement', $calc['remboursement']],
                ['Reste dû', $calc['reste_du']],
            ],
        ],
    ]);
});

Flight::start();
