<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use OverflowException;

/** Calcule la pénalité, le remboursement et le reste dû selon les seuils R13. */
final class CalculAnnulation
{
    /**
     * @return array{jours_avant: int, pourcentage: int, penalite: int, remboursement: int, reste_du: int}
     */
    public static function calculer(
        string $dateAnnulation,
        string $arrivee,
        int $net,
        int $verse
    ): array {
        if (Dates::lire($dateAnnulation) === null || Dates::lire($arrivee) === null) {
            throw new InvalidArgumentException('Les dates d’annulation et d’arrivée doivent être valides.');
        }
        if ($net < 0 || $verse < 0) {
            throw new InvalidArgumentException('Le net et la somme versée ne peuvent pas être négatifs.');
        }

        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $arriveeHauteSaison = Saison::coefficient($arrivee) === 150;
        $pourcentage = self::pourcentage($joursAvant, $arriveeHauteSaison);

        if ($pourcentage === 0) {
            $penalite = 0;
        } else {
            if ($net > intdiv(PHP_INT_MAX - 50, $pourcentage)) {
                throw new OverflowException('La pénalité dépasse la capacité des entiers.');
            }
            $penalite = intdiv($net * $pourcentage + 50, 100);
        }

        return [
            'jours_avant' => $joursAvant,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    private static function pourcentage(int $joursAvant, bool $arriveeHauteSaison): int
    {
        $seuilSansPenalite = $arriveeHauteSaison ? 28 : 14;
        $seuilTrentePourcent = $arriveeHauteSaison ? 14 : 7;
        $seuilSoixanteDixPourcent = $arriveeHauteSaison ? 4 : 2;

        if ($joursAvant >= $seuilSansPenalite) {
            return 0;
        }
        if ($joursAvant >= $seuilTrentePourcent) {
            return 30;
        }
        if ($joursAvant >= $seuilSoixanteDixPourcent) {
            return 70;
        }

        return 100;
    }
}
