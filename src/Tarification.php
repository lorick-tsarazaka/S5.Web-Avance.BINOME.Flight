<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use OverflowException;

/** Calcule le prix d'une nuit avec les coefficients de saison et de week-end. */
final class Tarification
{
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        if ($prixBase <= 0) {
            throw new InvalidArgumentException('Le prix de base doit être positif.');
        }

        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new InvalidArgumentException('La date de la nuit doit être une vraie date au format AAAA-MM-JJ.');
        }

        $coefficientSaison = Saison::coefficient($nuit);
        $coefficientWeekend = in_array((int) $date->format('N'), [5, 6], true) ? 120 : 100;
        $coefficientTotal = $coefficientSaison * $coefficientWeekend;

        if ($prixBase > intdiv(PHP_INT_MAX - 5000, $coefficientTotal)) {
            throw new OverflowException('Le prix calculé dépasse la capacité des entiers.');
        }

        return intdiv($prixBase * $coefficientTotal + 5000, 10000);
    }
}
