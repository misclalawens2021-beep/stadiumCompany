-- =====================================================
-- Base de données : billetterie
-- Tables : utilisateur, client, evenement, vente
-- SGBD : MySQL / MariaDB
-- =====================================================

DROP DATABASE IF EXISTS stadiumcompany;
CREATE DATABASE stadiumcompany
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;
USE stadiumcompany;

-- -----------------------------------------------------
-- Table UTILISATEUR
-- -----------------------------------------------------
CREATE TABLE utilisateur (
    id_utilisateur INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    mot_de_passe   VARCHAR(255) NOT NULL,  -- stocker un hash (password_hash)
    role           ENUM('admin', 'vendeur') NOT NULL DEFAULT 'vendeur',
    PRIMARY KEY (id_utilisateur),
    UNIQUE KEY uq_utilisateur_email (email)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table CLIENT
-- -----------------------------------------------------
CREATE TABLE client (
    id_client INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom       VARCHAR(100) NOT NULL,
    prenom    VARCHAR(100) NOT NULL,
    email     VARCHAR(150) NOT NULL,
    telephone VARCHAR(20)  DEFAULT NULL,
    PRIMARY KEY (id_client),
    UNIQUE KEY uq_client_email (email)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table EVENEMENT
-- -----------------------------------------------------
CREATE TABLE evenement (
    id_evenement   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(150) NOT NULL,
    type           VARCHAR(50)  NOT NULL,          -- concert, match, spectacle...
    date_evenement DATETIME     NOT NULL,
    lieu           VARCHAR(150) NOT NULL,
    capacite       INT UNSIGNED NOT NULL,
    prix_place     DECIMAL(8,2) NOT NULL,
    status         ENUM('a_venir', 'complet', 'termine', 'annule') NOT NULL DEFAULT 'a_venir',
    PRIMARY KEY (id_evenement),
    CONSTRAINT chk_evenement_capacite CHECK (capacite > 0),
    CONSTRAINT chk_evenement_prix CHECK (prix_place >= 0)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table VENTE
-- Une vente concerne 1 événement, 1 client, 1 utilisateur (vendeur)
-- Un événement / client / utilisateur peut avoir 0 à n ventes
-- -----------------------------------------------------
CREATE TABLE vente (
    id_vente       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id   INT UNSIGNED NOT NULL,
    client_id      INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    quantite       INT UNSIGNED NOT NULL,
    prix_unitaire  DECIMAL(8,2) NOT NULL,
    montant_total  DECIMAL(10,2) NOT NULL,
    mode_paiement  ENUM('carte', 'especes', 'cheque', 'virement') NOT NULL,
    date_vente     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_vente),
    CONSTRAINT fk_vente_evenement
        FOREIGN KEY (evenement_id) REFERENCES evenement (id_evenement)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_vente_client
        FOREIGN KEY (client_id) REFERENCES client (id_client)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_vente_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id_utilisateur)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_vente_quantite CHECK (quantite > 0),
    CONSTRAINT chk_vente_montant CHECK (montant_total = quantite * prix_unitaire)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tables BOUTIQUE (merchandising)
-- -----------------------------------------------------
CREATE TABLE boutique_produit (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom         VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    prix        DECIMAL(8,2) NOT NULL DEFAULT 0,
    stock       INT UNSIGNED NOT NULL DEFAULT 0,
    actif       TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE boutique_vente (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    produit_id     INT UNSIGNED NOT NULL,
    client_id      INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    quantite       INT UNSIGNED NOT NULL,
    prix_unitaire  DECIMAL(8,2) NOT NULL,
    montant_total  DECIMAL(10,2) NOT NULL,
    mode_paiement  VARCHAR(20) NOT NULL,
    date_vente     DATETIME NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_boutique_vente_produit
        FOREIGN KEY (produit_id) REFERENCES boutique_produit (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_boutique_vente_client
        FOREIGN KEY (client_id) REFERENCES client (id_client)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_boutique_vente_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id_utilisateur)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;