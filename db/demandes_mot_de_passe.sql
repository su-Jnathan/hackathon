-- Active: 1795768748919@@127.0.0.1@3306@hackathon_uiya_l1
-- ============================================================
--  Demandes de réinitialisation de mot de passe.
--  À importer sur une base déjà installée :
--      mysql -u root < db/demandes_mot_de_passe.sql
--  (db/schema.sql contient la même table pour les bases neuves.)
--  Rejouable et non destructif. Toutes les dates sont en UTC.
-- ============================================================
SET NAMES utf8mb4;
USE `hackathon_uiya_l1`;

CREATE TABLE IF NOT EXISTS `demandes_mot_de_passe` (
  `id_demande` int(11) NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(11) NOT NULL COMMENT 'Compte concerné',
  `statut` enum('en_attente','approuvee','refusee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `attente_unique` tinyint(1) GENERATED ALWAYS AS (IF(`statut` = 'en_attente', 1, NULL)) STORED COMMENT 'Une seule demande en attente par compte',
  `hash_lien` char(64) CHARACTER SET ascii DEFAULT NULL COMMENT 'SHA-256 du lien, jamais le lien lui-même',
  `expire_le` datetime DEFAULT NULL COMMENT 'Fin de validité du lien',
  `utilise_le` datetime DEFAULT NULL COMMENT 'Date d''utilisation du lien',
  `id_admin` int(11) DEFAULT NULL COMMENT 'Administrateur qui a traité la demande',
  `traitee_le` datetime DEFAULT NULL,
  `cree_le` datetime NOT NULL,
  PRIMARY KEY (`id_demande`),
  UNIQUE KEY `uq_attente` (`id_etudiant`, `attente_unique`),
  UNIQUE KEY `uq_hash_lien` (`hash_lien`),
  KEY `idx_statut_date` (`statut`, `cree_le`),
  KEY `idx_admin` (`id_admin`),
  CONSTRAINT `demandes_mdp_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE,
  CONSTRAINT `demandes_mdp_admin` FOREIGN KEY (`id_admin`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
