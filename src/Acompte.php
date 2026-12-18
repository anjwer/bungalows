<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Acompte (R12).
 * 30 % du net, arrondi au millier d'ariary supérieur, sans dépasser le net.
 * Si l'arrivée est dans moins de 7 jours (à la date du jour), le net entier est exigé.
 */
final class Acompte
{
    private const POURCENTAGE = 30;
    private const SEUIL_JOURS = 7;

    public static function calculer(int $net, string $arrivee, string $dateDuJour): int
    {
        $joursAvant = Dates::ecartJours($dateDuJour, $arrivee);

        // Si l'arrivée est dans moins de 7 jours (à la date du jour), le net entier est exigé.
        if ($joursAvant < self::SEUIL_JOURS) {
            return $net;
        }

        // 30 % du net, arrondi au millier supérieur, plafonné au net
        $trentePourcent = intdiv($net * self::POURCENTAGE, 100);
        $arrondiMillier = intdiv($trentePourcent + 999, 1000) * 1000;

        return min($arrondiMillier, $net);
    }
}