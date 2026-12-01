SET NAMES utf8mb4;
USE agripulse;

DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS materiels;

CREATE TABLE materiels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    categorie ENUM('tracteur', 'irrigation', 'recolte', 'outillage', 'transport') NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    prix_jour DECIMAL(8,2) NOT NULL,
    localisation VARCHAR(80) NOT NULL,
    etat ENUM('disponible', 'maintenance') NOT NULL DEFAULT 'disponible',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    materiel_id INT NOT NULL,
    user_id INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    nb_jours INT NOT NULL,
    prix_total DECIMAL(10,2) NOT NULL,
    statut ENUM('en_attente', 'confirmee', 'annulee') NOT NULL DEFAULT 'en_attente',
    commentaire VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reservations_materiel FOREIGN KEY (materiel_id) REFERENCES materiels(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO materiels (id, nom, categorie, description, prix_jour, localisation, etat) VALUES
(1, 'Tracteur John Deere 6120M', 'tracteur', 'Tracteur 120 ch avec charrue et remorque', 250.00, 'Béja', 'disponible'),
(2, 'Moissonneuse-batteuse Claas', 'recolte', 'Idéale pour le blé et l''orge', 600.00, 'Jendouba', 'disponible'),
(3, 'Kit goutte-à-goutte 1 ha', 'irrigation', 'Tuyaux, goutteurs et filtre pour 1 hectare', 40.00, 'Sidi Bouzid', 'disponible'),
(4, 'Pulvérisateur porté 400 L', 'outillage', 'Traitement bio des cultures', 60.00, 'Nabeul', 'maintenance'),
(5, 'Camionnette frigorifique', 'transport', 'Transport des récoltes fraîches', 180.00, 'Sfax', 'disponible');

INSERT INTO reservations (materiel_id, user_id, date_debut, date_fin, nb_jours, prix_total, statut, commentaire) VALUES
(1, 2, '2026-12-05', '2026-12-07', 3, 750.00, 'confirmee', 'Labour du Champ Nord'),
(3, 2, '2026-12-10', '2026-12-19', 10, 400.00, 'en_attente', NULL),
(5, 2, '2026-11-20', '2026-11-21', 2, 360.00, 'confirmee', 'Livraison oranges');