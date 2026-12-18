<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Calcule l'acompte en ligne à partir du net, des dates et du jour simulé (R12). */
final class Acompte
{
    public static function calculer(int $net, string $arrivee, string $jour): int
    {
        if ($net < 0 || Dates::lire($arrivee) === null || Dates::lire($jour) === null) {
            throw new InvalidArgumentException('Le net et les dates doivent être valides.');
        }

        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        if ($joursAvantArrivee < 0) {
            throw new InvalidArgumentException('La date d’arrivée ne peut pas être dans le passé.');
        }

        if ($joursAvantArrivee < 7) {
            return $net;
        }

        $acompteArrondi = intdiv($net * 30 + 99999, 100000) * 1000;

        return min($acompteArrondi, $net);
    }
}
