# Journal de bord individuel (exemple rempli)

**Nom et prénom :** AKO Rivaldo
**Numéro étudiant :** ETU3933
**Binôme avec :** TSARAZAKA Tsilavina Lorick (ETU3892)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h14 | 1 | Disponibilité avec réservations confirmées et fermetures (R2) | `43b1493`(Ajout du contrôle de disponibilité des bungalows) | Cas limites de chevauchement, fermeture et réservation ignorée | Une requête SQL paramétrée compte les conflits |
| 2 | 18/12 12h27 | 2 | Seuil de remise de longue durée (R8) | `92fad21` | 6, 7, 13 et 14 nuits : 0 %, 10 %, 10 % et 15 % | Le seuil de 14 nuits est prioritaire sur celui de 7 nuits |
| 3 | 18/12 12h56 | 2 | Remise de fidélité (R9) | `ed9bd40` (Ajout de calcul de remise de fidélité) | 1, 2 et 5 séjours terminés; courriel normalisé; haute saison | Les séjours futurs et annulés sont exclus |
| 4 | 18/12 13h16 | 2 | Choix et calcul d'une remise unique (R10) | `a811240` (Ajout du calcul de remise non cumulable) | Remise égale, fidélité supérieure, arrondi de 0,5 Ar | Les taux R8 et R9 ne se cumulent pas |
| 5 | 18/12 13h31 | 2 | Calcul de la taxe de séjour (R11) | `538f8e6` | 2 adultes × 3 nuits : 12 000 Ar; 2 adultes × 14 nuits : 28 000 Ar | Les enfants ne sont pas inclus et les remises n'affectent pas la taxe |
| 6 | 18/12 13h51 | 2 | Calcul de l'acompte selon le net et le délai d'arrivée (R12) | `fbd8245` (ajout calcul de l'accompte selon le net) | Arrivée dans 6 jours, exactement 7 jours, arrondi au millier et plafond au net | La date du jour est fournie en paramètre |
| 7 | 18/12 14h14 | 2 | Intégration du devis R5 à R12 dans `POST /devis` | `70b6545`  (integrationR5->R12 au devis) | Exemple A, neuf jeux de tarification et séjour sous le minimum | Contrat de prix par nuit vérifié avec la méthode de la personne A |
| 8 | 18/12 15h07 | 3 | Réservation et transaction (R15) | À renseigner après commit | Insertion, doublon refusé, rollback d'exception et deux connexions SQLite | Acompte, net et taxe sauvegardés avec le statut confirmé |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 |  |  |  |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | | |
| 2 | `niveau-2` | `f6e07c3` |
| 3 | | |
