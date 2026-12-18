<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    /**
     * @return array{taux: int, penalite: int, remboursement: int, reste_du: int}
     */
    public static function calculerAnnulation(
        string $arrivee,
        string $dateAnnulation,
        int $net,
        int $verse,
        bool $arriveeHauteSaison
    ): array {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);

        $seuilZero = $arriveeHauteSaison ? 28 : 14;
        $seuil30   = $arriveeHauteSaison ? 14 : 7;
        $seuil70   = $arriveeHauteSaison ? 4  : 2;

        if ($joursAvant >= $seuilZero) {
            $taux = 0;
        } elseif ($joursAvant >= $seuil30) {
            $taux = 30;
        } elseif ($joursAvant >= $seuil70) {
            $taux = 70;
        } else {
            $taux = 100;
        }

        $penalite = intdiv($net * $taux + 50, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        return [
            'taux' => $taux,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}