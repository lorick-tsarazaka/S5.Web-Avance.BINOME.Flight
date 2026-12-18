<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\CalculAnnulation;
use Bungalows\CalculDevis;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\ReglesDemande;
use Bungalows\ReglesSejour;
use Bungalows\ReservationSecurisee;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
    $requete->execute(['id' => $saisie['id_bungalow']]);
    $bungalow = $requete->fetch();

    $erreurs = (new ReglesDemande())->erreurs(
        $saisie['arrivee'],
        $saisie['depart'],
        $jour,
        $saisie['adultes'],
        $saisie['enfants'],
        $bungalow === false ? null : (int) $bungalow['capacite']
    );

    if ($erreurs === []) {
        if (!(new Disponibilite($db))->estDisponible(
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        )) {
            $erreurs[] = 'Le bungalow n’est pas disponible pour ces dates.';
        }

        $nuitsMinimales = ReglesSejour::nuitsMinimales($saisie['arrivee'], $saisie['depart']);
        if (Dates::ecartJours($saisie['arrivee'], $saisie['depart']) < $nuitsMinimales) {
            $erreurs[] = "Le séjour doit durer au moins $nuitsMinimales nuit(s).";
        }
    }

    $lignes = [];
    $detail = [];
    if ($erreurs === []) {
        $devis = (new CalculDevis($db))->calculer(
            (int) $bungalow['prix_base'],
            $saisie['arrivee'],
            $saisie['depart'],
            $saisie['email'],
            $saisie['adultes'],
            $jour
        );
        $typeRemise = $devis['remise']['type'] === 'aucune'
            ? 'Remise (aucune)'
            : sprintf(
                'Remise (%s, %d %%)',
                $devis['remise']['type'],
                $devis['remise']['pourcentage']
            );
        $lignes = [
            ['Nombre de nuits', $devis['nombre_nuits'] . ' nuits'],
            ['Sous-total', $devis['sous_total']],
            [$typeRemise, $devis['remise']['montant']],
            ['Net après remise', $devis['net']],
            ['Taxe de séjour (à payer sur place)', $devis['taxe']],
            ['Total du séjour', $devis['total']],
            ['Acompte à verser en ligne', $devis['acompte']],
        ];
        $detail = $devis['detail'];
    }

    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => $erreurs === [],
        ],
        'message' => $erreurs
            ? ['type' => 'erreur', 'texte' => 'Demande refusée.']
            : ['type' => 'ok', 'texte' => 'Demande acceptable.'],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $resultat = (new ReservationSecurisee(Base::ouvrir()))->reserver(
        $saisie['id_bungalow'],
        $saisie['nom_client'],
        $saisie['email'],
        $saisie['arrivee'],
        $saisie['depart'],
        $saisie['adultes'],
        $saisie['enfants'],
        $jour
    );

    if ($resultat['erreurs'] !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $resultat['erreurs'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée.'],
        ]);
        return;
    }

    page([
        'message' => [
            'type' => 'ok',
            'texte' => sprintf(
                'Réservation n°%d confirmée. Acompte versé : %s Ar.',
                $resultat['id'],
                number_format($resultat['devis']['acompte'], 0, ',', ' ')
            ),
        ],
    ]);
});

Flight::route('POST /annuler/@id', function ($id): void {
    $db = Base::ouvrir();
    $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
    $requete->execute(['id' => (int) $id]);
    $reservation = $requete->fetch();

    if ($reservation === false) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.']]);
        return;
    }
    if ($reservation['statut'] === 'ANNULEE') {
        page(['message' => ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.']]);
        return;
    }

    $jour = jourDuFormulaire();
    if (
        Dates::lire($jour) === null
        || Dates::lire((string) $reservation['arrivee']) === null
        || Dates::lire((string) $reservation['depart']) === null
    ) {
        page(['message' => ['type' => 'erreur', 'texte' => 'La date d’annulation ou les dates de la réservation sont invalides.']]);
        return;
    }
    if ($jour >= $reservation['depart']) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Impossible d’annuler un séjour terminé.']]);
        return;
    }

    $calcul = CalculAnnulation::calculer(
        $jour,
        (string) $reservation['arrivee'],
        (int) $reservation['net'],
        (int) $reservation['verse']
    );

    $miseAJour = $db->prepare(
        "UPDATE reservation
         SET statut = 'ANNULEE',
             penalite = :penalite,
             remboursement = :remboursement,
             annulee_le = :annulee_le
         WHERE id = :id AND statut = 'CONFIRMEE'"
    );
    $miseAJour->execute([
        'penalite' => $calcul['penalite'],
        'remboursement' => $calcul['remboursement'],
        'annulee_le' => $jour,
        'id' => (int) $reservation['id'],
    ]);

    if ($miseAJour->rowCount() !== 1) {
        page(['message' => ['type' => 'erreur', 'texte' => 'La réservation n’est plus confirmée.']]);
        return;
    }

    $ar = static fn (int $montant): string => number_format($montant, 0, ',', ' ') . ' Ar';
    page([
        'message' => [
            'type' => 'ok',
            'texte' => sprintf(
                'Annulation enregistrée. Pénalité : %s ; remboursement : %s ; reste dû : %s.',
                $ar($calcul['penalite']),
                $ar($calcul['remboursement']),
                $ar($calcul['reste_du'])
            ),
        ],
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation

Flight::start();
