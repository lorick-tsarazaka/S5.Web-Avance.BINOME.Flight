# Notes du binôme

**Binôme :** TSARAZAKA Tsilavina Lorick (3892) et AKO Rivaldo (3933)
**Groupe / classe :** A / S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

`ReglesDemande` vérifie les dates (R1), la durée maximale et la présence d'un adulte (R4), ainsi que la capacité (R3). La route `POST /devis` affiche les refus de ces règles.

`Saison` renvoie le coefficient (100, 120 ou 150) pour la date de chaque nuit (R5).

`Tarification` calcule le prix d'une nuit en multipliant le prix de base par les coefficients de saison et de week-end, puis arrondit à l'ariary (R6).

`ReglesSejour` détermine le nombre minimal de nuits à partir des nuits réellement incluses dans le séjour (R7).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Date au format `2027-2-5` | Refus : format exact `AAAA-MM-JJ` requis | Vérification PHP ponctuelle |
| 2 | R1 | 30 février | Refus : une date impossible est invalide | Vérification PHP ponctuelle |
| 3 | R1 | Arrivée le jour du départ | Refus : le départ doit être strictement après l'arrivée | Vérification PHP ponctuelle |
| 4 | R1 | Arrivée le jour simulé | Acceptée : arriver le jour même est permis | Vérification PHP ponctuelle |
| 5 | R3 | 2 adultes et 1 enfant dans un bungalow de 2 places | Refus : les enfants sont arrondis au nombre de places supérieur | Vérification PHP ponctuelle |
| 6 | R3 | 2 adultes et 4 enfants dans un bungalow de 4 places | Acceptée : 4 enfants occupent 2 places | Vérification PHP ponctuelle |
| 7 | R4 | Séjour de 31 nuits | Refus : maximum 30 nuits | Vérification PHP ponctuelle |
| 8 | R4 | Aucun adulte | Refus : au moins un adulte est requis | Vérification PHP ponctuelle |
| 9 | R5 | Nuits du 5 et du 6 janvier | Haute saison puis basse saison | Vérification PHP ponctuelle |
| 10 | R5 | Nuits du 14 et du 15 juillet | Moyenne saison puis haute saison | Vérification PHP ponctuelle |
| 11 | R5 | Nuits du 15 et du 16 septembre | Haute saison puis moyenne saison | Vérification PHP ponctuelle |
| 12 | R5 | Nuits du 14 et du 15 décembre | Basse saison puis haute saison | Vérification PHP ponctuelle |
| 13 | R6 | Nuit du jeudi 4 février 2027 | Pas de majoration week-end : 180 000 Ar | Vérification PHP ponctuelle |
| 14 | R6 | Nuit du vendredi 5 février 2027 | Majoration week-end : 216 000 Ar | Vérification PHP ponctuelle |
| 15 | R6 | Nuit du vendredi 16 juillet 2027 | Saison et week-end multipliés : 324 000 Ar | Vérification PHP ponctuelle |
| 16 | R6 | Résultat avec une fraction de 0,5 Ar | Arrondi à l'ariary supérieur | Vérification PHP ponctuelle |
| 17 | R7 | Nuit du 24 décembre incluse | Minimum de 5 nuits | Vérification PHP ponctuelle |
| 18 | R7 | Départ le 24 décembre, nuit du 24 exclue | Pas de minimum festif ; haute saison impose 3 nuits | Vérification PHP ponctuelle |
| 19 | R7 | Nuit du 2 janvier | Minimum de 3 nuits : haute saison, hors période festive | Vérification PHP ponctuelle |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. Deux séjours [arrivée, départ) se chevauchent si `arrivée1 < départ2` et `départ1 > arrivée2`. Ces deux comparaisons permettent une arrivée le jour du départ précédent.
2. Comme dans un hôtel, un client peut libérer le bungalow le matin et le suivant arriver le même jour : ils ne partagent aucune nuit.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
