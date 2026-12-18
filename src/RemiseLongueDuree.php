<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Détermine le taux de remise correspondant à la durée du séjour (R8). */
final class RemiseLongueDuree
{
    public static function pourcentage(int $nombreNuits): int
    {
        if ($nombreNuits < 1) {
            throw new InvalidArgumentException('Le séjour doit comprendre au moins une nuit.');
        }

        if ($nombreNuits >= 14) {
            return 15;
        }

        return $nombreNuits >= 7 ? 10 : 0;
    }
}
