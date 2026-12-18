<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    public function estDisponible(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): bool {
        return $this->compterConflits($idBungalow, $arrivee, $depart, $ignorerReservationId) === 0;
    }

    public function compterConflits(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): int {
        $total = 0;

        // 1) Réservations confirmées qui chevauchent [arrivee, depart)
        $sql = 'SELECT COUNT(*)
                FROM reservation
                WHERE id_bungalow = ?
                  AND statut = ?
                  AND arrivee < ?
                  AND depart > ?';
        $params = [$idBungalow, 'CONFIRMEE', $depart, $arrivee];

        if ($ignorerReservationId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $ignorerReservationId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $total += (int) $stmt->fetchColumn();

        // 2) Fermetures qui chevauchent [arrivee, depart)
        //    Une fermeture couvre les nuits de `debut` (inclus) à `fin` (exclu).
        $sql = 'SELECT COUNT(*)
                FROM fermeture
                WHERE id_bungalow = ?
                  AND debut < ?
                  AND fin > ?';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idBungalow, $depart, $arrivee]);
        $total += (int) $stmt->fetchColumn();

        return $total;
    }
}