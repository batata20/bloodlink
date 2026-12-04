-- =====================================================================================
-- BloodLink : UNE SEULE base de données « centre et adrese11 » (nom MySQL : centre_et_adrese11)
-- UN SEUL fichier SQL : database/centre et adrese11.sql
-- Tables : adresses (1) <--- centres (N) ; needs (besoins en sang, N par centre).
-- Contient aussi les coordonnées GPS de tous les centres et des besoins en sang de démonstration,
-- nécessaires aux fonctions « Filtrer » (3 centres les plus proches) et « Près de moi » (le plus proche).
-- Import : phpMyAdmin > Importer > ce fichier. (Réimportable sans erreur.)
-- =====================================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS centre_et_adrese11 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE centre_et_adrese11;

CREATE TABLE IF NOT EXISTS adresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    code CHAR(4) NULL UNIQUE,                 -- obligatoire côté PHP
    region VARCHAR(20) NULL,                  -- obligatoire côté PHP
    latitude DECIMAL(9,6) NULL,               -- chef-lieu
    longitude DECIMAL(9,6) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS centres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    address VARCHAR(255) NOT NULL,
    postal_code CHAR(4) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(150) NULL UNIQUE,
    capacity SMALLINT UNSIGNED NOT NULL DEFAULT 20,   -- donneurs par jour
    opening_time TIME NOT NULL DEFAULT '08:00:00',
    closing_time TIME NOT NULL DEFAULT '16:00:00',
    latitude DECIMAL(9,6) NULL,
    longitude DECIMAL(9,6) NULL,
    status ENUM('pending', 'validated', 'suspended', 'banned') NOT NULL DEFAULT 'pending',
    adresse_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- RESTRICT (et non CASCADE) : supprimer un adresse ne doit jamais effacer ses centres
    CONSTRAINT fk_centres_adresse FOREIGN KEY (adresse_id) REFERENCES adresses(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS needs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    centre_id INT NOT NULL,
    blood_group ENUM('O+','O-','A+','A-','B+','B-','AB+','AB-') NOT NULL,
    urgency ENUM('low', 'medium', 'urgent') NOT NULL DEFAULT 'medium',
    quantity INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_need (centre_id, blood_group),
    CONSTRAINT fk_needs_centre FOREIGN KEY (centre_id) REFERENCES centres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO adresses (id, name, code, region, latitude, longitude) VALUES
 (1,'Tunis','1008','grand_tunis',36.8065,10.1815),
 (2,'Sfax','3000','centre_est',34.7406,10.7603),
 (3,'Sousse','4000','centre_est',35.8256,10.6370),
 (4,'Ariana','2080','grand_tunis',36.8625,10.1956),
 (5,'Nabeul','8000','nord_est',36.4561,10.7376),
 (6,'Ben Arous','2013','grand_tunis',36.7531,10.2189),
 (7,'Manouba','2010','grand_tunis',36.8101,10.0956),
 (8,'Zaghouan','1100','nord_est',36.4029,10.1429),
 (9,'Bizerte','7000','nord_est',37.2744,9.8739),
 (10,'Béja','9000','nord_ouest',36.7256,9.1817),
 (11,'Jendouba','8100','nord_ouest',36.5011,8.7802),
 (12,'Le Kef','7100','nord_ouest',36.1742,8.7049),
 (13,'Siliana','6100','nord_ouest',36.0849,9.3708),
 (14,'Monastir','5000','centre_est',35.7780,10.8262),
 (15,'Mahdia','5100','centre_est',35.5047,11.0622),
 (16,'Kairouan','3100','centre_ouest',35.6781,10.0963),
 (17,'Kasserine','1253','centre_ouest',35.1676,8.8365),
 (18,'Sidi Bouzid','9100','centre_ouest',35.0382,9.4849),
 (19,'Gabès','6000','sud_est',33.8815,10.0982),
 (20,'Médenine','4100','sud_est',33.3549,10.5055),
 (21,'Tataouine','3200','sud_est',32.9297,10.4518),
 (22,'Gafsa','2100','sud_ouest',34.4250,8.7842),
 (23,'Tozeur','2200','sud_ouest',33.9197,8.1335),
 (24,'Kébili','4200','sud_ouest',33.7044,8.9690);
INSERT IGNORE INTO centres (id, name, address, postal_code, phone, email, capacity, opening_time, closing_time, latitude, longitude, status, adresse_id) VALUES
 (1,'Hôpital Charles Nicolle (CRTS Tunis)','Bd 9 Avril, Tunis','1008','71 000 000','crts.tunis@example.com',40,'08:00','16:00',36.801,10.162,'validated',1),
 (2,'Centre Régional de Transfusion Sfax','Route de Tunis, Sfax','3000','74 000 000','crts.sfax@example.com',50,'08:00','15:00',34.745,10.755,'validated',2),
 (3,'CRTS Sousse','Hôpital Farhat Hached, Sousse','4000','73 000 000','crts.sousse@example.com',25,'08:30','14:30',35.829,10.633,'validated',3),
 (4,'Centre Ariana (en attente)','Ariana Ville','2080','71 111 111',NULL,15,'09:00','13:00',NULL,NULL,'pending',4);
INSERT IGNORE INTO needs (id, centre_id, blood_group, urgency, quantity) VALUES
 (1,1,'O-','urgent',40),(2,1,'A+','medium',25),(3,2,'B+','low',10),(4,3,'A+','medium',20),(5,3,'AB-','urgent',12),(6,2,'O+','medium',30);




-- Jeu d'établissements hospitaliers et de transfusion (49 enregistrements).
INSERT IGNORE INTO centres (name,address,postal_code,phone,email,capacity,opening_time,closing_time,latitude,longitude,status,adresse_id) VALUES
('Hôpital La Rabta','La Rabta, Tunis','1007','71 262 083',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Hôpital d''Enfants de Tunis','Bab Saadoun, Tunis','1006','71 262 987',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Hôpital Aziza Othmana','Place du Gouvernement, La Kasbah, Tunis','1008','71 560 763',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Hôpital Mongi Slim','Sidi Daoud, La Marsa','2070','71 764 325',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Hôpital Charles Nicolle','Boulevard 9 Avril 1938, Tunis','1006','71 262 740',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Institut Hedi Raies d''Ophtalmologie de Tunis','Boulevard 9 Avril 1938, Tunis','1006','71 263 701',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Institut Salah Azaiez','Bab Saadoun, Tunis','1006','71 263 980',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Hôpital Razi','Rue des Orangers, La Manouba','2010','71 600 037',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',7),
('Hôpital Farhat Hached','Avenue Ibn El Jazzar, Sousse','4000','73 222 293',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',3),
('Hôpital Hédi Chaker','Route El Ain Km 0,5, Sfax','3000','74 242 181',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',2),
('Hôpital Habib Bourguiba de Sfax','Avenue El Ferdaouss, Sfax','3029','74 242 333',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',2),
('Institut National de Nutrition et de Technologie Alimentaire','Bab Saadoun, Tunis','1006','71 570 665',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Hôpital Habib Thameur','Montfleury, Tunis','1001','71 492 773',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('Hôpital de Pneumo-Phtisiologie','Route de Bizerte, Ariana','2080','71 713 645',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',4),
('Hôpital Sahloul','Sahloul, Sousse','4054',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',3),
('Hôpital Fattouma Bourguiba','Monastir','5000',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',14),
('Centre de Traumatologie et des Grands Brûlés de Ben Arous','Ben Arous','2013',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',6),
('Hôpital Abderrahmen Mami','Ariana','2080',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',4),
('Hôpital Mohamed Tahar Maamouri','Nabeul','8000',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',5),
('Hôpital régional Mahmoud El Matri','Adresse exacte à confirmer, Ariana','2080',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',4),
('Hôpital régional de Ben Arous','Adresse exacte à confirmer, Ben Arous','2013',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',6),
('Hôpital régional de La Manouba','Adresse exacte à confirmer, La Manouba','2010',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',7),
('Hôpital régional Mohamed Tlatli','Adresse exacte à confirmer, Nabeul','8000',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',5),
('Hôpital régional de Zaghouan','Adresse exacte à confirmer, Zaghouan','1100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',8),
('Hôpital régional de Bizerte','Adresse exacte à confirmer, Bizerte','7000',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',9),
('Hôpital régional de Béja','Adresse exacte à confirmer, Béja','9000',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',10),
('Hôpital régional de Jendouba','Adresse exacte à confirmer, Jendouba','8100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',11),
('Hôpital régional du Kef','Adresse exacte à confirmer, Le Kef','7100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',12),
('Hôpital régional de Siliana','Adresse exacte à confirmer, Siliana','6100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',13),
('Hôpital régional de Sousse','Adresse exacte à confirmer, Sousse','4000',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',3),
('Hôpital régional Haj Ali Soua','Ksar Hellal, Monastir','5070',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',14),
('Hôpital régional de Mahdia','Adresse exacte à confirmer, Mahdia','5100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',15),
('Hôpital régional de Kairouan Ibn El Jazzar','Adresse exacte à confirmer, Kairouan','3100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',16),
('Hôpital régional Badreddine Aloui','Adresse exacte à confirmer, Kasserine','1253',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',17),
('Hôpital régional de Sidi Bouzid','Adresse exacte à confirmer, Sidi Bouzid','9100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',18),
('Hôpital régional Mohamed Ben Sassi','Adresse exacte à confirmer, Gabès','6000',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',19),
('Hôpital régional Habib Bourguiba de Médenine','Adresse exacte à confirmer, Médenine','4100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',20),
('Hôpital régional Sadok Mokaddem de Djerba','Adresse exacte à confirmer, Houmt Souk, Djerba, Médenine','4180',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',20),
('Hôpital régional de Tataouine','Adresse exacte à confirmer, Tataouine','3200',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',21),
('Hôpital régional Houcine Bouzaiene','Adresse exacte à confirmer, Gafsa','2100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',22),
('Hôpital régional de Tozeur','Adresse exacte à confirmer, Tozeur','2200',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',23),
('Hôpital régional de Kébili','Adresse exacte à confirmer, Kébili','4200',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',24),
('Centre National de Transfusion Sanguine','Rue Djebel Lakhdar, Tunis','1006','71 573 884',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',1),
('CRTS Sfax','Angle Majida Boulila - Route El Ain, Sfax','3003','74 245 462',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',2),
('CRTS Sousse','CHU Farhat Hached, Sousse','4000','73 214 200',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',3),
('CRTS Jendouba','Hôpital régional de Jendouba','8100','78 604 558',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',11),
('CRTS Gabès','Hôpital régional de Gabès','6001','75 292 855',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',19),
('CRTS Gafsa','Hôpital régional de Gafsa','2100','76 225 055',NULL,20,'08:00:00','16:00:00',NULL,NULL,'validated',22),
('CRTS Médenine','Médenine','4100',NULL,NULL,20,'08:00:00','16:00:00',NULL,NULL,'pending',20);

-- === Coordonnées GPS de tous les centres (3 centres les plus proches) ===
-- 1) Coordonnées par établissement (grand Tunis, Sfax, Sousse, Jendouba, Gabès, Gafsa)
UPDATE centres SET latitude=36.8062, longitude=10.1450 WHERE name='Hôpital La Rabta';
UPDATE centres SET latitude=36.8085, longitude=10.1602 WHERE name='Hôpital d''Enfants de Tunis';
UPDATE centres SET latitude=36.7995, longitude=10.1717 WHERE name='Hôpital Aziza Othmana';
UPDATE centres SET latitude=36.8858, longitude=10.3317 WHERE name='Hôpital Mongi Slim';
UPDATE centres SET latitude=36.8030, longitude=10.1625 WHERE name='Hôpital Charles Nicolle';
UPDATE centres SET latitude=36.8023, longitude=10.1610 WHERE name='Institut Hedi Raies d''Ophtalmologie de Tunis';
UPDATE centres SET latitude=36.8141, longitude=10.1655 WHERE name='Institut Salah Azaiez';
UPDATE centres SET latitude=36.8112, longitude=10.0985 WHERE name='Hôpital Razi';
UPDATE centres SET latitude=35.8180, longitude=10.5940 WHERE name='Hôpital Farhat Hached';
UPDATE centres SET latitude=34.7390, longitude=10.7430 WHERE name='Hôpital Hédi Chaker';
UPDATE centres SET latitude=34.7350, longitude=10.7300 WHERE name='Hôpital Habib Bourguiba de Sfax';
UPDATE centres SET latitude=36.8100, longitude=10.1600 WHERE name='Institut National de Nutrition et de Technologie Alimentaire';
UPDATE centres SET latitude=36.7930, longitude=10.1580 WHERE name='Hôpital Habib Thameur';
UPDATE centres SET latitude=36.8585, longitude=10.1770 WHERE name='Hôpital de Pneumo-Phtisiologie';
UPDATE centres SET latitude=36.8060, longitude=10.1570 WHERE name='Centre National de Transfusion Sanguine';
UPDATE centres SET latitude=34.7400, longitude=10.7450 WHERE name='CRTS Sfax';
UPDATE centres SET latitude=35.8200, longitude=10.5990 WHERE name='CRTS Sousse' AND latitude IS NULL;
UPDATE centres SET latitude=36.5020, longitude=8.7790  WHERE name='CRTS Jendouba';
UPDATE centres SET latitude=33.8870, longitude=10.1010 WHERE name='CRTS Gabès';
UPDATE centres SET latitude=34.4260, longitude=8.7860  WHERE name='CRTS Gafsa';

-- 2) Tout centre encore sans coordonnées reçoit celles du chef-lieu de son adresse
--    (jointure centres N-1 adresses). Ainsi, AUCUN centre n'est ignoré dans le calcul des distances.
UPDATE centres c
INNER JOIN adresses a ON a.id = c.adresse_id
SET c.latitude = a.latitude, c.longitude = a.longitude
WHERE c.latitude IS NULL AND a.latitude IS NOT NULL;


-- === Besoins en sang de démonstration (filtre « Mon groupe sanguin ») ===
-- Chaque centre validé reçoit des besoins pour environ la moitié des 8 groupes ; les besoins déjà saisis
-- ci-dessus sont conservés (INSERT IGNORE + clé unique centre/groupe).
INSERT IGNORE INTO needs (centre_id, blood_group, urgency, quantity)
SELECT c.id, b.g,
       CASE (c.id + b.n) % 3 WHEN 0 THEN 'low' WHEN 1 THEN 'medium' ELSE 'urgent' END,
       10 + ((c.id * 7 + b.n * 5) % 30)
FROM centres c
INNER JOIN (
    SELECT 1 AS n, 'O+' AS g UNION ALL SELECT 2, 'O-' UNION ALL SELECT 3, 'A+' UNION ALL SELECT 4, 'A-'
    UNION ALL SELECT 5, 'B+' UNION ALL SELECT 6, 'B-' UNION ALL SELECT 7, 'AB+' UNION ALL SELECT 8, 'AB-'
) b ON (c.id + b.n) % 2 = 0
WHERE c.status = 'validated';
