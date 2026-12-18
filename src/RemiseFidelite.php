<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;


final class RemiseFidelite
{
    public function __construct(private PDO $db)
    {
    }

    public function pourcentage(
        string $email,
        string $jour,
        bool $contientNuitHauteSaison
    ): int {
        if (Dates::lire($jour) === null) {
            throw new InvalidArgumentException('La date du jour doit être au format AAAA-MM-JJ.');
        }

        $email = trim($email);
        if ($email === '' || $contientNuitHauteSaison) {
            return 0;
        }

        $requete = $this->db->prepare(<<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE statut = 'CONFIRMEE'
              AND depart <= :jour
              AND LOWER(TRIM(email)) = LOWER(:email)
            SQL);
        $requete->execute([
            'jour' => $jour,
            'email' => $email,
        ]);
        $sejoursTermines = (int) $requete->fetchColumn();

        if ($sejoursTermines >= 5) {
            return 8;
        }

        return $sejoursTermines >= 2 ? 5 : 0;
    }
}
