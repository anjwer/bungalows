# Journal de bord individuel

**Nom et prénom :** RAMANIBOLA Anjara
**Numéro étudiant :** ETU4025
**Binôme avec :** RAZAFINDRAIBE Nampoina (ETU4017)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 10h50 | Préparation | Initialisation des fichiers du projet | `68bd6ef` | — | Mise en place du squelette fourni |
| 2 | 18/12 10h59 | Préparation | Ajout du `.gitignore` | `7675bde` | — | Configuration du dépôt |
| 3 | 18/12 11h49 | 1 | Validation des dates (R1) | `d725d71` | Date invalide `2027-02-30` | Refus d'une date qui n'existe pas |
| 4 | 18/12 11h57 | 1 | Validation de capacité et de durée (R3, R4) | `f2feac5` | Ylang, 2 adultes et 1 enfant : refus | Contrôle de l'effectif et de la durée |
| 5 | 18/12 12h10 | 1 | Intégration de la validation dans `/devis` | `bb123e3` | — | La route appelle les contrôles de demande |
| 6 | 18/12 12h13 | 1 | Mise à jour de l'avancement du niveau 1 | `4729fad` | — | Mise à jour du journal de bord |
| 7 | 18/12 12h13 | 1 | Suite de la mise à jour de l'avancement | `6aa0596` | — | Complément au journal de bord |
| 8 | 18/12 12h44 | 1 | Fusion des modèles du projet | `cdc4c74` | — | Intégration de la branche `feature/models` |
| 9 | 18/12 13h56 | 2 | Calcul de la saison et de son coefficient | `f85e4ca` | — | Règles saisonnières par date |
| 10 | 18/12 14h06 | 2 | Calcul du coefficient de week-end | `27df127` | — | Coefficient appliqué aux nuits de vendredi et samedi |
| 11 | 18/12 14h22 | 2 | Calcul du prix d'une nuit | `6a268dd` | — | Fonction faite sans IA |
| 12 | 18/12 15h18 | 2 | Calcul du sous-total et affichage du détail du devis | `37c78fb` | — | Ajout du calcul nuit par nuit |
| 13 | 18/12 15h33 | 2 | Mise à jour du journal après le niveau 2 | `80dadf7` | — | Mise à jour du journal et du suivi des tâches |
| 14 | 18/12 15h41 | 2 | Complément des commits manquants au journal | `57904ac` | — | Mise à jour du journal de bord |
| 15 | 18/12 15h45 | 2 | Fusion de `dev` dans la branche de tarification | `2363f3d` | — | Intégration des règles de remise, taxe et acompte (R8 à R12) |
| 16 | 18/12 15h48 | 2 | Fusion de la branche de tarification | `d64a73f` | — | Intégration de la tarification et des validations |
| 17 | 18/12 15h59 | 2 | Nettoyage de `/devis` et distinction nuits/montants dans la vue | `a5d0a80` | — | Réutilisation des fonctions métier ; montants affichés avec séparateur de milliers |
| 18 | 18/12 16h12 | 3 | Ajout de la table de décision des pénalités d'annulation | `69980cd` | — | Seuils documentés pour les annulations en et hors haute saison |
| 19 | 18/12 16h20 | 3 | Calcul des pénalités, remboursements et reste dû | `ab6f096` | — | Création de `Annulation` et première intégration dans la route |
| 20 | 18/12 16h33 | 3 | Raccordement et correction de la route d'annulation | `ce65b33` | — | Application de R13–R14 et enregistrement logique de l'annulation |
| 21 | 18/12 16h45 | 3 | Fusion de `dev` dans `feature/annulation` | `2e67bc0` | — | Intégration des changements partagés sur la branche d'annulation |




## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `da322b3` | Pas de remarques| |
| 2 | `0f61fc5` | Code répétitif dans index.php (conflits du merge) | `a5d0a80`|
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | `a5d0a80`|
| 3 | `niveau-3` | `399cb1b` |
