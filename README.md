# AgriPulse — Transition Écologique & Agriculture Intelligente

Plateforme web collaborative développée en **PHP 8 (Architecture MVC)** et **MySQL** dans le cadre du module **Projet Technologies Web 2A** à **ESPRIT** (Année universitaire 2026–2027 — Classe **2A14**, Groupe **04**).

## Description

**AgriPulse** centralise le pilotage agronomique et la transition écologique autour de 5 modules complémentaires :
1. **Gestion des Récoltes & Rendements** (`Recolte` / `SaisonAgricole`) — Suivi des quantités récoltées, qualité et rendements saisonniers.
2. **Gestion des Cultures & Plantations** (`Plantation` / `VarieteCulture`) — Suivi du cycle de vie depuis le semis jusqu'à la maturation.
3. **Partage d'Équipements Agricoles** (`Reservation` / `Materiel`) — Économie circulaire et location d'outils agricoles.
4. **Sensibilisation & Ateliers Écologiques** (`SessionAtelier` / `AtelierEco`) — Organisation de formations et ateliers pratiques.
5. **Conseil & Diagnostic des Sols** (`Diagnostic` / `Recommandation`) — Analyses chimiques (pH, humidité, azote NPK) et préconisations agronomiques.

### Fonctionnalités du Socle Utilisateurs & Sécurité
* **Inscription multi-profils avec règles métiers tunisiennes** :
  * **Agriculteur / Producteur** : CIN (8 chiffres), localisation de l'exploitation (Gouvernorat/Délégation), type d'activité, superficie, et upload sécurisé de justificatifs (CIN Recto/Verso + Attestation UTAP/CRDA ou Patente agricole) — compte créé en statut *En attente de vérification* jusqu'à validation par l'administrateur.
  * **Client Particulier (B2C)** : Activation immédiate après inscription et validation des coordonnées de livraison.
  * **Client Professionnel (B2B)** : Raison sociale, Matricule Fiscal tunisien, siège social, et upload de Patente / extrait RNE — validation administrative requise.
* **CRUD complet des utilisateurs & workflow d'approbation** (Ajout, Consultation, Modification, Suppression, Vérification des dossiers, Suspension) dans le Back-Office.
* **Sécurité avancée** : hachage `password_hash()` (BCRYPT), requêtes préparées PDO (`ATTR_EMULATE_PREPARES => false`), protection XSS (`htmlspecialchars()`), protection CSRF (`csrf_token` + `hash_equals()`), upload sécurisé (vérification MIME + taille max), sessions durcies (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`, expiration 30 min, `session_regenerate_id()`), et en-têtes HTTP de sécurité.
* **Contrôle de saisie double** : validation JavaScript temps réel sous chaque champ + validation PHP stricte côté serveur.

## Table des Matières
* [Installation](#installation)
* [Configuration](#configuration)
* [Utilisation](#utilisation)
* [Architecture MVC](#architecture-mvc)
* [Contributions](#contributions)
* [Licence](#licence)

## Installation

1. **Prérequis** : Installer **XAMPP** (PHP >= 8.0, Apache, MySQL / phpMyAdmin).
2. **Cloner le dépôt** dans le répertoire `htdocs` de XAMPP :
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/bmn-Adem/2A14-AgriPulse.git
   cd 2A14-AgriPulse
   ```
3. **Créer la base de données** : dans phpMyAdmin, importer `database/agripulse.sql`, puis les scripts des modules (`database/module_recoltes.sql`, `database/module_plantations.sql`, `database/module_materiels.sql`, `database/module_ateliers.sql`, `database/module_diagnostics.sql`).
4. **Lancer l'application** : démarrer Apache et MySQL dans XAMPP, puis ouvrir `http://localhost/2A14-AgriPulse/index.php`.
   * Administrateur : `admin@agripulse.tn` / `password`
   * Agriculteur : `agriculteur@agripulse.tn` / `password`

## Module 1 — Récoltes & Rendements (Adem Ben Mimoun)

**Entités liées par jointure :** `SaisonAgricole` (1) ──< (N) `Recolte` via la clé étrangère `recoltes.saison_id` (chaque récolte est aussi rattachée à un agriculteur `users.id`).

**Installation :** après `database/agripulse.sql`, importer `database/module_recoltes.sql` dans phpMyAdmin (onglet *SQL* ou *Importer*).

| Couche | Fichiers |
|---|---|
| Modèles | `models/SaisonAgricoleModel.php`, `models/RecolteModel.php` |
| Contrôleur | `controllers/RecolteController.php` |
| Back-Office | `views/back/recoltes.php` (`?action=admin_recoltes`) — CRUD Saisons + CRUD Récoltes |
| Front-Office | `views/front/recoltes.php` (`?action=recoltes`) — consultation publique + CRUD « Mes récoltes » pour l'agriculteur |
| Validation JS | `public/assets/js/recoltes.js` |

**Règles métiers :**
1. Une récolte ne peut être ajoutée, modifiée ou supprimée que dans une saison **en cours** (les récoltes des saisons clôturées sont archivées).
2. La date de récolte doit être **comprise dans la période de la saison** et ne peut pas être future.
3. Le **rendement (t/ha)** est calculé automatiquement et doit rester plausible (≤ 100 t/ha).
4. Une saison dure **au plus 12 mois**, avec une date de fin postérieure à la date de début.
5. Une saison contenant des récoltes **ne peut pas être supprimée**, ni réduite au point d'exclure des récoltes existantes.
6. Un agriculteur ne gère **que ses propres récoltes** (Front-Office).

## Module 2 — Cultures & Plantations (Yassine Annebi)

**Entités liées par jointure :** `VarieteCulture` (1) ──< (N) `Plantation` via la clé étrangère `plantations.variete_id` (chaque plantation est aussi rattachée à un agriculteur `users.id`).

**Installation :** après `database/agripulse.sql`, importer `database/module_plantations.sql` dans phpMyAdmin.

| Couche | Fichiers |
|---|---|
| Modèles | `models/VarieteCultureModel.php`, `models/PlantationModel.php` |
| Contrôleur | `controllers/PlantationController.php` |
| Back-Office | `views/back/plantations.php`, `views/back/plantation_form.php`, `views/back/varietes.php`, `views/back/variete_form.php` |
| Front-Office | `views/front/plantations.php` (catalogue + « Mon calendrier de cultures »), `views/front/plantation_form.php` |
| Validation JS | `public/assets/js/plantations.js` (API Constraint Validation + règles métier) |

**Règles métiers :**
1. La **date de récolte prévue** est calculée automatiquement : date de semis + durée du cycle de la variété.
2. Le semis n'est autorisé que pendant la **fenêtre de semis** de la variété (ex. blé : novembre → décembre).
3. Le **statut** suit le cycle de vie (semée → en croissance → prête → récoltée) : il ne peut qu'avancer ; « récoltée » et « échec » sont définitifs.
4. **Rotation des parcelles** : une parcelle ne porte qu'une seule culture active à la fois.
5. Une plantation ne peut être déclarée « prête » ou « récoltée » qu'après **80 % de son cycle**.
6. Une variété utilisée **ne peut pas être supprimée** ; si sa durée de cycle change, les dates de récolte des plantations actives sont **recalculées**.
7. Une plantation récoltée reste dans l'**historique** : elle ne peut plus être supprimée.

## Module 3 — Équipements partagés (Issra Troudi)

Entités : `Materiel` (1) → `Reservation` (N), jointure `reservations.materiel_id → materiels.id`.

- Back-office : `index.php?action=admin_materiels` et `index.php?action=admin_reservations` (CRUD complet).
- Front-office : `index.php?action=materiels` (catalogue + mes réservations) et `index.php?action=reservation_form`.
- Base : importer `database/module_materiels.sql` après `agripulse.sql`.

Règles métier :
1. Un matériel en maintenance ne peut pas être réservé.
2. Pas de chevauchement de dates pour un même matériel.
3. Prix total = nombre de jours × prix par jour (calculé automatiquement).
4. Date de début non passée, fin après début, 30 jours maximum.
5. Un matériel avec des réservations actives ne peut pas être supprimé.
6. Un agriculteur gère uniquement ses réservations, tant qu'elles sont en attente.

## Module 4 — Ateliers écologiques (Mohamed Koussay Aoun)

**Entités liées par jointure :** `AtelierEco` (1) ──< (N) `SessionAtelier` via la clé étrangère `sessions_atelier.atelier_id` (chaque session est animée par un agriculteur `users.id`).

**Installation :** après `database/agripulse.sql`, importer `database/module_ateliers.sql` dans phpMyAdmin.

| Couche | Fichiers |
|---|---|
| Modèles | `models/AtelierEcoModel.php`, `models/SessionAtelierModel.php` (setters chaînables + `hydrate()`) |
| Contrôleur | `controllers/AtelierController.php` |
| Back-Office | `views/back/ateliers.php` (catalogue en tuiles), `views/back/sessions.php` (planning) — formulaires en panneau latéral (offcanvas) |
| Front-Office | `views/front/ateliers.php` (catalogue + agenda + « Les sessions que j'anime »), `views/front/session_form.php` |
| Validation JS | `public/assets/js/ateliers.js` (contrôle à la sortie de chaque champ + aperçu de l'heure de fin) |

**Règles métiers :**
1. Une session est planifiée **au moins 3 jours à l'avance** et **au plus 6 mois** à l'avance.
2. L'**heure de fin est calculée automatiquement** (début + durée de l'atelier) et la session doit se dérouler entre **08:00 et 20:00**.
3. Le nombre de places est compris entre **5 et la capacité maximale** de l'atelier ; la capacité d'un atelier ne peut pas descendre sous les places d'une session à venir.
4. Un animateur ne peut pas animer **deux sessions le même jour**.
5. Un atelier **désactivé** n'accepte plus de nouvelles sessions ; un atelier qui a des sessions **ne peut pas être supprimé**.
6. Un agriculteur propose des sessions (statut « proposée ») qu'il peut modifier ou annuler **tant qu'elles ne sont pas confirmées** par l'administrateur.

## Module 5 — Diagnostic des sols (Amenallah Hadji)

**Entités liées par jointure :** `Diagnostic` (1) ──< (N) `Recommandation` via la clé étrangère `recommandations.diagnostic_id` (chaque diagnostic est rattaché à un agriculteur `users.id`).

**Installation :** après `database/agripulse.sql`, importer `database/module_diagnostics.sql` dans phpMyAdmin.

| Couche | Fichiers |
|---|---|
| Modèles | `models/DiagnosticModel.php`, `models/RecommandationModel.php` |
| Contrôleur | `controllers/DiagnosticController.php` |
| Back-Office | `views/back/diagnostics.php` (liste + KPIs), `views/back/diagnostic_form.php`, `views/back/diagnostic_voir.php` (détail + CRUD des recommandations) |
| Front-Office | `views/front/diagnostics.php` (« Mes diagnostics »), `views/front/diagnostic_form.php` |
| Validation JS | `public/assets/js/diagnostics.js` (validation en temps réel champ par champ) |

**Règles métiers :**
1. Les mesures doivent être **plausibles** : pH entre 0 et 14, humidité entre 0 et 100 %, N/P/K entre 0 et 1000 mg/kg.
2. La date d'analyse ne peut pas être **dans le futur** ni dater de **plus d'un an**.
3. Une même parcelle ne peut pas être analysée **deux fois en moins de 30 jours**.
4. Les **recommandations sont générées automatiquement** selon des seuils agronomiques (pH < 6 → chaulage, pH > 8 → soufre, humidité < 20 % → irrigation, carence N/P/K → fertilisation) et recalculées à chaque modification.
5. Un diagnostic ne peut pas avoir **deux recommandations du même type**.
6. Un diagnostic ne peut être **validé** que s'il a au moins une recommandation ; une fois validé, l'agriculteur ne peut plus le modifier ni le supprimer.

## Crédits visuels
* **Logo & charte graphique** : identité AgriPulse définie dans la présentation du projet (Vert Forêt `#064E3B`, Vert Éco `#16A34A`, Ocre Terre `#CA8A04`, Bleu Nuit `#0F172A`).
* **Photographies** : [Unsplash](https://unsplash.com) (licence Unsplash, usage libre), stockées localement dans `public/assets/images/`.
* **Typographies** : Exo 2 & Inter (Google Fonts).
