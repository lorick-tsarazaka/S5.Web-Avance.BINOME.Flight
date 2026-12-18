<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Détermine le nombre minimal de nuits selon les nuits du séjour. */
final class ReglesSejour
{
    public static function nuitsMinimales(string $arrivee, string $depart): int
    {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        if ($dateArrivee === null || $dateDepart === null || $dateDepart <= $dateArrivee) {
            throw new InvalidArgumentException('Les dates du séjour doivent être valides et le départ après l’arrivée.');
        }

        $hauteSaison = false;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $jourMois = substr($nuit, 5);
            if ($jourMois >= '12-24' || $jourMois <= '01-01') {
                return 5;
            }
            if (Saison::coefficient($nuit) === 150) {
                $hauteSaison = true;
            }
        }

        return $hauteSaison ? 3 : 1;
    }
}
