-- =========================================================
-- AgriPulse — Module 1 : Gestion des Récoltes & Rendements
-- Responsable : Adem Ben Mimoun
-- Entités : SaisonAgricole (1) ──< (N) Recolte   [FK recoltes.saison_id]
-- À importer APRÈS database/agripulse.sql (onglet SQL de phpMyAdmin)
-- =========================================================
SET NAMES utf8mb4;
USE agripulse;

DROP TABLE IF EXISTS recoltes;
DROP TABLE IF EXISTS saisons_agricoles;

CREATE TABLE saisons_agricoles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    culture VARCHAR(60) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    objectif_tonnes DECIMAL(10,2) NOT NULL,
    statut ENUM('planifiee', 'en_cours', 'cloturee') NOT NULL DEFAULT 'planifiee',
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_saison_dates CHECK (date_fin > date_debut),
    CONSTRAINT chk_saison_objectif CHECK (objectif_tonnes > 0)
) ENGINE=InnoDB;

CREATE TABLE recoltes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    saison_id INT NOT NULL,
    agriculteur_id INT NOT NULL,
    produit VARCHAR(80) NOT NULL,
    parcelle VARCHAR(80) NOT NULL,
    date_recolte DATE NOT NULL,
    quantite_kg DECIMAL(10,2) NOT NULL,
    superficie_ha DECIMAL(8,2) NOT NULL,
    qualite ENUM('premium', 'standard', 'declassee') NOT NULL DEFAULT 'standard',
    observations VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recoltes_saison FOREIGN KEY (saison_id) REFERENCES saisons_agricoles(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_recoltes_agriculteur FOREIGN KEY (agriculteur_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_recolte_quantite CHECK (quantite_kg > 0),
    CONSTRAINT chk_recolte_superficie CHECK (superficie_ha > 0)
) ENGINE=InnoDB;

-- Données de démonstration
INSERT INTO saisons_agricoles (id, nom, culture, date_debut, date_fin, objectif_tonnes, statut, description) VALUES
(1, 'Campagne oléicole 2025-2026', 'Olives', '2025-10-15', '2026-02-28', 60.00, 'cloturee', 'Récolte des olives à huile — Sfax & Sousse'),
(2, 'Moisson céréalière 2026', 'Blé dur', '2026-05-20', '2026-07-31', 45.00, 'cloturee', 'Moisson du blé dur — Béja & Jendouba'),
(3, 'Campagne oléicole 2026-2027', 'Olives', '2026-10-15', '2027-02-28', 70.00, 'en_cours', 'Récolte des olives à huile — saison en cours'),
(4, 'Agrumes Cap Bon 2026-2027', 'Agrumes', '2026-11-01', '2027-04-30', 30.00, 'en_cours', 'Maltaise et clémentines — Nabeul'),
(5, 'Maraîchage printemps 2027', 'Tomates', '2027-03-01', '2027-06-30', 25.00, 'planifiee', 'Tomates de plein champ — Kairouan');

INSERT INTO recoltes (saison_id, agriculteur_id, produit, parcelle, date_recolte, quantite_kg, superficie_ha, qualite, observations) VALUES
(1, 2, 'Olives Chemlali', 'Parcelle Nord', '2025-11-20', 18500.00, 4.00, 'premium', 'Très bon taux d''huile'),
(1, 2, 'Olives Chemlali', 'Parcelle Sud', '2026-01-10', 21000.00, 5.50, 'standard', NULL),
(2, 2, 'Blé dur Karim', 'Champ Est', '2026-06-15', 16200.00, 6.00, 'standard', 'Grain bien rempli'),
(3, 2, 'Olives Chétoui', 'Parcelle Nord', '2026-11-18', 9800.00, 2.50, 'premium', 'Début de campagne'),
(4, 2, 'Oranges Maltaise', 'Verger Cap Bon', '2026-11-25', 7400.00, 1.80, 'standard', NULL);
