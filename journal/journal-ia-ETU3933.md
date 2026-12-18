# Journal d'usage de l'IA individuel (exemple rempli)

**Nom et prénom :** AKO Rivaldo
**Numéro étudiant :** ETU3933
**Binôme avec :** TSARAZAKA Tsilavina Lorick (ETU3892)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 10h50 | Assistant X, modèle Y | Différence entre `BEGIN` et `BEGIN IMMEDIATE` en SQLite | Gardée (explication) | Aucune, réécrit à ma façon dans `NOTES.md` | Essai à la main avec deux connexions | `4e1f9a2` |
| 2 | 12h30 | Assistant X, modèle Y | Écrire tout le calcul du devis | **Rejetée** | Code à base de nombres à virgule : réécrit en entiers | Vanille vendredi 5 février : 216 000 Ar | `18f7a5d` |
| 3 | 13h40 | Assistant X, modèle Y | Cas de test pour la remise de fidélité | Modifiée | Un cas donnait 5 % en haute saison, contraire à R9 : supprimé | Exemples C, D, D2, E de l'énoncé | `3b5a8f1` |
| 4 | 11h14 | Copilot CLI, mode Auto | Implémenter le contrôle de disponibilité R2 avec les bornes des séjours et les fermetures | Gardée | Classe `Disponibilite` avec requête SQL paramétrée et exclusion facultative d'une réservation | Vérifications des chevauchements, fermetures et exclusions en SQLite mémoire | — (pas de commit, sur demande) |

## Bilan personnel

1. L'IA a écrit le devis avec des nombres à virgule. Le résultat donnait 215 999,99 au lieu de 216 000 sur une nuit de week-end.
2. J'ai compris pourquoi la transaction doit commencer avant la vérification de disponibilité.
3. R10 : les remises ne se cumulent pas, la plus forte gagne, la longue durée l'emporte à égalité.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
