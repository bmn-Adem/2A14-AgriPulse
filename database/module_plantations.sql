SET NAMES utf8mb4;
USE agripulse;

DROP TABLE IF EXISTS plantations;
DROP TABLE IF EXISTS varietes_cultures;

CREATE TABLE varietes_cultures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL UNIQUE,
    famille ENUM('cereale', 'legume', 'arboriculture', 'legumineuse', 'fourrage') NOT NULL,
    duree_cycle_jours SMALLINT NOT NULL,
    mois_semis_debut TINYINT NOT NULL,
    mois_semis_fin TINYINT NOT NULL,
    besoin_eau ENUM('faible', 'moyen', 'eleve') NOT NULL DEFAULT 'moyen',
    description VARCHAR(255) DEFAULT NULL,
    CONSTRAINT chk_variete_cycle CHECK (duree_cycle_jours BETWEEN 20 AND 400),
    CONSTRAINT chk_variete_mois CHECK (mois_semis_debut BETWEEN 1 AND 12 AND mois_semis_fin BETWEEN 1 AND 12)
) ENGINE=InnoDB;

CREATE TABLE plantations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    variete_id INT NOT NULL,
    agriculteur_id INT NOT NULL,
    parcelle VARCHAR(80) NOT NULL,
    superficie_ha DECIMAL(8,2) NOT NULL,
    date_semis DATE NOT NULL,
    date_recolte_prevue DATE NOT NULL,
    mode_culture ENUM('bio', 'conventionnel') NOT NULL DEFAULT 'bio',
    statut ENUM('semee', 'en_croissance', 'prete', 'recoltee', 'echec') NOT NULL DEFAULT 'semee',
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_plantations_variete FOREIGN KEY (variete_id) REFERENCES varietes_cultures(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_plantations_agriculteur FOREIGN KEY (agriculteur_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_plantation_superficie CHECK (superficie_ha > 0)
) ENGINE=InnoDB;

-- Données de démonstration
INSERT INTO varietes_cultures (id, nom, famille, duree_cycle_jours, mois_semis_debut, mois_semis_fin, besoin_eau, description) VALUES
(1, 'Blé dur Karim', 'cereale', 210, 11, 12, 'moyen', 'Variété tunisienne productive, adaptée au Nord-Ouest'),
(2, 'Orge Rihane', 'cereale', 180, 10, 12, 'faible', 'Résistante à la sécheresse, idéale pour le Centre'),
(3, 'Tomate Rio Grande', 'legume', 120, 2, 4, 'eleve', 'Tomate de plein champ pour la transformation'),
(4, 'Fève Badii', 'legumineuse', 150, 10, 11, 'moyen', 'Fixe l''azote : excellente en rotation après céréales'),
(5, 'Piment Baklouti', 'legume', 140, 2, 5, 'eleve', 'Piment doux du Sahel tunisien'),
(6, 'Luzerne de Gabès', 'fourrage', 90, 9, 11, 'moyen', 'Fourrage pérenne des oasis');

INSERT INTO plantations (variete_id, agriculteur_id, parcelle, superficie_ha, date_semis, date_recolte_prevue, mode_culture, statut, notes) VALUES
(1, 2, 'Champ Est', 6.00, '2025-11-20', '2026-06-18', 'conventionnel', 'recoltee', 'Bonne levée'),
(3, 2, 'Serre 1', 0.80, '2026-03-10', '2026-07-08', 'bio', 'recoltee', NULL),
(4, 2, 'Champ Est', 3.50, '2026-10-25', '2027-03-24', 'bio', 'en_croissance', 'Rotation après le blé'),
(2, 2, 'Parcelle Ouest', 4.20, '2026-11-15', '2027-05-14', 'bio', 'semee', NULL),
(1, 2, 'Champ Nord', 5.00, '2026-11-28', '2027-06-26', 'conventionnel', 'semee', 'Semis tardif');
