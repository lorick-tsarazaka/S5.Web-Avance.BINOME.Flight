<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\ReservationSecurisee;

function ouvrirConnexionConcurrence(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');

    return $db;
}

function insererSansTransaction(PDO $db, string $nom, string $email): void
{
    $requete = $db->prepare(<<<'SQL'
        INSERT INTO reservation (
            id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
            statut, net, taxe, verse, cree_le
        ) VALUES (2, :nom, :email, '2027-02-10', '2027-02-13', 2, 0, 'CONFIRMEE', 0, 0, 0, '2026-12-18')
        SQL);
    $requete->execute(['nom' => $nom, 'email' => $email]);
}

$chemin = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($chemin === false) {
    throw new RuntimeException('Impossible de créer la base temporaire de concurrence.');
}

$connexionA = null;
$connexionB = null;
$transactionAEnCours = false;

try {
    $initialisation = ouvrirConnexionConcurrence($chemin);
    $initialisation->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $initialisation->exec(file_get_contents(__DIR__ . '/seed.sql'));
    unset($initialisation);

    $connexionA = ouvrirConnexionConcurrence($chemin);
    $connexionB = ouvrirConnexionConcurrence($chemin);

    $aLibre = (new Disponibilite($connexionA))->estDisponible(2, '2027-02-10', '2027-02-13');
    $bLibre = (new Disponibilite($connexionB))->estDisponible(2, '2027-02-10', '2027-02-13');
    if (!$aLibre || !$bLibre) {
        throw new RuntimeException('La période de démonstration devrait être libre avant les deux vérifications.');
    }
    insererSansTransaction($connexionA, 'Client A', 'concurrence-a@exemple.mg');
    insererSansTransaction($connexionB, 'Client B', 'concurrence-b@exemple.mg');

    $nombreSansVerrou = (int) $connexionA->query(<<<'SQL'
        SELECT COUNT(*)
        FROM reservation
        WHERE id_bungalow = 2 AND statut = 'CONFIRMEE'
          AND arrivee < '2027-02-13' AND depart > '2027-02-10'
          AND email IN ('concurrence-a@exemple.mg', 'concurrence-b@exemple.mg')
        SQL)->fetchColumn();
    if ($nombreSansVerrou !== 2) {
        throw new RuntimeException('La démonstration sans verrou n’a pas produit les deux réservations.');
    }
    echo "Sans verrou : les deux contrôles voient le bungalow libre et les deux insertions réussissent.\n";

    $nettoyage = $connexionA->prepare(
        "DELETE FROM reservation WHERE email IN ('concurrence-a@exemple.mg', 'concurrence-b@exemple.mg')"
    );
    $nettoyage->execute();

    $connexionA->exec('BEGIN IMMEDIATE');
    $transactionAEnCours = true;
    if (!(new Disponibilite($connexionA))->estDisponible(2, '2027-02-10', '2027-02-13')) {
        throw new RuntimeException('Le bungalow devrait être libre au début de la transaction protégée.');
    }
    insererSansTransaction($connexionA, 'Client A', 'concurrence-a@exemple.mg');
    $connexionB->exec('PRAGMA busy_timeout = 0');

    $secondePendantTransaction = (new ReservationSecurisee($connexionB))->reserver(
        2,
        'Client B',
        'concurrence-b@exemple.mg',
        '2027-02-10',
        '2027-02-13',
        2,
        0,
        '2026-12-18'
    );
    if ($secondePendantTransaction['erreurs'] === []) {
        throw new RuntimeException('La seconde transaction aurait dû être bloquée.');
    }
    echo "Avec BEGIN IMMEDIATE : la seconde demande est refusée pendant que la première transaction est ouverte.\n";

    $connexionA->exec('COMMIT');
    $transactionAEnCours = false;

    $resultat = (new ReservationSecurisee($connexionB))->reserver(
        2,
        'Client B',
        'concurrence-b@exemple.mg',
        '2027-02-10',
        '2027-02-13',
        2,
        0,
        '2026-12-18'
    );
    if ($resultat['erreurs'] === []) {
        throw new RuntimeException('La seconde demande aurait dû être refusée après le commit de la première.');
    }
    echo "Après le commit de la première : la seconde demande est refusée car le bungalow est occupé.\n";
} finally {
    if ($transactionAEnCours && $connexionA instanceof PDO) {
        $connexionA->exec('ROLLBACK');
    }
    unset($connexionA, $connexionB);
    if (is_file($chemin)) {
        unlink($chemin);
    }
}
