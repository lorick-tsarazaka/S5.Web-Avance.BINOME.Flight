<?php
declare(strict_types=1);

namespace Bungalows;

/** Valide les dates, la capacité et les limites d'une demande de séjour. */
final class ReglesDemande
{
    /**
     * @return list<string>
     */
    public function erreurs(
        string $arrivee,
        string $depart,
        string $jour,
        int $adultes,
        int $enfants,
        ?int $capacite
    ): array {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        $dateJour = Dates::lire($jour);

        if ($dateArrivee === null || $dateDepart === null) {
            return ['Les dates d’arrivée et de départ doivent être de vraies dates au format AAAA-MM-JJ.'];
        }
        if ($dateJour === null) {
            return ['La date du jour doit être une vraie date au format AAAA-MM-JJ.'];
        }
        if ($dateArrivee < $dateJour) {
            return ['L’arrivée ne peut pas être dans le passé.'];
        }
        if ($dateDepart <= $dateArrivee) {
            return ['Le départ doit être strictement après l’arrivée.'];
        }

        $erreurs = [];
        $nuits = Dates::ecartJours($arrivee, $depart);

        if ($nuits > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }
        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }
        if ($capacite === null) {
            $erreurs[] = 'Le bungalow demandé n’existe pas.';
        } elseif ($adultes + intdiv($enfants + 1, 2) > $capacite) {
            $erreurs[] = 'La capacité du bungalow est dépassée.';
        }

        return $erreurs;
    }
}
