<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Vérifie les conflits de réservation et de fermeture pour un bungalow. */
final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Les séjours sont des intervalles [arrivée, départ) : un départ le jour
     * d'une nouvelle arrivée ne constitue donc pas un conflit.
     */
    public function estDisponible(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $reservationAIgnorer = null
    ): bool {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM (
                SELECT 1
                FROM reservation
                WHERE id_bungalow = :id_reservation
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart_reservation
                  AND depart > :arrivee_reservation
                  AND (:ignorer IS NULL OR id <> :ignorer)
                UNION ALL
                SELECT 1
                FROM fermeture
                WHERE id_bungalow = :id_fermeture
                  AND debut < :depart_fermeture
                  AND fin > :arrivee_fermeture
            )
            SQL;

        $requete = $this->db->prepare($sql);
        $requete->execute([
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'ignorer' => $reservationAIgnorer,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ]);

        return (int) $requete->fetchColumn() === 0;
    }
}
