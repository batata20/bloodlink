-- Ajoute l'option « Je ne sais pas » (valeur 'unknown') au groupe sanguin des comptes.
-- À exécuter UNE fois sur une base « bloodlink » déjà importée. Les données existantes sont conservées.
-- La table needs (besoins des centres) n'est pas modifiée : un besoin exige un groupe réel.
USE bloodlink;

ALTER TABLE users
    MODIFY blood_group ENUM('O+','O-','A+','A-','B+','B-','AB+','AB-','unknown') NULL;
