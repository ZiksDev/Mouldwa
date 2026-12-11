DROP DATABASE IF EXISTS mouldwavpro;

CREATE DATABASE mouldwavpro
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE mouldwavpro;

CREATE TABLE pharmacie (
    id_pharmacie INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    ville VARCHAR(60) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    horaires VARCHAR(100),
    garde TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('active','inactive') NOT NULL DEFAULT 'active',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('pharmacien','admin') NOT NULL DEFAULT 'pharmacien',
    id_pharmacie INT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_utilisateur_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE medicament (
    id_medicament INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL,
    substance_active VARCHAR(120),
    categorie VARCHAR(60) NOT NULL,
    dosage VARCHAR(30),
    forme VARCHAR(40),
    laboratoire VARCHAR(80),
    prix DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    ordonnance TINYINT(1) NOT NULL DEFAULT 0,
    description TEXT,
    image VARCHAR(255),
    UNIQUE KEY uq_medicament (nom, dosage, forme)
) ENGINE=InnoDB;

CREATE TABLE stock (
    id_stock INT AUTO_INCREMENT PRIMARY KEY,
    id_pharmacie INT NOT NULL,
    id_medicament INT NOT NULL,
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    date_expiration DATE NULL,
    date_maj DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_stock (id_pharmacie, id_medicament),
    CONSTRAINT ck_stock_quantite CHECK (quantite >= 0),
    CONSTRAINT ck_stock_seuil CHECK (seuil_alerte >= 0),
    CONSTRAINT fk_stock_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_stock_medicament
        FOREIGN KEY (id_medicament) REFERENCES medicament(id_medicament)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE demande (
    id_demande INT AUTO_INCREMENT PRIMARY KEY,
    nom_pharmacie VARCHAR(100) NOT NULL,
    ville VARCHAR(60) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    nom_responsable VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    statut ENUM('en_attente','acceptee','refusee') NOT NULL DEFAULT 'en_attente',
    date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_traitement DATETIME NULL,
    id_pharmacie_creee INT NULL,
    CONSTRAINT fk_demande_pharmacie
        FOREIGN KEY (id_pharmacie_creee) REFERENCES pharmacie(id_pharmacie)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_medicament_nom ON medicament(nom);
CREATE INDEX idx_pharmacie_ville ON pharmacie(ville);
CREATE INDEX idx_demande_statut ON demande(statut);
