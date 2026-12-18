<?php

declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Remise
{

    // --- R8 : longue durée
    public static function pourcentageLongueDuree(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        if ($nbNuits >= 7) {
            return 10;
        }
        return 0;
    }

    // --- R9 : fidélité
    public static function compterSejoursTermines(PDO $db, string $email, string $dateDuJour): int
    {
        $emailNorm = strtoupper(trim($email));

        $sql = 'SELECT COUNT(*)
            FROM reservation
            WHERE statut = ?
              AND depart <= ?
              AND UPPER(TRIM(email)) = ?';
        $stmt = $db->prepare($sql);
        $stmt->execute(['CONFIRMEE', $dateDuJour, $emailNorm]);

        return (int) $stmt->fetchColumn();
    }

    public static function pourcentageFidelite(int $nbSejoursTermines): int
    {
        if ($nbSejoursTermines >= 5) {
            return 8;
        }
        if ($nbSejoursTermines >= 2) {
            return 5;
        }
        return 0;
    }

    // FONCTION TMP: à remplacer par l'appel à la classe Saison A.
    public static function estHauteSaison(string $nuit): bool
    {
        $moisJour = substr($nuit, 5); // 'MM-JJ'

        // 15 juillet → 15 septembre (bornes incluses)
        if ($moisJour >= '07-15' && $moisJour <= '09-15') {
            return true;
        }
        // 15 décembre → 5 janvier (à cheval sur deux années)
        if ($moisJour >= '12-15' || $moisJour <= '01-05') {
            return true;
        }
        return false;
    }

    public static function sejourContientHauteSaison(string $arrivee, string $depart): bool
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::estHauteSaison($nuit)) {
                return true;
            }
        }
        return false;
    }

    // R10 : choisir la remise à appliquer
    public static function choisir(int $pctLongueDuree, int $pctFidelite, bool $hauteSaison): array
    {
        // R9 : la fidélité ne s'applique pas en haute saison
        if ($hauteSaison) {
            $pctFidelite = 0;
        }

        if ($pctLongueDuree === 0 && $pctFidelite === 0) {
            return [0, 'aucune'];
        }

        // En cas d'égalité, la longue durée est retenue
        if ($pctLongueDuree >= $pctFidelite) {
            return [$pctLongueDuree, 'longue_duree'];
        }

        return [$pctFidelite, 'fidelite'];
    }

    // montant arrondi (0,5 vers le haut) : intdiv(valeur * pourcentage + 50, 100)
    public static function appliquer(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}
