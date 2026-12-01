SET NAMES utf8mb4;
USE agripulse;

DROP TABLE IF EXISTS recommandations;
DROP TABLE IF EXISTS diagnostics;

CREATE TABLE diagnostics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    parcelle VARCHAR(60) NOT NULL,
    date_analyse DATE NOT NULL,
    ph DECIMAL(3,1) NOT NULL,
    humidite DECIMAL(4,1) NOT NULL,
    azote INT NOT NULL,
    phosphore INT NOT NULL,
    potassium INT NOT NULL,
    statut ENUM('en_attente', 'valide') NOT NULL DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_diagnostics_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recommandations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    diagnostic_id INT NOT NULL,
    type ENUM('amendement', 'fertilisation', 'irrigation', 'culture') NOT NULL,
    titre VARCHAR(120) NOT NULL,
    description VARCHAR(500) NOT NULL,
    priorite ENUM('haute', 'moyenne', 'basse') NOT NULL DEFAULT 'moyenne',
    origine ENUM('auto', 'expert') NOT NULL DEFAULT 'expert',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_recommandation_type (diagnostic_id, type),
    CONSTRAINT fk_recommandations_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO diagnostics (id, user_id, parcelle, date_analyse, ph, humidite, azote, phosphore, potassium, statut) VALUES
(1, 2, 'Champ Nord', '2026-10-15', 5.4, 18.0, 12, 20, 140, 'valide'),
(2, 2, 'Oliveraie Sud', '2026-11-20', 7.1, 35.0, 30, 25, 180, 'en_attente'),
(3, 2, 'Serre 2', '2026-11-28', 8.4, 85.0, 15, 10, 90, 'en_attente');

INSERT INTO recommandations (diagnostic_id, type, titre, description, priorite, origine) VALUES
(1, 'amendement', 'Chaulage du sol', 'Sol acide (pH 5.4) : apporter de la chaux agricole pour remonter le pH vers 6.5.', 'haute', 'auto'),
(1, 'irrigation', 'Irrigation goutte-à-goutte', 'Humidité faible (18 %) : installer un goutte-à-goutte et arroser tôt le matin.', 'haute', 'auto'),
(1, 'fertilisation', 'Fertilisation ciblée', 'Carence détectée : azote. Apporter un engrais adapté en plusieurs fois.', 'moyenne', 'auto'),
(1, 'culture', 'Rotation avec légumineuses', 'Semer fèves ou pois chiches la saison prochaine pour enrichir le sol en azote.', 'basse', 'expert'),
(2, 'culture', 'Sol équilibré', 'Les valeurs sont bonnes : continuer la rotation des cultures et l''apport de compost.', 'basse', 'auto'),
(3, 'amendement', 'Correction du pH basique', 'Sol basique (pH 8.4) : apporter du soufre ou de la matière organique (compost).', 'moyenne', 'auto'),
(3, 'irrigation', 'Drainage de la parcelle', 'Sol trop humide (85 %) : réduire l''arrosage et améliorer le drainage.', 'moyenne', 'auto'),
(3, 'fertilisation', 'Fertilisation ciblée', 'Carences détectées : azote, phosphore, potassium. Apporter un engrais adapté en plusieurs fois.', 'haute', 'auto');