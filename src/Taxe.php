<?php
declare(strict_types=1);

namespace Bungalows;

final class Taxe
{
    private const MONTANT_PAR_ADULTE_PAR_NUIT = 2000;
    private const NB_NUITS_TAXABLES = 7;

    // taxe en Ar
    public static function calculer(int $adultes, int $nbNuits): int
    {
        $nuitsTaxables = min($nbNuits, self::NB_NUITS_TAXABLES);
        return self::MONTANT_PAR_ADULTE_PAR_NUIT * $adultes * $nuitsTaxables;
    }
}