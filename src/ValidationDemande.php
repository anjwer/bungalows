<?php
declare(strict_types=1);

namespace Bungalows;

final class ValidationDemande
{
    /**
     * @return list<string> Liste des messages de refus
     */
    public static function verifier(
        string $arrivee,
        string $depart,
        string $dateDuJour,
        int $adultes,
        int $enfants,
        int $capaciteBungalow
    ): array {
        $erreursDates = self::validerDates($arrivee, $depart, $dateDuJour);
        if ($erreursDates !== []) {
            return $erreursDates;
        }

        $erreurs = [];
        if ($adultes < 0 || $enfants  < 0 ) {
            $erreurs[] = 'Le nombre d’adultes et d’enfants ne peut pas être négatif.';
        }

        if ($adultes < 1 ) {
            $erreurs[] = 'Au moins un adulte est requis.';
        }

        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > 30) {
            $erreurs[] = 'La durée du séjour ne peut pas dépasser 30 nuits.';
        }

        // R3 : adultes + ceil(enfants / 2) en arithmétique entière
        $placesRequises = $adultes + intdiv(max(0, $enfants) + 1, 2);
        if ($placesRequises > $capaciteBungalow) {
            $erreurs[] = 'La capacité du bungalow est insuffisante.';
        }

        return $erreurs;
    }

    /**
     * @return list<string>
     */
    public static function validerDates(string $arrivee, string $depart, string $dateDuJour): array
    {
        $dArrivee = Dates::lire($arrivee);
        $dDepart  = Dates::lire($depart);
        $dJour = Dates::lire($dateDuJour);

        $erreurs = [];
        if ($dArrivee === null) {
            $erreurs[] = "La date d'arrivée est invalide (format attendu : AAAA-MM-JJ).";
        }
        if ($dDepart === null) {
            $erreurs[] = 'La date de départ est invalide (format attendu : AAAA-MM-JJ).';
        }
        if ($dJour === null) {
            $erreurs[] = 'La date du jour est invalide (format attendu : AAAA-MM-JJ).';
        }
        if ($erreurs !== []) {
            return $erreurs;
        }

        // Format AAAA-MM-JJ : la comparaison lexicographique correspond à l'ordre chronologique
        if ($arrivee < $dateDuJour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'La date de départ doit être strictement après la date d’arrivée.';
        }

        return $erreurs;
    }

    public static function sejourMinimum(string $arrivee, string $depart): int
    {
        $minimum = 1;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $md = substr($nuit, 5);
            if ($md >= '12-24' || $md <= '01-01') {
                return 5;
            }
            if (Tarification::coefficientSaison($nuit) === 150) {
                $minimum = 3;
            }
        }
        return $minimum;
    }
}
