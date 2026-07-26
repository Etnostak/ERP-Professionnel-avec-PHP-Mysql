-- ============================================================
-- ERP - Schéma de base de données
-- ============================================================
CREATE DATABASE IF NOT EXISTS erp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE erp_db;

-- ---------------------------
-- Utilisateurs
-- ---------------------------
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin','employe') NOT NULL DEFAULT 'employe',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------
-- Clients (CRM)
-- ---------------------------
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    entreprise VARCHAR(150) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    adresse VARCHAR(255) DEFAULT NULL,
    ville VARCHAR(100) DEFAULT NULL,
    notes TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_by INT DEFAULT NULL,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------
-- Stock / Inventaire
-- ---------------------------
CREATE TABLE categories_produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(50) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    categorie_id INT DEFAULT NULL,
    prix_achat DECIMAL(12,2) NOT NULL DEFAULT 0,
    prix_vente DECIMAL(12,2) NOT NULL DEFAULT 0,
    quantite_stock INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    unite VARCHAR(30) DEFAULT 'unité',
    description TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories_produits(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE mouvements_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produit_id INT NOT NULL,
    type ENUM('entree','sortie') NOT NULL,
    quantite INT NOT NULL,
    motif VARCHAR(255) DEFAULT NULL,
    date_mouvement DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id INT DEFAULT NULL,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------
-- Achats / Fournisseurs
-- ---------------------------
CREATE TABLE fournisseurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    contact VARCHAR(150) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    adresse VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE commandes_achat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(30) NOT NULL UNIQUE,
    fournisseur_id INT NOT NULL,
    date_commande DATE NOT NULL,
    statut ENUM('en_attente','recue','annulee') NOT NULL DEFAULT 'en_attente',
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    user_id INT DEFAULT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE commandes_achat_lignes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes_achat(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------
-- Ventes / Facturation
-- ---------------------------
CREATE TABLE factures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_facture VARCHAR(30) NOT NULL UNIQUE,
    client_id INT NOT NULL,
    date_facture DATE NOT NULL,
    date_echeance DATE DEFAULT NULL,
    statut ENUM('brouillon','envoyee','payee','en_retard','annulee') NOT NULL DEFAULT 'brouillon',
    total_ht DECIMAL(12,2) NOT NULL DEFAULT 0,
    tva DECIMAL(5,2) NOT NULL DEFAULT 18,
    total_ttc DECIMAL(12,2) NOT NULL DEFAULT 0,
    notes TEXT,
    user_id INT DEFAULT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE facture_lignes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    facture_id INT NOT NULL,
    produit_id INT DEFAULT NULL,
    description VARCHAR(255) NOT NULL,
    quantite DECIMAL(10,2) NOT NULL DEFAULT 1,
    prix_unitaire DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_ligne DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (facture_id) REFERENCES factures(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------
-- RH / Employés
-- ---------------------------
CREATE TABLE employes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    poste VARCHAR(100) DEFAULT NULL,
    departement VARCHAR(100) DEFAULT NULL,
    date_embauche DATE DEFAULT NULL,
    salaire DECIMAL(12,2) DEFAULT NULL,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------
-- Notifications
-- ---------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL, -- NULL = visible par tous les admins
    titre VARCHAR(150) NOT NULL,
    message VARCHAR(255) NOT NULL,
    type ENUM('info','warning','danger','success') NOT NULL DEFAULT 'info',
    lien VARCHAR(255) DEFAULT NULL,
    reference VARCHAR(100) DEFAULT NULL, -- évite les doublons
    lu TINYINT(1) NOT NULL DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Données de démonstration
-- ============================================================

-- Le compte administrateur est créé automatiquement au premier lancement
-- via le fichier install.php (voir README) : email + mot de passe définis par toi-même.

INSERT INTO categories_produits (nom) VALUES ('Bureautique'), ('Informatique'), ('Consommables');

INSERT INTO produits (reference, nom, categorie_id, prix_achat, prix_vente, quantite_stock, seuil_alerte, unite) VALUES
('PRD-001', 'Ramette papier A4', 1, 2500, 3500, 40, 10, 'unité'),
('PRD-002', 'Souris sans fil', 2, 5000, 8000, 3, 5, 'unité'),
('PRD-003', 'Cartouche encre HP', 3, 12000, 18000, 8, 5, 'unité');

INSERT INTO fournisseurs (nom, contact, email, telephone) VALUES
('Fournisseur Général SARL', 'M. Kouadio', 'contact@fg-sarl.ci', '0102030405');

INSERT INTO clients (nom, entreprise, email, telephone, ville, created_by) VALUES
('Jean Kouassi', 'Kouassi & Fils', 'jean.kouassi@example.com', '0708091011', 'Abidjan', 1);
