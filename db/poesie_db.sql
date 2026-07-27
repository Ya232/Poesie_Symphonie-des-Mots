-- 1. Création de la base de données
CREATE DATABASE IF NOT EXISTS `poesie_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `poesie_db`;

-- 2. Table des poèmes
CREATE TABLE IF NOT EXISTS `poemes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `titre` VARCHAR(255) NOT NULL,
    `contenu` TEXT NOT NULL,
    `auteur` VARCHAR(100) DEFAULT 'Anonyme',
    `categorie` VARCHAR(50) DEFAULT 'Tous',
    `est_poeme_du_jour` TINYINT(1) DEFAULT 0,
    `likes` INT DEFAULT 0,
    `date_creation` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table du suivi des visites / statistiques
CREATE TABLE IF NOT EXISTS `vues` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip_visiteur` VARCHAR(45) NOT NULL,
    `date_visite` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table des administrateurs
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) UNIQUE NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `date_creation` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Compte Administrateur Initial (admin / admin123)
INSERT INTO `admins` (`username`, `password_hash`) VALUES
('YassonItachi', '$2y$10$e8RkSg2Yg2b2A3K2K9h5s.wO2u5R9K1A3c8N7X2G8H9I0J1K2L3M4');