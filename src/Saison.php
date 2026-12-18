<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Fournit le coefficient saisonnier d'une nuit. */
final class Saison
{
    public static function coefficient(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new InvalidArgumentException('La date de la nuit doit être une vraie date au format AAAA-MM-JJ.');
        }

        $jourMois = $date->format('m-d');

        if (
            ($jourMois >= '07-15' && $jourMois <= '09-15')
            || $jourMois >= '12-15'
            || $jourMois <= '01-05'
        ) {
            return 150;
        }

        if (
            ($jourMois >= '05-01' && $jourMois <= '07-14')
            || ($jourMois >= '09-16' && $jourMois <= '11-30')
        ) {
            return 120;
        }

        return 100;
    }
}
