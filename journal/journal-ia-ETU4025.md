# Journal d'usage de l'IA individuel

**Nom et prénom :** RAMANIBOLA Anjara
**Numéro étudiant :** ETU4025
**Binôme avec :** RAZAFINDRAIBE Nampoina (ETU4017)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h42 | Gemini | Génération de la classe de validation de réservation en prenant en compte les contraintes posées | Gardée | Ajout de la classe ValidationDemande | ylang 2 adultes 1 enfant | `d725d71` |
| 2 | 12h30 | Gemini | Fonction de validation demande dans index.php | gardée | | relecture | `bb123e3` |
| 3 | 13h50 | Gemini | Syntaxe pour savoir dans quelle saison se trouve une date | gardée | | relecture | `f85e4ca` |
| 4 | 15h00| Gemini | Calcul du devis et affichage dans `POST /devis`| modifiée | les syntaxes que j'ai adpaté au projet, les chemins et noms des fonctions, la signature de calculerSousTotal | Jeu d'essai niveau 2 | `37c78fb` |
| 5 | 15h30–15h40 | ChatGPT Codex (GPT-6) | Diagnostic de l'erreur 500 dans les contrôles et la tarification | Modifiée | Déclaration statique du calcul du week-end ; validation de la date du jour et correction de messages | Syntaxe PHP et cas ciblés : tarifs, séjours minimums, date invalide et capacité ; résultats conformes | `d64a73f` |
| 6 | 15h45–15h59 | ChatGPT Codex (GPT-6) | Suppression des calculs répétés dans `/devis` et distinction entre nombre de nuits et montants dans la vue | Modifiée | Réutilisation de `sejourMinimum`, `sejourContientHauteSaison` et `calculerSousTotal` ; affichage de « nuit(s) » et des montants formatés | Relecture du diff ; pas de test du rendu final | `a5d0a80` |
| 7 | 16h20 | Gemini |Génération de la fonction qui calcule les pénalités et les remboursements en cas d'annulation | gardée | | relecture | `ab6f096` |
| 8 | 16h28 | ChatGPT Codex (GPT-6) | Raccordement de la route d'annulation aux règles R13–R14 | Gardée et adaptée | Contrôle de la date, appel d'`Annulation::calculerAnnulation`, détection haute saison sur la nuit d'arrivée, mise à jour logique avec `annulee_le` | Relecture ; pas de test HTTP | `ce65b33` |


## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : Dans la première version de la tarification, `coefficientWeekend()` était déclarée comme méthode d’instance alors qu’elle était appelée statiquement par `calculerPrixNuit()`. L’erreur 500 et la vérification de sa déclaration dans `Tarification.php` ont révélé l’incohérence ; la méthode a été déclarée `static`.
2. Une chose comprise grâce à elle : Pour une division entière avec arrondi au plus proche, on ajoute toujours la moitié du diviseur avant d’appeler `intdiv()`. Par exemple, pour calculer une pénalité de **30 %** sur `100 005 Ar` : `(100 005 * 30 + 50) / 100` donne `30 002 Ar` (sans `+ 50`, `intdiv()` couperait les décimales vers zéro). C’est le même principe que pour le devis, juste avec `100` et `50` au lieu de `10 000` et `5 000`.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R6

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
