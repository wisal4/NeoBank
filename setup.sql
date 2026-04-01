-- =============================================
-- E-Banking - Script SQL d'installation
-- Exécuter dans phpMyAdmin
-- =============================================

CREATE DATABASE IF NOT EXISTS ebanking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ebanking;

-- Table utilisateurs
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(100) NOT NULL,
    prenom      VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table comptes bancaires
CREATE TABLE IF NOT EXISTS comptes (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    numero_compte  VARCHAR(30) NOT NULL UNIQUE,
    solde          DECIMAL(15,2) DEFAULT 0.00,
    type           ENUM('courant','epargne') DEFAULT 'courant',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table transactions
CREATE TABLE IF NOT EXISTS transactions (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    compte_source  INT,
    compte_dest    INT,
    montant        DECIMAL(15,2) NOT NULL,
    type           VARCHAR(50) DEFAULT 'virement',
    description    VARCHAR(255),
    date           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (compte_source) REFERENCES comptes(id),
    FOREIGN KEY (compte_dest)   REFERENCES comptes(id)
);

-- =============================================
-- Données de test (optionnel)
-- =============================================

-- Utilisateur test : email=test@test.com, mot de passe=123456
INSERT INTO users (nom, prenom, email, password) VALUES
('Benali', 'Youssef', 'test@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Compte bancaire de test
INSERT INTO comptes (user_id, numero_compte, solde, type) VALUES
(1, 'MA00123456789', 15000.00, 'courant');

-- Quelques transactions de test
INSERT INTO transactions (compte_source, compte_dest, montant, type, description) VALUES
(NULL, 1, 15000.00, 'depot', 'Dépôt initial'),
(1, NULL, 500.00, 'retrait', 'Retrait DAB'),
(1, NULL, 1200.00, 'virement', 'Loyer Janvier');
