# Journal de travail : ETU004838

- **Nom et prénom** : RAKOTOARIDERA Andraina
- **Numéro d'étudiant** : ETU004838
- **Rôle dans le binôme** : Étudiant B
- **Dépôt** : https://github.com/olix-ui/cantine-s3--Olivatina--Andraina-
- **Binôme** : RAMAROLAHY Olivatina Fanantenana (ETU004810)

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés | Relecture croisée |
|---|---|---|---|---|
| 2026-12-18 | T3 : règles R3 et R4 | À confirmer dans le dépôt | N1-15 à N1-24, à tester | Relecture A à renseigner |
| 2026-12-18 | T5 : calcul du prix R5/R6/R7 | 6dd6ae7 (commit local antérieur, à confirmer dans le dépôt final) | N2-01 à N2-09, script fourni | Relecture A à renseigner |

## Difficultés rencontrées

- Résolution du chargement du fichier `CalculPrix.php` : un saut de ligne précédait `<?php`, ce qui empêchait `declare(strict_types=1)` d'être la première instruction.
- Fusion Git interrompue par des modifications simultanées de `public/index.php` ; conserver les deux contributions est nécessaire.

## Apprentissages

- Les montants sont calculés avec des entiers et `intdiv()`.
- Le délai entre deux dates doit être signé pour distinguer une réservation future d'une réservation déjà commencée.
