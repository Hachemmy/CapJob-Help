-- ============================================================
-- CapJob&Help — Base de données MySQL (départ à zéro)
-- ============================================================
-- Création de la base
CREATE DATABASE IF NOT EXISTS capjob_help
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE capjob_help;

-- ============================================================
-- Table entreprises
-- ============================================================
CREATE TABLE IF NOT EXISTS entreprises (
    id_entreprise  INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(100) NOT NULL,
    contact        VARCHAR(30)  NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    adresse        VARCHAR(200) NOT NULL,
    role           ENUM('entreprise','admin') NOT NULL DEFAULT 'entreprise',
    mot_de_passe   VARCHAR(255) NOT NULL,
    date_creation  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Table offres
-- handicap : moteur | visuel | auditif | cognitif
-- ============================================================
CREATE TABLE IF NOT EXISTS offres (
    id_offre       INT AUTO_INCREMENT PRIMARY KEY,
    entreprise_id  INT NOT NULL,
    poste          VARCHAR(150) NOT NULL,
    handicap       ENUM('moteur','visuel','auditif','cognitif') NOT NULL,
    description    TEXT,
    date_creation  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_offre_entreprise
        FOREIGN KEY (entreprise_id)
        REFERENCES entreprises(id_entreprise)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Table messages (messages envoyés via la page contact + depuis
-- la page client pour contacter l'entreprise d'une offre)
-- entreprise_id : entreprise destinataire (NULL = message général)
-- offre_id       : offre concernée (NULL = aucun)
-- ============================================================
CREATE TABLE IF NOT EXISTS messages (
    id_message     INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    sujet          VARCHAR(200) NOT NULL,
    message        TEXT NOT NULL,
    entreprise_id  INT NULL,
    offre_id       INT NULL,
    date_creation  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_message_entreprise
        FOREIGN KEY (entreprise_id) REFERENCES entreprises(id_entreprise) ON DELETE CASCADE,
    CONSTRAINT fk_message_offre
        FOREIGN KEY (offre_id) REFERENCES offres(id_offre) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- Table tentatives_login (anti brute-force)
-- ============================================================
CREATE TABLE IF NOT EXISTS tentatives_login (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    email          VARCHAR(150) NOT NULL,
    ip             VARCHAR(45) NOT NULL,
    compteur       INT NOT NULL DEFAULT 1,
    dernier_echec  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email_ip (email, ip)
) ENGINE=InnoDB;

-- ============================================================
-- Compte admin (support) : email hachejoven@gmail.com / mdp : 123
-- Seul ce compte reçoit les messages généraux de la page contact.
-- ============================================================
INSERT INTO entreprises (nom, contact, email, adresse, role, mot_de_passe) VALUES
('Hachemmy', '+261386465898', 'hachejoven@gmail.com', 'Antananarivo', 'admin', '$2y$10$/K5OVr3NV9yCNmdTj897ruhy6RAe6f0GAXMmRYaCt/UgOyXligXgO')
ON DUPLICATE KEY UPDATE role = 'admin';
