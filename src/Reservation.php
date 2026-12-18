<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    public function __construct(private PDO $db)
    {
    }

    public function reserver(array $demande, string $dateDuJour): array
    {
        $erreurs = [];

        // 1) Bungalow
        $stmt = $this->db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = ?');
        $stmt->execute([$demande['id_bungalow']]);
        $bungalow = $stmt->fetch();

        if ($bungalow === false) {
            return ['ok' => false, 'erreurs' => ['Bungalow inexistant.'], 'id' => null];
        }

        // 2) Validation (R1, R3, R4) — même code que /devis
        $erreurs = ValidationDemande::verifier(
            $demande['arrivee'],
            $demande['depart'],
            $dateDuJour,
            (int) $demande['adultes'],
            (int) $demande['enfants'],
            (int) $bungalow['capacite']
        );

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs, 'id' => null];
        }

        // 3) Séjour minimal (R7)
        $nbNuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
        $minimum = ValidationDemande::sejourMinimum($demande['arrivee'], $demande['depart']);
        if ($nbNuits < $minimum) {
            return ['ok' => false, 'erreurs' => ["Séjour minimal non atteint ({$minimum} nuits minimum)."], 'id' => null];
        }

        // 4) Calcul du devis (hors transaction, pas besoin de verrou pour lire les prix)
        $calc = Tarification::calculerSousTotal(
            $demande['arrivee'],
            $demande['depart'],
            (int) $bungalow['prix_base']
        );
        $sousTotal = $calc['sous_total'];

        $pctLongue = Remise::pourcentageLongueDuree($nbNuits);
        $nbTermines = Remise::compterSejoursTermines($this->db, $demande['email'], $dateDuJour);
        $pctFidelite = Remise::pourcentageFidelite($nbTermines);
        $hauteSaison = Remise::sejourContientHauteSaison($demande['arrivee'], $demande['depart']);
        [$pctRemise, $typeRemise] = Remise::choisir($pctLongue, $pctFidelite, $hauteSaison);
        $remise = Remise::appliquer($sousTotal, $pctRemise);
        $net = $sousTotal - $remise;

        $taxe = Taxe::calculer((int) $demande['adultes'], $nbNuits);
        $acompte = Acompte::calculer($net, $demande['arrivee'], $dateDuJour);

        // 5) Transaction verrouillée : vérif dispo + insertion
        $enTransaction = false;
        try {
            $this->db->exec('BEGIN IMMEDIATE');
            $enTransaction = true;

            $dispo = new Disponibilite($this->db);
            if (!$dispo->estDisponible(
                (int) $demande['id_bungalow'],
                $demande['arrivee'],
                $demande['depart']
            )) {
                $this->db->exec('ROLLBACK');
                $enTransaction = false;
                return ['ok' => false, 'erreurs' => ['Bungalow occupé sur cette période.'], 'id' => null];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart,
                     adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $demande['id_bungalow'],
                $demande['nom_client'],
                $demande['email'],
                $demande['arrivee'],
                $demande['depart'],
                (int) $demande['adultes'],
                (int) $demande['enfants'],
                'CONFIRMEE',
                $net,
                $taxe,
                $acompte,
                $dateDuJour,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->exec('COMMIT');
            $enTransaction = false;

            return ['ok' => true, 'erreurs' => [], 'id' => $id];
        } catch (Throwable $e) {
            if ($enTransaction) {
                $this->db->exec('ROLLBACK');
            }
            return ['ok' => false, 'erreurs' => ['Erreur lors de la réservation : ' . $e->getMessage()], 'id' => null];
        }
    }
}