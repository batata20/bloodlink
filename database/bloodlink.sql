SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS bloodlink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bloodlink;

CREATE TABLE IF NOT EXISTS gouvernorats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS centres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    address VARCHAR(255) NULL,
    phone VARCHAR(30) NULL,
    status ENUM('pending', 'validated') NOT NULL DEFAULT 'pending',
    gouvernorat_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_centres_gouvernorat FOREIGN KEY (gouvernorat_id) REFERENCES gouvernorats(id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'centre', 'admin') NOT NULL DEFAULT 'user',
    centre_id INT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1, -- 0 : compte banni
    phone VARCHAR(20) NULL,
    blood_group ENUM('O+','O-','A+','A-','B+','B-','AB+','AB-','unknown') NULL, -- 'unknown' : « Je ne sais pas »
    photo VARCHAR(80) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_centre FOREIGN KEY (centre_id) REFERENCES centres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Réinitialisation du mot de passe : seul le hachage SHA-256 du jeton est stocké.
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Protection contre la force brute : tentatives de connexion échouées.
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL,
    INDEX idx_attempts (email, ip, attempted_at)
) ENGINE=InnoDB;

-- Module « Demandes de sang » : un utilisateur publie une demande (sujet, groupe, quantité, situation).
CREATE TABLE IF NOT EXISTS blood_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    blood_group ENUM('O+','O-','A+','A-','B+','B-','AB+','AB-') NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    status ENUM('pending','in_progress','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
    situation TEXT NOT NULL, -- informations sur la situation (patient, hôpital, délai...)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_breq_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Module « Dons » : un donneur propose du sang OU de l'argent.
-- kind = 'blood' : blood_group + quantity (poches) ; kind = 'money' : amount (en dinars, DT).
-- visibility = 'public' (nom et téléphone affichés) ou 'private' (don affiché, donneur anonyme).
CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    kind ENUM('blood','money') NOT NULL DEFAULT 'blood',
    blood_group ENUM('O+','O-','A+','A-','B+','B-','AB+','AB-') NULL,
    quantity INT NULL,
    amount DECIMAL(10,2) NULL,
    description TEXT NOT NULL,
    visibility ENUM('public','private') NOT NULL DEFAULT 'public',
    request_id INT NULL, -- relation 1-N : une demande (blood_requests) reçoit plusieurs dons ; NULL = don spontané
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_don_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_don_request FOREIGN KEY (request_id) REFERENCES blood_requests(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO gouvernorats (id, name) VALUES (1,'Tunis'),(2,'Sfax'),(3,'Sousse'),(4,'Ariana'),(5,'Nabeul');
INSERT IGNORE INTO centres (id, name, address, phone, status, gouvernorat_id) VALUES
 (1,'Hôpital Charles Nicolle (CRTS Tunis)','Bd 9 Avril, Tunis','71 000 000','validated',1),
 (2,'Centre Régional de Transfusion Sfax','Route de Tunis, Sfax','74 000 000','validated',2),
 (3,'CRTS Sousse','Hôpital Farhat Hached, Sousse','73 000 000','validated',3),
 (4,'Centre Ariana (en attente)','Ariana Ville','71 111 111','pending',4);

INSERT IGNORE INTO users (id, username, email, password, role, centre_id) VALUES
 (1,'admin','admin@bloodlink.tn','$2y$10$FnsM18aXtXcdQ9CaJHFu5eDOIU5Kx7HwjEHBO7MoXTclXW0F44.3y','admin',NULL),
 (2,'centre_tunis','centre@bloodlink.tn','$2y$10$0cUP.v.VgMJqYvU0I9UuSOAwqe9LJyfQWupvSw.2NPc6r7By6ZupK','centre',1),
 (3,'donneur','donneur@bloodlink.tn','$2y$10$r.F8KovIQBFE5SGtYiawhe1D.EY0Ssk/pRcZSnfIIFkw7uCSwza1q','user',NULL);

INSERT IGNORE INTO blood_requests (id, user_id, subject, blood_group, quantity, status, situation) VALUES
 (1,3,'Opération urgente à l''hôpital Charles Nicolle','O-',4,'pending','Patient de 45 ans, intervention chirurgicale prévue dans 48 h. Contact à l''accueil du service de chirurgie.'),
 (2,3,'Soutien pour un enfant suivi en hématologie','A+',2,'in_progress','Transfusions régulières, deux poches déjà trouvées.');
INSERT IGNORE INTO donations (id, user_id, kind, blood_group, quantity, amount, description, visibility) VALUES
 (1,3,'blood','O+',1,NULL,'Disponible le week-end à Tunis, je peux me déplacer.','public'),
 (2,2,'blood','B+',1,NULL,'Don disponible à Sousse en semaine.','private'),
 (3,3,'money',NULL,NULL,50.00,'Participation aux frais de transfusion des patients.','private');
