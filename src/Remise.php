<?php
declare(strict_types=1);

namespace Bungalows;

final class Remise
{

    // R8 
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

    // montant arrondi (0,5 vers le haut) : intdiv(valeur * pourcentage + 50, 100)
    public static function appliquer(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}