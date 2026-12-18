<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use OverflowException;
use PDO;

/** Assemble le devis à partir des règles R5 à R12. */
final class CalculDevis
{
    public function __construct(private PDO $db){}

    public function calculer(
        int $prixBase,
        string $arrivee,
        string $depart,
        string $email,
        int $adultes,
        string $jour
    ): array {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        $dateJour = Dates::lire($jour);
        if (
            $prixBase <= 0
            || $adultes < 1
            || $dateArrivee === null
            || $dateDepart === null
            || $dateJour === null
            || $dateDepart <= $dateArrivee
            || $dateArrivee < $dateJour
        ) {
            throw new InvalidArgumentException('Les données du devis doivent être valides.');
        }

        $nuits = Dates::nuits($arrivee, $depart);
        $nombreNuits = count($nuits);
        $detail = [];
        $sousTotal = 0;
        $contientNuitHauteSaison = false;

        foreach ($nuits as $nuit) {
            $prixNuit = Tarification::prixNuit($prixBase, $nuit);
            if ($sousTotal > PHP_INT_MAX - $prixNuit) {
                throw new OverflowException('Le sous-total du séjour dépasse la capacité des entiers.');
            }
            $sousTotal += $prixNuit;
            $detail[] = [$nuit, $prixNuit];
            $contientNuitHauteSaison = $contientNuitHauteSaison
                || Saison::coefficient($nuit) === 150;
        }

        $pourcentageLongueDuree = RemiseLongueDuree::pourcentage($nombreNuits);
        $pourcentageFidelite = (new RemiseFidelite($this->db))->pourcentage(
            $email,
            $jour,
            $contientNuitHauteSaison
        );
        $remise = CalculRemise::calculer(
            $sousTotal,
            $pourcentageLongueDuree,
            $pourcentageFidelite
        );
        $net = $sousTotal - $remise['montant'];
        $taxe = TaxeSejour::calculer($adultes, $nombreNuits);
        if ($net > PHP_INT_MAX - $taxe) {
            throw new OverflowException('Le total du séjour dépasse la capacité des entiers.');
        }

        return [
            'nombre_nuits' => $nombreNuits,
            'sous_total' => $sousTotal,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $net + $taxe,
            'acompte' => Acompte::calculer($net, $arrivee, $jour),
            'detail' => $detail,
        ];
    }
}
