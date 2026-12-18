# Journal de bord individuel

**Nom et prénom :** RAZAFINDRAIBE Nampoina
**Numéro étudiant :** ETU4017
**Binôme avec :** RAMANIBOLA Anjara (ETU4025)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 14h30 | 1 | Disponibilité (R2) : classe `Disponibilite` + requête SQL de comptage des conflits (réservations CONFIRMEE + fermetures) | `aa7ff09` | Ylang 14→16 janv : refus occupé ; Ylang 16→18 janv : accepté ; Vanille 2→4 mars : refus fermeture ; Vanille 27 fév→1 mars : accepté | Requête avec paramètres liés, possibilité d'ignorer une réservation |
| 2 | 18/12 15h00 | 1 | Fusion de la route `POST /devis` : appel de `ValidationDemande::verifier` (A) puis `Disponibilite::estDisponible` (B) | `e3d0209` | Les 15 jeux d'essai du niveau 1 passent | Route unique, dispo vérifiée seulement si la demande est valide |
| 3 | 18/12 13h47 | 2 | Remise de longue durée (R8) | `f8734a8` | 6 cas de pourcentage (1, 6, 7, 13, 14, 20 nuits) + jeu d'essai B (1 332 000 → 133 200) et F (3 700 000 → 555 000) | Arrondi entier avec `intdiv(valeur * pct + 50, 100)` |
| 4 | 18/12 14h00 | 2 | Remise de fidélité (R9) | `00c9669` | faly=5, rakoto=2, inconnu=0, email majuscules=5 ; pourcentage 6 cas OK ; haute saison 7 cas OK | `estHauteSaison` temporaire, à remplacer par la classe `Saison` de A |
| 5 | 18/12 14h25 | 2 | Non-cumul des remises (R10) | `bef2d53` | 10 cas de `choisir` OK + 8 exemples du sujet (B, C, D, D2, E, F, G, H) OK | Méthode `appliquer` déjà en place pour le montant |
| 6 | 18/12 14h30 | 2 | Taxe de séjour (R11) | `abe58ff` | 8 cas OK (dont 14 nuits → 28 000, 0 adulte → 0) + exemples A, B, D, D2, E, F, G, H | Enfants exonérés, plafond 7 nuits |
| 7 | 18/12 14h40 | 2 | Acompte (R12) | `70432cd` | 10 cas OK (dont G : 3 jours avant → net entier ; seuil 7 jours) + exemples A, B, D, D2, E, F, G, H | Arrondi millier sup `intdiv(x + 999, 1000) * 1000`, plafonné au net |
| 8 | 18/12 15h20 | 2 | Branchement du devis complet dans `POST /devis` : sous-total (A), remises (B), taxe (B), total, acompte (B) | `8b00df9` | Exemples A à H du sujet OK ; séjour minimal 3 cas OK | Remplacement de `Remise::estHauteSaison` temporaire par `Tarification::coefficientSaison` ; correction de `Tarification` (static + ordre arguments) |
| 9 | 18/12 16h15 | 3 | Réservation sûre (R15) | `da2ecae` | Réserver 2 fois le même séjour => le second est refusé ; `concurrence.php` : (a) double réservation sans verrou, (b) seconde refusée avec `BEGIN IMMEDIATE` | `verse` = acompte, `cree_le` = dateDuJour, pas de `date()` caché |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `bb123e3` | Code de validation relu : `ValidationDemande::verifier` renvoie bien une liste de textes, `validerDates` court-circuite le reste si les dates sont invalides. Remarque : le message « La date de départ doit être strictement après la date de départ/arrivée » contient une coquille (« date de départ/arrivée »). | `e3d0209` |
| 2 | `d64a73f` | Code de tarification relu : `coefficientSaison` couvre bien les 3 saisons avec bornes incluses (07-15→09-15, 12-15→01-05, 05-01→07-14, 09-16→11-30). Deux bugs corrigés avant branchement : (1) `coefficientWeekend` n'avait pas `static` → ajouté ; (2) dans `calculerSousTotal`, les arguments de `calculerPrixNuit($prixBase, $nuit)` étaient inversés → remis dans l'ordre `($nuit, $prixBase)`. `sejourMinimum` renvoie bien 5 si nuit entre 24/12 et 01/01, sinon 3 si haute saison, sinon 1. | `a5d0a80` |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `da322b3` |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
