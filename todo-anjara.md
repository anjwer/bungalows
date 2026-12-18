# Todo détaillée — Personne A (TP Flight PHP : Bungalows de Nosy Be)

> **Répartition officielle (section 1.4 de `tp-etudiant.md`)**
> - **Niveau 1** : Validation de la demande (**R1, R3, R4**) + intégration route `POST /devis`
> - **Niveau 2** : Saisons, week-end, séjour minimal (**R5, R6, R7**)
> - **Niveau 3** : Annulation (**R13, R14**) + route `POST /annuler/@id`
> - **Transversal** : Conventions strictes, journal de bord, journal IA, `NOTES.md`, relectures croisées, étiquettes Git

---

## 0. Conventions et règles de sécurité transversales (à respecter partout)

- [ ] **Format des dates** : chaînes strictes `AAAA-MM-JJ` uniquement (pas de `2027-2-5`). Comparaisons lexicographiques `<`, `<=`, `>=` valides uniquement après validation par `Dates::lire()`.
- [ ] **Définition d'une nuit** : désignée par la date du soir. Séjour `10 → 12` = 2 nuits (`10` et `11`). Le jour du départ n'est **pas** une nuit.
- [ ] **Date du jour en paramètre** : **interdiction** d'appeler `date('Y-m-d')` dans les classes de `src/`. Passer systématiquement `$dateDuJour` (issue du champ `jour` / `jourDuFormulaire()`).
- [ ] **Arithmétique entière pour l'argent** : aucun `float` dans les calculs de montants (ariary). Arrondi à l'entier le plus proche (0,5 vers le haut) :
  ```php
  intdiv($valeur * $pourcentage + intdiv($diviseur, 2), $diviseur)
  ```
- [ ] **Sécurité SQL** : requêtes préparées avec paramètres liés (`?` ou `:param`) pour tout accès PDO. Aucune concaténation de variable utilisateur dans une requête SQL.
- [ ] **Architecture** : routes courtes dans `public/index.php` ; logique métier dans des classes de `src/` sous le namespace `Bungalows` (chargé par Composer).
- [ ] **Workflow Git** :
  - [ ] Au moins **1 commit par tâche** avec message court en français.
  - [ ] Mettre à jour `journal/journal-ETU<numéro>.md` (date/heure, niveau, tâche, hash 7 caractères, jeu d'essai vérifié).
  - [ ] Mettre à jour `journal/journal-ia-ETU<numéro>.md` à chaque usage d'un assistant IA.
  - [ ] Relire le code de la Personne B à la fin de chaque niveau avant de passer au suivant.
  - [ ] Poser et pousser les tags `niveau-1`, `niveau-2`, `niveau-3` (`git push --tags`).

---

## Niveau 1 : Validation de la demande (R1, R3, R4)

### 1.1 Structure & sécurité
- [x] Créer `src/ValidationDemande.php` (namespace `Bungalows`, `declare(strict_types=1);`).
- [x] S'assurer que la route `POST /devis` dans `public/index.php` vérifie d'abord l'existence du bungalow en base (`SELECT capacite FROM bungalow WHERE id = ?`).
  - [x] Si inexistant (`$capacite === false`), refuser proprement via `page()` avec `message['type'] = 'erreur'`.


### 1.2 R1 — Validation des dates
- [x] Utiliser `Dates::lire($arrivee)` et `Dates::lire($depart)` pour vérifier que ce sont de **vraies dates** au format strict `AAAA-MM-JJ` (rejette `2027-02-30`, `2027-2-5`, texte vide, etc.).
- [x] Vérifier que `$arrivee >= $dateDuJour` (arriver le jour même est autorisé, dans le passé est refusé).
- [x] Vérifier que `$depart > $arrivee` (départ **strictement après** l'arrivée).
- [x] **Règle d'affichage (section 2.4)** : si au moins une date est invalide, **retourner immédiatement** uniquement les refus de dates (ne pas évaluer R3, R4, ni R2).

### 1.3 R3 — Capacité
- [x] Calculer les places requises en arithmétique entière :
  ```php
  $placesRequises = $adultes + intdiv(max(0, $enfants) + 1, 2);
  ```
- [x] Refuser si `$placesRequises > $capaciteBungalow`.
- [x] Gérer les entrées négatives (`$enfants < 0`.

### 1.4 R4 — Durée et adulte minimum
- [x] Calculer le nombre de nuits avec `Dates::ecartJours($arrivee, $depart)`.
- [x] Refuser si `$nuits > 30` (30 nuits maximum inclus).
- [x] Refuser si `$adultes < 1` (au moins un adulte requis).
- [x] **Règle d'affichage (section 2.4)** : si les dates sont valides, **cumuler** les refus de R3 et R4 s'ils s'appliquent ensemble.

### 1.5 Intégration `POST /devis` (niveau 1)
- [x] Appeler `ValidationDemande::verifier(...)` avec `$jour = jourDuFormulaire()`.
- [x] Si erreurs non vides : afficher la liste `resultat['erreurs']`, `reservable => false`, `message => ['type' => 'erreur', 'texte' => 'Demande refusée.']`, et réafficher `saisie`.
- [x] Si demande valide : passer le relais à la vérification de disponibilité (R2, Personne B), puis afficher `reservable => true` et `message => ['type' => 'ok', 'texte' => 'Demande acceptable.']` si libre.

### 1.6 Jeux d'essai Niveau 1 (date du jour simulée : `2026-12-18`)
- [x] Ylang (2 pl.), `2027-02-10` → `2027-02-13`, 2 adultes / 1 enfant → **Refus** : capacité (3 pour 2).
- [x] Vanille (4 pl.), `2027-02-10` → `2027-02-13`, 2 adultes / 4 enfants → **Accepté** (4 pour 4).
- [x] Vanille (4 pl.), `2027-02-10` → `2027-02-13`, 2 adultes / 5 enfants → **Refus** : capacité (5 pour 4).
- [x] Vanille, `2027-02-10` → `2027-02-13`, 0 adulte / 1 enfant → **Refus** : au moins 1 adulte.
- [x] Vanille, `2027-02-30` → `2027-03-04`, 2 / 0 → **Refus** : date invalide (à tester via `curl` ou PHP CLI).
- [x] Vanille, `2027-02-10` → `2027-02-10`, 2 / 0 → **Refus** : départ pas strictement après l'arrivée.
- [x] Vanille, `2027-02-10` → `2027-03-13`, 2 / 0 → **Refus** : 31 nuits (> 30).
- [x] Ylang, `2026-12-10` → `2026-12-12`, 2 / 0 → **Refus** : arrivée dans le passé.
- [x] Cas cumulé : `0` adulte + `10` enfants + `35` nuits sur dates valides → **3 refus affichés ensemble**.

---

## Niveau 2 : Saisons, week-end, séjour minimal (R5, R6, R7)

### 2.1 Coordination préalable avec la Personne B
- [ ] Convenir ensemble des noms et signatures des méthodes (la Personne B a besoin du prix des nuits et de savoir si au moins une nuit est en haute saison pour R9).

### 2.2 R5 — Saison (par nuit)
- [x] Créer une classe dédiée dans `src/` (`src/Tarification.php`).
- [x] Implémenter `coefficientSaison(string $dateNuit): int` (bornes **incluses**, basée sur mois-jour `MM-JJ`) :
  - [x] **Haute (150)** : du `07-15` au `09-15`, et du `12-15` au `01-05` (attention au chevauchement de fin/début d'année).
  - [x] **Moyenne (120)** : du `05-01` au `07-14`, et du `09-16` au `11-30`.
  - [x] **Basse (100)** : le reste (`01-06` au `04-30`, `12-01` au `12-14`).
- [ ] Implémenter un utilitaire `estHauteSaison(string $dateNuit): bool` (`coefficientSaison($nuit) === 150`) réutilisable par R7, R9 et R14.

### 2.3 R6 — Week-end et prix d'une nuit
- [x] Identifier les nuits du **vendredi** (`N = 5`) et du **samedi** (`N = 6`) via `Dates::lire($nuit)->format('N')`.
- [x] Coefficient week-end : `120` si vendredi/samedi, sinon `100`.
- [x] Calculer le prix d'une nuit **en entiers uniquement** (arrondi 0,5 vers le haut) :
  ```php
  $numerateur = $prixBase * $coeffSaison * $coeffWeekend;
  $prixNuit = intdiv($numerateur + 5000, 10000);
  ```
- [ ] Implémenter `detailNuits(string $arrivee, string $depart, int $prixBase): array` utilisant `Dates::nuits($arrivee, $depart)` pour fournir le détail nuit par nuit (`[date, prix]`) et le sous-total.

### 2.4 R7 — Séjour minimal
- [x] Calculer la durée minimale requise sur **toutes** les nuits du séjour (règle la plus forte prioritaire) :
  - [x] **5 nuits** si au moins une nuit tombe entre le `12-24` et le `01-01` inclus.
  - [x] Sinon **3 nuits** si au moins une nuit est de haute saison (`150`).
  - [x] Sinon **1 nuit**.
- [ ] **Règle d'affichage (section 2.4)** : R7 (et R2) ne sont contrôlés que si la demande (R1, R3, R4) est valide. Les refus R7 et R2 peuvent s'afficher ensemble.

### 2.5 Jeux d'essai Niveau 2 (Vanille, base `180 000 Ar`)
- [ ] Prix nuit : jeudi `2027-02-04` → **180 000 Ar** (basse, semaine).
- [ ] Prix nuit : vendredi `2027-02-05` → **216 000 Ar** (basse, week-end).
- [ ] Prix nuit : vendredi `2027-07-16` → **324 000 Ar** (haute, week-end).
- [ ] Séjour minimal : `2027-12-24` → `2027-12-27` (3 nuits) → **Refus** (5 nuits minimum).
- [ ] Séjour minimal : `2027-07-14` → `2027-07-16` (2 nuits, nuit du 15 haute saison) → **Refus** (3 nuits minimum).
- [ ] Séjour minimal : `2027-12-20` → `2027-12-23` (3 nuits) → **Accepté** (haute saison, 3 nuits).

### 2.6 Fin de niveau 2
- [ ] Intégration complète avec la Personne B (R8 à R12) dans `POST /devis` (affichage nombre de nuits, sous-total, remise, net, taxe, total, acompte, détail nuit par nuit).
- [ ] Relecture croisée du code de la Personne B.
- [ ] Mise à jour des journaux (bord + IA).
- [ ] Créer et pousser le tag `niveau-2`.

---

## Niveau 3 : Annulation (R13, R14)

### 3.1 Conception préalable (dans `NOTES.md`)
- [ ] Construire dans `NOTES.md` la **table de décision** de l'annulation : une ligne par palier pour hors haute saison et haute saison.

### 3.2 R13 & R14 — Calcul de la pénalité
- [ ] Créer la classe métier d'annulation (ex. `src/Annulation.php`).
- [ ] Calculer `$joursAvant = Dates::ecartJours($dateAnnulation, $arrivee)`.
- [ ] Déterminer si la **nuit d'arrivée uniquement** est en haute saison (`estHauteSaison($arrivee)` — **R14**). Ne pas tester les autres nuits du séjour.
- [ ] Appliquer les paliers (seuils doublés si arrivée haute saison) :
  - [ ] Hors haute saison : `>= 14` → `0 %` | `7..13` → `30 %` | `2..6` → `70 %` | `<= 1` → `100 %`.
  - [ ] Haute saison : `>= 28` → `0 %` | `14..27` → `30 %` | `4..13` → `70 %` | `<= 3` → `100 %`.
- [ ] Calculer en arithmétique entière :
  - [ ] `$penalite = intdiv($net * $taux + 50, 100);`
  - [ ] `$remboursement = max(0, $verse - $penalite);`
  - [ ] `$resteDu = max(0, $penalite - $verse);`

### 3.3 Route `POST /annuler/@id` et refus d'annulation
- [ ] Récupérer la réservation par `id` (requête préparée).
- [ ] Refuser dans les 3 cas suivants :
  - [ ] Réservation inconnue.
  - [ ] Réservation déjà `ANNULEE`.
  - [ ] Date d'annulation égale ou postérieure au départ (`$dateAnnulation >= $depart`, séjour terminé).
- [ ] Suppression **logique** uniquement (jamais de `DELETE`) :
  - [ ] `UPDATE reservation SET statut = 'ANNULEE', penalite = ?, remboursement = ?, date_annulation = ? WHERE id = ?`
  - [ ] Vérifier que la réservation annulée ne bloque plus la disponibilité (R2) et ne compte plus dans les séjours terminés (R9).

### 3.4 Jeux d'essai Niveau 3 (repartir d'une base neuve pour chaque essai)
- [ ] **Rakoto (Ylang, `2027-01-10` → `2027-01-14`, net `456 000`, versé `137 000`)** :
  - [ ] `2026-12-27` (14 j) → pénalité `0`, remb. `137 000`, reste dû `0`.
  - [ ] `2027-01-03` (7 j) → pénalité `136 800` (30 %), remb. `200`, reste dû `0`.
  - [ ] `2027-01-05` (5 j) → pénalité `319 200` (70 %), remb. `0`, reste dû `182 200`.
- [ ] **Haute saison (Vanille, `2027-08-10` → `2027-08-15`, net `1 458 000`, versé `438 000`)** :
  - [ ] `2027-07-13` (28 j) → pénalité `0`, remb. `438 000`, reste dû `0`.
  - [ ] `2027-07-28` (13 j) → pénalité `1 020 600` (70 %), remb. `0`, reste dû `582 600`.
  - [ ] `2027-08-06` (4 j) → pénalité `1 020 600` (70 %), remb. `0`, reste dû `582 600`.
  - [ ] `2027-08-07` (3 j) → pénalité `1 458 000` (100 %), remb. `0`, reste dû `1 020 000`.
- [ ] Annuler une réservation déjà annulée → **Refus**.
- [ ] Annuler à la date du départ ou après → **Refus**.
- [ ] Recréer la même réservation après annulation → **Accepté**.

### 3.5 Fin de niveau 3 et livraison
- [ ] Relecture croisée du code R9/R15 et de `concurrence.php` (Personne B).
- [ ] Compléter `NOTES.md` (répartition, architecture, ≥ 5 cas limites, table de décision annulation, réponses Q1 à Q7, bogue instructif).
- [ ] Captures d'écran de la page (un devis, un refus, une réservation, une annulation).
- [ ] Vérifier que le dépôt public s'ouvre en navigation privée avec tous les commits poussés, journaux à jour et tags `niveau-1`, `niveau-2`, `niveau-3`.