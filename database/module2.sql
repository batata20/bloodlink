-- Module 2 seul : Centres et gouvernorats (+ besoins en sang).
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS bloodlink_module2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bloodlink_module2;

CREATE TABLE IF NOT EXISTS gouvernorats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    code CHAR(3) NULL UNIQUE,                 -- obligatoire côté PHP
    region VARCHAR(20) NULL,                  -- obligatoire côté PHP
    latitude DECIMAL(9,6) NULL,               -- chef-lieu
    longitude DECIMAL(9,6) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS centres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    address VARCHAR(255) NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(150) NULL UNIQUE,
    capacity SMALLINT UNSIGNED NOT NULL DEFAULT 20,   -- donneurs par jour
    opening_time TIME NOT NULL DEFAULT '08:00:00',
    closing_time TIME NOT NULL DEFAULT '16:00:00',
    latitude DECIMAL(9,6) NULL,
    longitude DECIMAL(9,6) NULL,
    status ENUM('pending', 'validated', 'suspended') NOT NULL DEFAULT 'pending',
    gouvernorat_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- RESTRICT (et non CASCADE) : supprimer un gouvernorat ne doit jamais effacer ses centres
    CONSTRAINT fk_centres_gouvernorat FOREIGN KEY (gouvernorat_id) REFERENCES gouvernorats(id)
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

INSERT IGNORE INTO gouvernorats (id, name, code, region, latitude, longitude) VALUES
 (1,'Tunis','TUN','grand_tunis',36.8065,10.1815),
 (2,'Sfax','SFA','centre_est',34.7406,10.7603),
 (3,'Sousse','SOU','centre_est',35.8256,10.6370),
 (4,'Ariana','ARI','grand_tunis',36.8625,10.1956),
 (5,'Nabeul','NAB','nord_est',36.4561,10.7376),
 (6,'Ben Arous','BEN','grand_tunis',36.7531,10.2189),
 (7,'Manouba','MAN','grand_tunis',36.8101,10.0956),
 (8,'Zaghouan','ZAG','nord_est',36.4029,10.1429),
 (9,'Bizerte','BIZ','nord_est',37.2744,9.8739),
 (10,'Béja','BEJ','nord_ouest',36.7256,9.1817),
 (11,'Jendouba','JEN','nord_ouest',36.5011,8.7802),
 (12,'Le Kef','KEF','nord_ouest',36.1742,8.7049),
 (13,'Siliana','SIL','nord_ouest',36.0849,9.3708),
 (14,'Monastir','MON','centre_est',35.7780,10.8262),
 (15,'Mahdia','MAH','centre_est',35.5047,11.0622),
 (16,'Kairouan','KAI','centre_ouest',35.6781,10.0963),
 (17,'Kasserine','KAS','centre_ouest',35.1676,8.8365),
 (18,'Sidi Bouzid','SID','centre_ouest',35.0382,9.4849),
 (19,'Gabès','GAB','sud_est',33.8815,10.0982),
 (20,'Médenine','MED','sud_est',33.3549,10.5055),
 (21,'Tataouine','TAT','sud_est',32.9297,10.4518),
 (22,'Gafsa','GAF','sud_ouest',34.4250,8.7842),
 (23,'Tozeur','TOZ','sud_ouest',33.9197,8.1335),
 (24,'Kébili','KEB','sud_ouest',33.7044,8.9690);
INSERT IGNORE INTO centres (id, name, address, phone, email, capacity, opening_time, closing_time, latitude, longitude, status, gouvernorat_id) VALUES
 (1,'Hôpital Charles Nicolle (CRTS Tunis)','Bd 9 Avril, Tunis','71 000 000','crts.tunis@example.com',40,'08:00','16:00',36.801,10.162,'validated',1),
 (2,'Centre Régional de Transfusion Sfax','Route de Tunis, Sfax','74 000 000','crts.sfax@example.com',50,'08:00','15:00',34.745,10.755,'validated',2),
 (3,'CRTS Sousse','Hôpital Farhat Hached, Sousse','73 000 000','crts.sousse@example.com',25,'08:30','14:30',35.829,10.633,'validated',3),
 (4,'Centre Ariana (en attente)','Ariana Ville','71 111 111',NULL,15,'09:00','13:00',NULL,NULL,'pending',4);
INSERT IGNORE INTO needs (id, centre_id, blood_group, urgency, quantity) VALUES
 (1,1,'O-','urgent',40),(2,1,'A+','medium',25),(3,2,'B+','low',10),(4,3,'A+','medium',20),(5,3,'AB-','urgent',12),(6,2,'O+','medium',30);
