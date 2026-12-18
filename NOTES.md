# Notes du binôme

**Binôme :** TSARAZAKA Tsilavina Lorick (3892) et AKO Rivaldo (3933)
**Groupe / classe :** A / S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

`ReglesDemande` vérifie les dates (R1), la durée maximale et la présence d'un adulte (R4), ainsi que la capacité (R3). La route `POST /devis` affiche les refus de ces règles.
`Disponibilite` vérifie les chevauchements de réservations confirmées et de fermetures (R2). `RemiseLongueDuree` détermine le taux de remise selon le nombre de nuits (R8).
`RemiseFidelite` compte les séjours confirmés terminés pour le courriel normalisé et détermine le taux R9; le résultat de haute saison, calculé par la règle R5, lui est fourni.
`CalculRemise` compare les taux R8 et R9, retient une seule remise et arrondit son montant en ariary selon R10.
`TaxeSejour` calcule 2 000 Ar par adulte et par nuit, plafonnée aux sept premières nuits, indépendamment des remises (R11).
`Acompte` calcule 30 % du net, arrondi au millier supérieur, ou le net entier si l'arrivée est à moins de sept jours (R12).
`CalculDevis` assemble les règles R5 à R12. Le contrat prix-nuit utilisé avec la personne A est `Tarification::prixNuit(int $prixBase, string $nuit): int`, signature déjà présente dans la branche; `CalculDevis` l'appelle pour chaque nuit.

`Saison` renvoie le coefficient (100, 120 ou 150) pour la date de chaque nuit (R5).

`Tarification` calcule le prix d'une nuit en multipliant le prix de base par les coefficients de saison et de week-end, puis arrondit à l'ariary (R6).

`ReglesSejour` détermine le nombre minimal de nuits à partir des nuits réellement incluses dans le séjour (R7).

`CalculAnnulation` calcule le taux R13 selon le nombre de jours avant l'arrivée et double les seuils R14 selon la saison de la nuit d'arrivée, puis calcule la pénalité, le remboursement et le reste dû.

`ReservationSecurisee` recommence les validations et le calcul du devis, vérifie la disponibilité puis insère la réservation dans une transaction `BEGIN IMMEDIATE`. `concurrence.php` illustre la double réservation sans verrou et son refus avec cette méthode.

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
| 20 | R2 | Arrivée le jour du départ d'une réservation | Disponible : aucune nuit commune | Vérification SQLite en mémoire |
| 21 | R2 | Une nuit commune avec une réservation confirmée | Indisponible | Vérification SQLite en mémoire |
| 22 | R2 | Réservation annulée qui chevauche la demande | Elle ne bloque pas | Vérification SQLite en mémoire |
| 23 | R2 | Chevauchement avec une fermeture, puis arrivée le jour de la réouverture | Refus pendant la fermeture, disponibilité à la borne de réouverture | Vérification SQLite en mémoire |
| 24 | R8 | Séjour de 6 nuits | Aucune remise de durée | Vérification des taux aux seuils |
| 25 | R8 | Séjour de 7 ou 13 nuits | Remise de 10 % | Vérification des taux aux seuils |
| 26 | R8 | Séjour de 14 nuits ou plus | Remise de 15 % | Vérification des taux aux seuils |
| 27 | R9 | Un seul séjour terminé, puis exactement deux | 0 %, puis 5 % de fidélité | Vérification SQLite en mémoire |
| 28 | R9 | Cinq séjours terminés pour un courriel avec casse différente et espaces autour | 8 %; la casse et les espaces extérieurs sont ignorés | Vérification SQLite en mémoire |
| 29 | R9 | Séjour confirmé dont le départ est après la date du jour, ou séjour terminé annulé | Aucun ne compte parmi les séjours terminés | Vérification SQLite en mémoire |
| 30 | R9 | Au moins cinq séjours terminés mais une nuit du nouveau séjour est en haute saison | Aucune remise de fidélité | Vérification SQLite en mémoire |
| 31 | R10 | Les taux de durée et de fidélité sont égaux et non nuls | La remise de longue durée est retenue | Vérification PHP ponctuelle |
| 32 | R10 | La remise de fidélité est supérieure à celle de durée | Seule la fidélité est retenue | Vérification PHP ponctuelle |
| 33 | R10 | Un montant de remise comporte exactement 50 centimes d'ariary | Arrondi à l'ariary supérieur, sans nombres à virgule | Vérification PHP ponctuelle |
| 34 | R11 | Deux adultes pour 3 nuits | Taxe de 12 000 Ar | Vérification PHP ponctuelle |
| 35 | R11 | Deux adultes pour 14 nuits | Taxe plafonnée à 28 000 Ar, sur 7 nuits | Vérification PHP ponctuelle |
| 36 | R11 | Nombre d'enfants différent | Aucun effet : le calcul prend seulement les adultes | Vérification de la signature et du calcul |
| 37 | R12 | Arrivée dans 6 jours | Acompte égal au net | Vérification PHP ponctuelle |
| 38 | R12 | Arrivée dans exactement 7 jours | Acompte normal : 30 % du net, arrondi au millier supérieur | Vérification PHP ponctuelle |
| 39 | R12 | Net inférieur au montant arrondi de l'acompte | Acompte plafonné au net | Vérification PHP ponctuelle |
| 40 | R12 | Acompte de 30 % non entier en milliers d'ariary | Arrondi au millier supérieur sans nombres à virgule | Vérification PHP ponctuelle |
| 41 | R5 à R12 | Devis Vanille du 4 au 7 février 2027, deux adultes | Sous-total 612 000 Ar, taxe 12 000 Ar et acompte 184 000 Ar, détails des nuits affichés | Vérification HTTP de `POST /devis` |
| 42 | R13 | Annulation 14 jours avant | Pénalité de 0 % | Vérification PHP ponctuelle |
| 43 | R13 | Annulation 13 jours avant | Pénalité de 30 % | Vérification PHP ponctuelle |
| 44 | R13 | Annulation 6 jours avant | Pénalité de 70 % | Vérification PHP ponctuelle |
| 45 | R13 | Annulation le jour de l'arrivée ou après | Pénalité de 100 % | Vérification PHP ponctuelle |
| 46 | R13 | Somme versée supérieure ou inférieure à la pénalité | Calcul du remboursement ou du reste dû, jamais les deux | Vérification PHP ponctuelle |
| 47 | R13 | Pénalité avec fraction de 0,5 Ar | Arrondi à l'ariary supérieur | Vérification PHP ponctuelle |
| 48 | R14 | Arrivée en haute saison, annulation 28 jours avant | Pénalité de 0 % | Vérification PHP ponctuelle |
| 49 | R14 | Arrivée en haute saison, annulation 27 jours avant | Pénalité de 30 % | Vérification PHP ponctuelle |
| 50 | R14 | Arrivée en haute saison, annulation 13 jours avant | Pénalité de 70 % | Vérification PHP ponctuelle |
| 51 | R14 | Arrivée en haute saison, annulation 4 jours avant | Pénalité de 70 % | Vérification PHP ponctuelle |
| 52 | R14 | Arrivée en haute saison, annulation 3 jours avant | Pénalité de 100 % | Vérification PHP ponctuelle |
| 53 | R14 | Arrivées les 14 et 15 juillet, annulation 13 jours avant | 30 % puis 70 % ; seule la nuit d'arrivée détermine la saison | Vérification PHP ponctuelle |
| 54 | R15 | Réservation valide; vérifier les champs enregistrés | `CONFIRMEE`, net, taxe et acompte enregistrés ensemble | Vérification SQLite en mémoire |
| 55 | R15 | Réserver deux fois le même séjour | La seconde demande est refusée sans insertion | Vérification SQLite en mémoire |
| 56 | R15 | Exception lors de l'insertion | La transaction est annulée et une réservation ultérieure peut réussir | Déclencheur de test dans SQLite en mémoire |
| 57 | R15 | Deux contrôles libres puis deux insertions sans verrou | Deux réservations chevauchantes peuvent être insérées | Exécution de `php concurrence.php` |
| 58 | R15 | La première transaction détient `BEGIN IMMEDIATE` | La seconde demande est bloquée, puis refusée après le commit de la première | Exécution de `php concurrence.php` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus | 0 % | 28 jours ou plus : 0 % |
| 7 à 13 | 30 % | 14 à 27 jours : 30 % |
| 2 à 6 | 70 % | 4 à 13 jours : 70 % |
| 0 ou 1, ou arrivée dépassée | 100 % | 0 à 3 jours, ou arrivée dépassée : 100 % |

En haute saison, les seuils en jours sont doublés; seule la nuit d'arrivée détermine la colonne applicable.

## Réponses aux questions

1. Deux séjours (arrivée, départ) se chevauchent si `arrivée1 < départ2` et `départ1 > arrivée2`. Ces deux comparaisons permettent une arrivée le jour du départ précédent.
2. Comme dans un hôtel, un client peut libérer le bungalow le matin et le suivant arriver le même jour : ils ne partagent aucune nuit.
3. Dans l'exemple C, la remise de fidélité est applicable mais de 8 %, moins que la remise de longue durée de 10 % : R10 retient seulement la plus forte. Dans l'exemple E, la fidélité est non applicable selon R9 parce qu'une nuit est de haute saison; le séjour de cinq nuits n'atteint pas non plus le seuil de remise de durée.
4. La taxe est limitée aux sept premières nuits : `2 adultes × 7 nuits × 2 000 Ar = 28 000 Ar`.
5. Treize jours avant le 14 juillet, le palier hors haute saison donne 30 %. Pour une arrivée le 15 juillet, les seuils sont doublés et 13 jours relève du palier 4 à 13 jours, donc 70 %.
6. Une suppression perdrait l'historique de la réservation, notamment la somme versée et les informations d'annulation (date, pénalité et remboursement). Le statut `ANNULEE` conserve ces données tout en libérant le bungalow.
7. Sans verrou, deux clients peuvent tous deux vérifier la disponibilité avant d'insérer : A vérifie (libre), B vérifie (libre), A insère, puis B insère. `BEGIN IMMEDIATE` prend le verrou d'écriture avant la vérification; la seconde transaction attend ou échoue, puis voit la première réservation et refuse le conflit.

## Bogue le plus instructif

Le piège classique serait d'utiliser `<=` dans le chevauchement : un départ suivi d'une arrivée le même jour serait alors refusé à tort. Les séjours sont des intervalles `[arrivée, départ)`, donc les deux comparaisons doivent être strictes. Les tests de bordure confirment que 10→14 et 14→16 sont compatibles alors que 10→14 et 13→15 ne le sont pas.
