<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;
use Throwable;

/** Vérifie et enregistre une réservation dans la même transaction d'écriture (R15). */
final class ReservationSecurisee
{
    public function __construct(private PDO $db){}
   
    public function reserver(int $idBungalow,string $nomClient,string $email,string $arrivee,string $depart,int $adultes,int $enfants,string $jour): array {
        $transactionOuverte = false;

        try {
            $this->db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $requete = $this->db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
            $requete->execute(['id' => $idBungalow]);
            $bungalow = $requete->fetch();

            $erreurs = (new ReglesDemande())->erreurs($arrivee,$depart,$jour,$adultes,$enfants,$bungalow === false ? null : (int) $bungalow['capacite']);

            if ($erreurs === []) {
                if (!(new Disponibilite($this->db))->estDisponible($idBungalow, $arrivee, $depart)) {
                    $erreurs[] = 'Le bungalow n’est pas disponible pour ces dates.';
                }

                $nuitsMinimales = ReglesSejour::nuitsMinimales($arrivee, $depart);
                if (Dates::ecartJours($arrivee, $depart) < $nuitsMinimales) {
                    $erreurs[] = "Le séjour doit durer au moins $nuitsMinimales nuit(s).";
                }
            }

            if ($erreurs !== []) {
                $this->db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $erreurs, 'devis' => null, 'id' => null];
            }

            $devis = (new CalculDevis($this->db))->calculer(
                (int) $bungalow['prix_base'],
                $arrivee,
                $depart,
                $email,
                $adultes,
                $jour
            );

            $insertion = $this->db->prepare(<<<'SQL'
                INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                    statut, net, taxe, verse, cree_le
                ) VALUES (
                    :id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                    'CONFIRMEE', :net, :taxe, :verse, :cree_le
                )
                SQL);
            $insertion->execute([
                'id_bungalow' => $idBungalow,
                'nom_client' => $nomClient,
                'email' => $email,
                'arrivee' => $arrivee,
                'depart' => $depart,
                'adultes' => $adultes,
                'enfants' => $enfants,
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],
                'cree_le' => $jour,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->exec('COMMIT');
            $transactionOuverte = false;

            return ['erreurs' => [], 'devis' => $devis, 'id' => $id];
            
        } catch (PDOException $erreur) {
            if ($transactionOuverte) {
                $this->db->exec('ROLLBACK');
                $transactionOuverte = false;
            }

            $codeSqlite = (int) ($erreur->errorInfo[1] ?? 0);
            if (in_array($codeSqlite, [5, 6], true)) {
                return [
                    'erreurs' => ['Une autre opération de réservation est en cours; veuillez réessayer.'],
                    'devis' => null,
                    'id' => null,
                ];
            }

            throw $erreur;
        } catch (Throwable $erreur) {
            if ($transactionOuverte) {
                $this->db->exec('ROLLBACK');
            }
            throw $erreur;
        }
    }
}
