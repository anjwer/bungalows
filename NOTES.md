# Notes du binôme

**Binôme :** Anjara RAMANIBOLA (A) et Nampoina RAZAFINDRAIBE (B)
**Groupe / classe :** P18 B

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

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

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
