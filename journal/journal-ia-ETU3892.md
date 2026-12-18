# Journal d'usage de l'IA individuel (exemple rempli)

**Nom et prénom :** TSARAZAKA Tsilavina Lorick
**Numéro étudiant :** ETU3892
**Binôme avec :** AKO Rivaldo (ETU3933)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h00 | Assistant Copilot SDK | Implémenter d'abord R1, puis les validations R3/R4 du niveau 1 et les brancher à `/devis` | Modifiée | Réutilisation de `Dates::lire`, ajout de `ReglesDemande` et de la route. Pas de commit, selon la consigne. | 11 cas vérifiés par un script PHP ponctuel ; la route n'a pas pu être testée sans `pdo_sqlite` | ca7baa7 |
| 2 | 12h54 | Assistant Copilot SDK | Brancher la disponibilité R2 à `/devis` après les validations | Gardée | Appel de `Disponibilite::estDisponible()` seulement si R1/R3/R4 sont valides. Aucun commit, selon la consigne. | PHP lint réussi ; revue statique des chevauchements, réservations annulées et fermetures. Exécution SQLite impossible sans `pdo_sqlite`. | 3d24462 |
| 3 | 12h27 | Assistant Copilot SDK | Ajouter le calcul du coefficient de saison R5 par date de nuit | Gardée | Ajout de `Saison::coefficient`, avec validation via `Dates::lire`. Aucun commit, conformément à la consigne. | 13 bornes de saison et une date impossible vérifiées par script PHP ponctuel | 61f156a |
| 4 | 13h24 | Assistant Copilot SDK | Ajouter le calcul du prix d'une nuit selon R6 | Gardée | Création de `Tarification::prixNuit` ; calcul entier des coefficients et arrondi avec `intdiv`. Aucun commit. | Prix de jeudi, vendredi, samedi, dimanche, haute saison et cas 0,5 Ar vérifiés par script PHP ponctuel | 61f156a |
| 5 | 13h35 | Assistant Copilot SDK | Ajouter le minimum de nuits de R7 selon les nuits du séjour | Gardée | Création de `ReglesSejour::nuitsMinimales` et contrôle dans `/devis` après validations de niveau 1, avec refus R2 et R7 cumulables. Aucun commit. | 8 périodes festives/saisonnières et une date invalide vérifiées par script PHP ponctuel ; lint réussi | 5cc2740 |
| 6 | 14h40 | Assistant Copilot SDK | Implémenter le calcul de pénalité R13 | Gardée | Création de `CalculAnnulation::calculer`, avec seuils de base, arrondi entier, remboursement et reste dû. Aucun commit. | 8 seuils et 5 cas de montant/arrondi/entrée invalide vérifiés par script PHP ponctuel | 856e751 |
| 7 | 15h00 | Assistant Copilot SDK | Appliquer les seuils doublés de R14 selon la nuit d'arrivée et ajouter la route d'annulation | Gardée | `CalculAnnulation` utilise `Saison::coefficient($arrivee)` ; la route refuse les inconnues, déjà annulées et séjours terminés, puis enregistre pénalité, remboursement et date. Aucun commit. | 8 vérifications de seuil, PHP lint ; route HTTP non testée sans `pdo_sqlite` | 367850e |

## Bilan personnel

1. L'IA a proposé `<=` pour le chevauchement. Je l'ai repéré avec le tableau fait à la main avant de coder : le cas « 10 → 14 et 14 → 16 » devait donner « pas de chevauchement ».
2. J'ai compris pourquoi la comparaison de textes `AAAA-MM-JJ` fonctionne pour les dates.
3. R14 : seule la nuit d'arrivée décide de la saison de l'annulation, pas le reste du séjour.

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
