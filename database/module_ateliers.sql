SET NAMES utf8mb4;
USE agripulse;

DROP TABLE IF EXISTS sessions_atelier;
DROP TABLE IF EXISTS ateliers;

CREATE TABLE ateliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(100) NOT NULL,
    theme ENUM('compostage', 'agroecologie', 'eau', 'semences', 'energie') NOT NULL,
    description VARCHAR(500) NOT NULL,
    duree_heures TINYINT NOT NULL,
    capacite_max INT NOT NULL,
    niveau ENUM('debutant', 'intermediaire', 'avance') NOT NULL DEFAULT 'debutant',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE sessions_atelier (
    id INT AUTO_INCREMENT PRIMARY KEY,
    atelier_id INT NOT NULL,
    animateur_id INT NOT NULL,
    date_session DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    lieu VARCHAR(80) NOT NULL,
    places INT NOT NULL,
    statut ENUM('proposee', 'confirmee', 'annulee') NOT NULL DEFAULT 'proposee',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sessions_atelier FOREIGN KEY (atelier_id) REFERENCES ateliers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sessions_animateur FOREIGN KEY (animateur_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO ateliers (id, titre, theme, description, duree_heures, capacite_max, niveau, actif) VALUES
(1, 'Compostage à la ferme', 'compostage', 'Transformer les déchets verts et le fumier en compost de qualité pour nourrir le sol.', 3, 20, 'debutant', 1),
(2, 'Agroécologie et rotation des cultures', 'agroecologie', 'Planifier les rotations, associer les cultures et réduire les intrants chimiques.', 4, 25, 'intermediaire', 1),
(3, 'Irrigation économe en eau', 'eau', 'Installer et régler un système goutte-à-goutte, piloter l''arrosage selon l''humidité du sol.', 2, 15, 'debutant', 1),
(4, 'Semences paysannes', 'semences', 'Sélectionner, sécher et conserver ses propres semences de variétés locales tunisiennes.', 3, 12, 'avance', 1),
(5, 'Énergie solaire à la ferme', 'energie', 'Dimensionner une pompe solaire pour l''irrigation et réduire la facture d''énergie.', 2, 10, 'intermediaire', 0);

INSERT INTO sessions_atelier (atelier_id, animateur_id, date_session, heure_debut, heure_fin, lieu, places, statut) VALUES
(1, 2, '2026-11-15', '09:00', '12:00', 'Ferme Mansouri, Béja', 15, 'confirmee'),
(1, 2, '2026-12-12', '09:00', '12:00', 'Ferme Mansouri, Béja', 18, 'confirmee'),
(3, 2, '2026-12-20', '14:00', '16:00', 'Sidi Bouzid', 10, 'proposee'),
(2, 2, '2027-01-10', '08:30', '12:30', 'Nabeul', 20, 'proposee');