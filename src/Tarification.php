<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarification
{
    public static function coefficientSaison(string $dateNuit): int
    {
        $md = substr($dateNuit, 5); // "MM-DD"

        // Haute saison (150 %) : 15/07–15/09 et 15/12–05/01
        if (
            ($md >= '07-15' && $md <= '09-15')
            || $md >= '12-15'
            || $md <= '01-05'
        ) {
            return 150;
        }

        // Moyenne saison (120 %) : 01/05–14/07 et 16/09–30/11
        if (
            ($md >= '05-01' && $md <= '07-14')
            || ($md >= '09-16' && $md <= '11-30')
        ) {
            return 120;
        }

        // Basse saison (100 %) : 06/01–30/04 et 01/12–14/12
        return 100;
    }

    public static function coefficientWeekend(string $dateNuit): int
    {
        $jourIso = (int) Dates::lire($dateNuit)->format('N'); // 1..7

        // weekend (5 et 6)= 120 sinon 100
        return in_array($jourIso, [5, 6], true) ? 120 : 100;
    }

    public static function calculerPrixNuit(string $dateNuit, int $prixBase): int
    {
        $coeffSaison = self::coefficientSaison($dateNuit);
        $coeffWeekend = self::coefficientWeekend($dateNuit);
        $numerateur = $prixBase * $coeffSaison * $coeffWeekend;
        // arrondir à l'ariary le plus proche
        return intdiv($numerateur + 5000, 10000);
    }

    /**
     * @return array{nuits: int, sous_total: int, detail: list<array{0: string, 1: int}>}
     */
    public static function calculerSousTotal(string $arrivee, string $depart, int $prixBase): array
    {
        $detail = [];
        $total = 0;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $prix = self::calculerPrixNuit($nuit, $prixBase);
            $detail[] = [$nuit, $prix];
            $total += $prix;
        }

        return [
            'nuits' => count($detail),
            'sous_total' => $total,
            'detail' => $detail,
        ];
    }

}
