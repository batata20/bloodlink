-- Module Evenements et Locaux.
-- A executer APRES database/bloodlink.sql, en ayant selectionne la base bloodlink.
-- Ne supprime aucune table ni donnee existante.
SET NAMES utf8mb4;

-- Un local = un lieu pouvant accueillir des evenements (photo = piece jointe facultative).
CREATE TABLE IF NOT EXISTS locals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    address VARCHAR(255) NOT NULL,
    capacity INT NOT NULL,
    status ENUM('available', 'full') NOT NULL DEFAULT 'available',
    photo VARCHAR(255) NULL
) ENGINE=InnoDB;

-- Un evenement a lieu dans un local. Un local qui a des evenements ne peut pas etre supprime.
CREATE TABLE IF NOT EXISTS evenements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    type ENUM('collecte', 'sensibilisation', 'campagne_mobile', 'formation') NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    representative VARCHAR(120) NOT NULL,
    local_id INT NOT NULL,
    CONSTRAINT fk_evenements_local FOREIGN KEY (local_id) REFERENCES locals(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Donnees de demonstration (dates relatives a aujourd'hui, sans doublon si le script est rejoue).
INSERT IGNORE INTO locals (name, address, capacity, status) VALUES
('Centre National de Transfusion Sanguine', '12 Rue Khartoum, Tunis', 120, 'available'),
('Salle des Fêtes de Sousse', 'Avenue Habib Bourguiba, Sousse', 80, 'full'),
('Hôpital Régional de Sfax', 'Route de Tunis km 3, Sfax', 150, 'available');

INSERT INTO evenements (title, type, start_date, end_date, representative, local_id)
SELECT 'Grande collecte de décembre', 'collecte',
       DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 8 HOUR, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 17 HOUR,
       'Amira Ben Salah', id FROM locals WHERE name = 'Centre National de Transfusion Sanguine'
  AND NOT EXISTS (SELECT 1 FROM evenements WHERE title = 'Grande collecte de décembre');

INSERT INTO evenements (title, type, start_date, end_date, representative, local_id)
SELECT 'Journée de sensibilisation lycées', 'sensibilisation',
       DATE_ADD(CURDATE(), INTERVAL 14 DAY) + INTERVAL 9 HOUR, DATE_ADD(CURDATE(), INTERVAL 14 DAY) + INTERVAL 13 HOUR,
       'Karim Trabelsi', id FROM locals WHERE name = 'Salle des Fêtes de Sousse'
  AND NOT EXISTS (SELECT 1 FROM evenements WHERE title = 'Journée de sensibilisation lycées');

INSERT INTO evenements (title, type, start_date, end_date, representative, local_id)
SELECT 'Collecte mobile universitaire', 'campagne_mobile',
       DATE_ADD(CURDATE(), INTERVAL 20 DAY) + INTERVAL 10 HOUR, DATE_ADD(CURDATE(), INTERVAL 21 DAY) + INTERVAL 16 HOUR,
       'Sarra Mejri', id FROM locals WHERE name = 'Hôpital Régional de Sfax'
  AND NOT EXISTS (SELECT 1 FROM evenements WHERE title = 'Collecte mobile universitaire');
