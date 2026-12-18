# Journal d'usage de l'IA individuel

**Nom et prénom :** RAZAFINDRAIBE Nampoina
**Numéro étudiant :** ETU4017
**Binôme avec :** RAMANIBOLA Anjara (ETU4025)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 18/12 11h00 | Assistant IA (chat) | Appui lors de l'impplémentation de `Disponibilite` | Gardée, modifiée | Ajout de la méthode `compterConflits` séparée, ajout du paramètre `$ignorerReservationId`, vérification des fermetures | Tests `test-dispo.php` : 6 cas sur 6 OK ; jeux d'essai niveau 1 dans le navigateur | `aa7ff09` |
| 2 | 18/12 12h30 | Assistant IA (chat) | Fusionner la route `POST /devis` de Anjara avec mon appel `Disponibilite` | Gardée, modifiée | Ajout du `use Bungalows\Disponibilite;`, ajout du bloc dispo après la validation, second `if ($erreurs)` pour le refus dispo | Les 15 jeux d'essai niveau 1 passent | `e3d0209` |
| 3 | 18/12 13h00 | Assistant IA (chat) | Écrire la remise de longue durée (R8) avec arrondi entier | Gardée, modifiée | Ajout de la méthode `appliquer` séparée pour réutiliser l'arrondi en R9/R10, ajout des bornes 14 et 7 dans le bon ordre | `test-remise.php` : 6 cas sur 6 OK + jeux d'essai B et F | `f8734a8` |
| 4 | 18/12 13h50 | Assistant IA (chat) | Générer le comptage SQL compterSejoursTermines() et test-fidelite.php | Gardée, modifiée |  | `test-fidelite.php` : 4+6+7 cas OK | `00c9669` |
| 5 | 18/12 14h30 | Assistant IA (chat) | Coder l'acompte (R12) | Gardée, modifiée | Correction du seuil : `< 7` (pas `<= 7`) ; plafonnement `min($arrondiMillier, $net)` ; test du cas limite 7 jours | `test-acompte.php` : 10 cas OK + exemples du sujet | `70432cd` |
| 6 | 18/12 14h50 | Assistant IA (chat) | Brancher le devis complet dans `POST /devis` | Gardée, modifiée | Correction de `Tarification` (static, ordre des args) ; remplacement de `estHauteSaison` temporaire ; ajout du séjour minimal | Exemples A à H OK ; séjour minimal 3 cas OK | `8b00df9` |
| 7 | 18/12 16h00 | Assistant IA (chat) | Coder la réservation sûre (R15) + `concurrence.php` | Gardée, modifiée | Ajout du flag `$enTransaction` pour `ROLLBACK` propre ; `BEGIN IMMEDIATE` avant la vérif dispo ; script `concurrence.php` avec 2 connexions | `concurrence.php` : partie (a) double réservation, partie (b) seconde refusée ; test navigateur 2 réservations successives | `da2ecae` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
