-- BloodLink / Module 3, évolution V2.
-- IMPORTANT : exécuter UNE SEULE FOIS après sauvegarde et vérification des doublons.
-- Si des doublons existent, corriger manuellement les sponsors avant ce script :
-- SELECT CONVERT(LOWER(TRIM(email)) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS adresse, COUNT(*) AS n, GROUP_CONCAT(id) AS ids
-- FROM sponsors WHERE email IS NOT NULL AND TRIM(email) <> ''
-- GROUP BY adresse HAVING COUNT(*) > 1;
-- Ne supprime aucune table ni aucun sponsor.
SET NAMES utf8mb4;

-- Les anciennes adresses manquantes deviennent NULL (autorisé pour les anciens comptes).
-- Les nouvelles créations et modifications exigent une adresse valide dans le PHP.
UPDATE sponsors SET email = NULLIF(LOWER(TRIM(email)), '');

ALTER TABLE sponsors
    MODIFY email VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
    ADD CONSTRAINT uq_sponsors_email UNIQUE (email),
    ADD COLUMN sector VARCHAR(120) NOT NULL DEFAULT '',
    ADD COLUMN description TEXT NULL,
    ADD COLUMN address VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN website VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN logo_data MEDIUMBLOB NULL,
    ADD COLUMN logo_mime VARCHAR(32) NULL;
