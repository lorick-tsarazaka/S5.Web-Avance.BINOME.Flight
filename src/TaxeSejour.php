<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Calcule la taxe de séjour, indépendante des remises (R11). */
final class TaxeSejour
{
    private const TARIF_PAR_ADULTE_PAR_NUIT = 2000;
    private const NUITS_TAXABLES_MAX = 7;

    public static function calculer(int $adultes, int $nombreNuits): int
    {
        if ($adultes < 1 || $nombreNuits < 1) {
            throw new InvalidArgumentException('Il faut au moins un adulte et une nuit pour calculer la taxe.');
        }

        return $adultes * min($nombreNuits, self::NUITS_TAXABLES_MAX) * self::TARIF_PAR_ADULTE_PAR_NUIT;
    }
}
