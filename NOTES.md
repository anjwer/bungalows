# Notes du binôme

**Binôme :** Anjara RAMANIBOLA (A) et Nampoina RAZAFINDRAIBE (B)
**Groupe / classe :** P18 B

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
| Classe | Rôle |
|---|---|
| `Base` | Connexion SQLite (fournie) |
| `Dates` | Outils de dates (fournis) |
| `ValidationDemande` | R1, R3, R4, R7 (A) |
| `Disponibilite` | R2 : comptage SQL des conflits réservations + fermetures (B) |
| `Tarification` | R5, R6 : coefficient saison, week-end, prix des nuits (A) |
| `Remise` | R8, R9, R10 : longue durée, fidélité, non-cumul (B) |
| `Taxe` | R11 : taxe de séjour (B) |
| `Acompte` | R12 : acompte (B) |
| `Reservation` | R15 : réservation sûre en transaction `BEGIN IMMEDIATE` (B) |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Arrivée le jour d'un départ (Ylang 16→18 janv 2027) | Accepté : le jour du départ n'est pas une nuit | Test navigateur + `test-dispo.php` |
| 2 | R2 | Chevauchement d'une seule nuit (Ylang 13→15 janv 2027) | Refusé : une nuit en commun | Test navigateur |
| 3 | R2 | Fermeture Vanille 1→8 mars 2027, départ le 1er mars | Accepté : le départ le jour de la fermeture n'est pas une nuit | Test navigateur |
| 4 | R10 | Égalité longue durée 10 % / fidélité 10 % | Longue durée retenue (R10) | `test-noncumul.php` |
| 5 | R9 | Haute saison → fidélité annulée (E : 5 nuits, faly, juillet) | Aucune remise | `test-noncumul.php` + exemple E |
| 6 | R12 | Arrivée dans moins de 7 jours (G : 3 jours avant) | Acompte = net entier | `test-acompte.php` |
| 7 | R11 | 14 nuits (F) | Taxe plafonnée à 7 nuits = 28 000 | `test-taxe.php` |
| 8 | R15 | Deux réservations simultanées | `BEGIN IMMEDIATE` → seconde refusée | `concurrence.php` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
| --- | --- | --- |
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

| Période 1          | Période 2        | Chevauchement ?              |
|--------------------|------------------|------------------------------|
| 10 → 14 janvier    | 14 → 16 janvier  | Non (départ = arrivée)       |
| 10 → 14 janvier    | 13 → 15 janvier  | Oui (nuit du 13)             |
| 10 → 20 janvier    | 12 → 13 janvier  | Oui (nuit du 12)             |
| 10 → 12 janvier    | 10 → 12 janvier  | Oui (nuits 10 et 11)         |

1. Condition unique : existant.arrivee < nouvelle.depart
AND existant.depart > nouvelle.arrivee
(deux segments se chevauchent si le début de l'un est strictement
avant la fin de l'autre, et vice versa ; bornes égales = pas de
chevauchement car le jour du départ n'est pas une nuit).

2. Exemple réel : un client quitte le bungalow le 16 au matin, un autre
arrive le 16 à midi. Le bungalow est libre la nuit du 16. Refuser
l'arrivée le jour d'un départ ferait perdre une nuit de location.

**Question 3:** différence « non cumulable » (R10) vs « non applicable » (R9).
Exemple C : les deux remises existent (longue durée 10 %, fidélité 8 %),
mais R10 dit qu'elles ne se cumulent pas => on garde la plus forte
(longue durée). Exemple E : la fidélité n'existe pas du tout car une
nuit est en haute saison (R9 l'interdit) => seule la longue durée
pourrait s'appliquer, mais 5 nuits < 7 donc aucune remise.

**Question 4 :** pourquoi taxe = 28 000 pour 14 nuits (F).
La taxe ne s'applique que sur les 7 premières nuits :
2 000 × 2 adultes × 7 = 28 000, pas 2 000 × 2 × 14 = 56 000.

**Question 6 :** pourquoi `DELETE` serait une erreur (2 informations perdues).
(1) L'historique des séjours terminés pour la remise de fidélité (R9) : un séjour supprimé ne compte plus.
(2) Les données comptables (pénalité, remboursement, date d'annulation) et la traçabilité pour la gérante.

**Question 7 :** séquence de double réservation + rôle de `BEGIN IMMEDIATE`.
Séquence : C1 lit (libre) → C2 lit (libre) → C1 insère → C2 insère → deux lignes.
`BEGIN IMMEDIATE` acquiert le verrou d'écriture avant la lecture : C2 ne peut pas commencer sa transaction tant que C1 n'a pas commit, donc il lit après l'insertion de C1 et voit le conflit.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
Symptôme : `php test-fidelite.php` plantait avec `Undefined type 'Bungalows\PDO'`.
Cause : dans `namespace Bungalows;`, `PDO` était cherché dans `Bungalows\PDO` au lieu de la classe globale `\PDO`.
Correction : ajout de `use PDO;` en haut de `src/Remise.php` (comme dans `Disponibilite.php`).
Vérification : `test-fidelite.php` repasse (4+6+7 cas OK).