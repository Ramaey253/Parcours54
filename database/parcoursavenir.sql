-- ================================================================
-- ParcoursAvenir — Base de données complète
-- Importer dans phpMyAdmin : onglet Importer → ce fichier
-- ================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS parcoursavenir;
CREATE DATABASE parcoursavenir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parcoursavenir;

-- ----------------------------------------------------------------
-- 1. ETABLISSEMENTS
-- ----------------------------------------------------------------
CREATE TABLE etablissements (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(150) NOT NULL,
    code          VARCHAR(20)  NOT NULL UNIQUE,
    ville         VARCHAR(100) NOT NULL,
    region        VARCHAR(100) NOT NULL,
    email         VARCHAR(150),
    telephone     VARCHAR(30),
    cree_le       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 2. UTILISATEURS (tous rôles confondus)
-- ----------------------------------------------------------------
CREATE TABLE utilisateurs (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement  INT NOT NULL,
    role              ENUM('admin','eleve','parent','conseiller') NOT NULL,
    nom               VARCHAR(100) NOT NULL,
    prenom            VARCHAR(100) NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe      VARCHAR(255) NOT NULL,
    actif             TINYINT(1) NOT NULL DEFAULT 1,
    cree_le           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    token_recup       VARCHAR(64) DEFAULT NULL,      -- ajouté lors de la fusion : mot de passe oublié
    token_expiration  DATETIME DEFAULT NULL,          -- ajouté lors de la fusion : mot de passe oublié
    CONSTRAINT fk_util_etab FOREIGN KEY (id_etablissement)
        REFERENCES etablissements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 3. CLASSES
-- ----------------------------------------------------------------
CREATE TABLE classes (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement  INT NOT NULL,
    nom               VARCHAR(50) NOT NULL,
    niveau            ENUM('3e','2nde','1ere','terminale','bachelier') NOT NULL,
    annee_scolaire    VARCHAR(9)  NOT NULL DEFAULT '2025-2026',
    CONSTRAINT fk_class_etab FOREIGN KEY (id_etablissement)
        REFERENCES etablissements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 4. ELEVES (extension du profil utilisateur)
-- ----------------------------------------------------------------
CREATE TABLE eleves (
    id_utilisateur  INT PRIMARY KEY,
    id_classe       INT,
    sexe            ENUM('M','F','Autre'),
    ville           VARCHAR(100),
    milieu          ENUM('urbain','rural') DEFAULT 'urbain',
    CONSTRAINT fk_eleve_util  FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_eleve_class FOREIGN KEY (id_classe)
        REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 5. PARENTS ↔ ELEVES
-- ----------------------------------------------------------------
CREATE TABLE parents_eleves (
    id_parent  INT NOT NULL,
    id_eleve   INT NOT NULL,
    lien       ENUM('pere','mere','tuteur') DEFAULT 'tuteur',
    PRIMARY KEY (id_parent, id_eleve),
    CONSTRAINT fk_pe_parent FOREIGN KEY (id_parent)
        REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_pe_eleve  FOREIGN KEY (id_eleve)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 6. CONSEILLERS (périmètre d'accès)
-- ----------------------------------------------------------------
CREATE TABLE conseillers (
    id_utilisateur        INT PRIMARY KEY,
    acces_complet         TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_cons_util FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE conseillers_classes (
    id_conseiller  INT NOT NULL,
    id_classe      INT NOT NULL,
    PRIMARY KEY (id_conseiller, id_classe),
    CONSTRAINT fk_cc_cons  FOREIGN KEY (id_conseiller)
        REFERENCES conseillers(id_utilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_cc_class FOREIGN KEY (id_classe)
        REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 7. QUIZ & RECOMMANDATIONS
-- ----------------------------------------------------------------
CREATE TABLE quiz (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    id_eleve            INT NOT NULL,
    niveau_scolaire     VARCHAR(20),
    matieres_preferees  TEXT,
    competence_logique  VARCHAR(10),
    ambitions           TEXT,
    budget_familial     VARCHAR(20) DEFAULT 'non_renseigne',
    opportunite_etranger TINYINT(1) DEFAULT 0,
    consentement        TINYINT(1) DEFAULT 0,
    moyenne_matiere_cle DECIMAL(4,2) DEFAULT NULL,  -- moyenne dans la matière la plus liée au rêve (sur 20), sert à personnaliser l'accompagnement, jamais à exclure une filière
    moyenne_francais      DECIMAL(4,2) DEFAULT NULL,
    moyenne_mathematiques DECIMAL(4,2) DEFAULT NULL,
    moyenne_sciences      DECIMAL(4,2) DEFAULT NULL,
    ville                VARCHAR(100) DEFAULT NULL,
    langue_choisie       VARCHAR(30) DEFAULT 'Anglais',
    soumis_le           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_quiz_eleve FOREIGN KEY (id_eleve)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 6bis. AVIS DES PARENTS (orientation qu'ils avaient en tête)
-- ----------------------------------------------------------------
-- Permet à un parent d'exprimer sa propre idée d'orientation pour son
-- enfant, afin de la comparer concrètement à la recommandation générée
-- par le quiz, plutôt que de rester sur un message générique.
CREATE TABLE avis_parents (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    id_parent    INT NOT NULL,
    id_eleve     INT NOT NULL,
    avis_texte   VARCHAR(255) NOT NULL,
    cree_le      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    maj_le       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_avis (id_parent, id_eleve),
    CONSTRAINT fk_avis_parent FOREIGN KEY (id_parent)
        REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_avis_eleve FOREIGN KEY (id_eleve)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recommandations (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz     INT NOT NULL,
    filiere     VARCHAR(150) NOT NULL,
    score       INT NOT NULL DEFAULT 0,
    confiance   ENUM('faible','moyen','eleve') DEFAULT 'moyen',
    rep_q1      TEXT,
    rep_q2      TEXT,
    rep_q3      TEXT,
    rep_q4      TEXT,
    rep_q5      TEXT,
    rep_q6      TEXT,
    rep_q7      TEXT,
    fdr_court   TEXT,
    fdr_moyen   TEXT,
    fdr_long    TEXT,
    voies_3e_json         TEXT NULL,
    message_etablissement TEXT NULL,
    alternatives_json     TEXT NULL,
    message_parent_json   TEXT NULL,
    cree_le     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reco_quiz FOREIGN KEY (id_quiz)
        REFERENCES quiz(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- 8. DONNÉES DE DÉMONSTRATION
-- ----------------------------------------------------------------
INSERT INTO etablissements (nom, code, ville, region, email)
VALUES ('Lycée Bilingue de Yaoundé', 'LBY2026', 'Yaoundé', 'Centre', 'contact@lby.cm');

-- Mot de passe = "demo1234" haché avec PHP password_hash()
INSERT INTO utilisateurs (id_etablissement, role, nom, prenom, email, mot_de_passe) VALUES
(1,'admin',     'Mballa',   'Jean',     'admin@lby.cm',         '$2y$10$6u1XR6oDXNk2aDqCKshENOc0lxCmiVrT2C1uKtcywvSd4S/Tnm/y.'),
(1,'eleve',     'Ngono',    'Sandrine', 'sandrine@example.com', '$2y$10$6u1XR6oDXNk2aDqCKshENOc0lxCmiVrT2C1uKtcywvSd4S/Tnm/y.'),
(1,'parent',    'Ngono',    'Paul',     'parent@example.com',   '$2y$10$6u1XR6oDXNk2aDqCKshENOc0lxCmiVrT2C1uKtcywvSd4S/Tnm/y.'),
(1,'conseiller','Atangana', 'Marie',    'conseiller@lby.cm',    '$2y$10$6u1XR6oDXNk2aDqCKshENOc0lxCmiVrT2C1uKtcywvSd4S/Tnm/y.');

INSERT INTO classes (id_etablissement, nom, niveau) VALUES
(1,'3e A','3e'),
(1,'3e B','3e'),
(1,'Terminale C','terminale');

INSERT INTO eleves (id_utilisateur, id_classe, sexe, ville, milieu)
VALUES (2, 1, 'F', 'Yaoundé', 'urbain');

INSERT INTO parents_eleves (id_parent, id_eleve, lien)
VALUES (3, 2, 'pere');

INSERT INTO conseillers (id_utilisateur, acces_complet)
VALUES (4, 0);

INSERT INTO conseillers_classes (id_conseiller, id_classe)
VALUES (4, 1), (4, 2);

-- ----------------------------------------------------------------
-- 9. NOTES PAR SÉQUENCE (chatbot de conseils d'étude)
-- ----------------------------------------------------------------
CREATE TABLE notes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    id_eleve    INT NOT NULL,
    matiere     VARCHAR(80) NOT NULL,
    sequence    VARCHAR(20) NOT NULL,   -- ex: "Séquence 1", "Séquence 2"...
    note        DECIMAL(4,2) NOT NULL,
    note_max    DECIMAL(4,2) NOT NULL DEFAULT 20,
    cree_le     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_eleve) REFERENCES eleves(id) ON DELETE CASCADE
);

-- ----------------------------------------------------------------
-- 10. HISTORIQUE DES CONVERSATIONS AVEC LE CHATBOT CONSEILLER
-- ----------------------------------------------------------------
CREATE TABLE chatbot_messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    id_eleve    INT NOT NULL,
    role        ENUM('eleve','coach') NOT NULL,
    contenu     TEXT NOT NULL,
    cree_le     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_eleve) REFERENCES eleves(id) ON DELETE CASCADE
);

SET FOREIGN_KEY_CHECKS = 1;

