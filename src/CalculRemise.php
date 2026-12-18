<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;


final class CalculRemise
{
    /**
     * @return array{type: string, pourcentage: int, montant: int}
     */
    public static function calculer(int $sousTotal,int $pourcentageLongueDuree,int $pourcentageFidelite): array {
        if ($sousTotal < 0 || $pourcentageLongueDuree < 0 || $pourcentageLongueDuree > 100
            || $pourcentageFidelite < 0 || $pourcentageFidelite > 100) {
            throw new InvalidArgumentException('Le sous-total et les pourcentages de remise doivent être valides.');
        }

        if ($pourcentageLongueDuree === 0 && $pourcentageFidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0, 'montant' => 0];
        }/** Choisit et calcule une remise unique à partir des taux R8 et R9 (R10). */

        if ($pourcentageLongueDuree >= $pourcentageFidelite) {
            $type = 'longue durée';
            $pourcentage = $pourcentageLongueDuree;
        } else {
            $type = 'fidélité';
            $pourcentage = $pourcentageFidelite;
        }

        $montant = intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }
}
