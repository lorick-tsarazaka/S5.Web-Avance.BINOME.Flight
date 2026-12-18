# Journal de bord individuel (exemple rempli)

**Nom et prénom :** TSARAZAKA Tsilavina Lorick
**Numéro étudiant :** ETU3892
**Binôme avec :** AKO Rivaldo (ETU3933)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h00 | 1 | Validation des dates, de la capacité et des limites (R1, R3, R4) | ca7baa7 | 11 vérifications PHP ponctuelles |  |
| 2 | 18/12 12h54 | 1 | Branchement de la disponibilité (R2) à `POST /devis` | 3d24462 | Syntaxe PHP et revue des chevauchements/fermetures | Test SQLite en PHP indisponible : extension `pdo_sqlite` absente |
| 3 | 18/12 12h27 | 2 | Coefficient saisonnier par nuit (R5) | 61f156a | 13 bornes de saison et date invalide |  |
| 4 | 18/12 13h24 | 2 | Prix d'une nuit, saison et majoration week-end (R6) | 61f156a | 7 calculs de prix, arrondi à 0,5 Ar et entrées invalides |  |
| 5 | 18/12 13h35 | 2 | Séjour minimal selon les nuits festives et de haute saison (R7) |  | 8 périodes vérifiées, dont les bornes du 24 décembre et du 1er janvier | 5cc2740 |
| 6 | 18/12 14h40 | 3 | Calcul des pénalités d'annulation et des montants à rembourser/dus (R13) | 856e751 | 13 vérifications PHP ponctuelles | R14 et la route d'annulation restent à intégrer |
| 7 | 18/12 15h00 | 3 | Seuils haute saison et route d'annulation (R14) | 367850e | 8 vérifications des seuils et du choix de saison | L'exécution HTTP/SQLite reste à valider |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4` |
| 2 | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits | `f6e07c3` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2a6b9c0` |
| 2 | | |
| 3 | | |
