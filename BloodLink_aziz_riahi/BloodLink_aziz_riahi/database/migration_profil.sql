-- Ajoute le téléphone, le groupe sanguin et la photo à une base « bloodlink » existante.
-- Les comptes déjà créés restent valables (champs vides, à compléter dans le profil).
-- « IF NOT EXISTS » : MariaDB (XAMPP) ; le fichier peut être exécuté plusieurs fois.
USE bloodlink;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS blood_group ENUM('O+','O-','A+','A-','B+','B-','AB+','AB-','unknown') NULL,
    ADD COLUMN IF NOT EXISTS photo VARCHAR(80) NULL;
