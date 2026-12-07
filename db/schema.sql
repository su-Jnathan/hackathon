-- Active: 1795768748919@@127.0.0.1@3306@hackathon_uiya_l1
-- ============================================================
--  HACKATHON UIYA — Licence 1
--  Script d'installation UNIQUE de la base `hackathon_uiya_l1`.
--
--  Import :
--      mysql -u root < db/schema.sql
--  ou, dans phpMyAdmin : onglet « Importer » puis ce fichier.
--
--  Le script est IDEMPOTENT et NON DESTRUCTIF :
--  on peut le rejouer autant de fois que nécessaire, aucune donnée
--  existante n'est supprimée (pas un seul DROP TABLE).
--
--  Contenu :
--    1. Socle commun       : etudiants, jeux, scores_jeux, sécurité, demandes de mot de passe
--    2. Mise à niveau      : colonnes et index ajoutés aux bases déjà installées
--    3. Les 5 jeux         : une ligne par jeu dans `jeux`
--    4. Vrai ou Faux       : quiz_questions, quiz_parties, quiz_reponses + 15 questions
--    5. Code Challenge     : cc_* + 10 questions + fenêtre d'ouverture
--    6. Vues de classement : tableau_score, top_10_finalistes, tableau_score_finale
--    7. Démonstration      : 13 joueurs fictifs, seulement sans vrai compte
--    8. Compte MySQL       : facultatif, à décommenter
-- ============================================================

SET NAMES utf8mb4;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE DATABASE IF NOT EXISTS `hackathon_uiya_l1`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hackathon_uiya_l1`;


-- ============================================================
-- 1. SOCLE COMMUN AUX CINQ JEUX
-- ============================================================

-- Un étudiant = un compte. Le mot de passe est stocké haché (password_hash).
CREATE TABLE IF NOT EXISTS `etudiants` (
  `id_etudiant` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenoms` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pseudo` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nom affiché au classement (NULL = prénoms + nom)',
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Chemin de la photo de profil, relatif à la racine du site',
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'Empreinte password_hash(), jamais le mot de passe en clair',
  `filiere` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'igl' COMMENT 'Code de filière : igl, agro ou mine (voir includes/db.php)',
  `role` enum('joueur','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'joueur' COMMENT 'admin : accès à la page de supervision',
  `statut_competition` enum('En competition','Qualifie Finale','Elimine') COLLATE utf8mb4_unicode_ci DEFAULT 'En competition',
  `banni` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Compte suspendu par l''organisation',
  `banni_le` datetime DEFAULT NULL,
  `date_inscription` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `derniere_activite` datetime DEFAULT NULL COMMENT 'Dernière requête du joueur : sert à savoir qui est en ligne',
  PRIMARY KEY (`id_etudiant`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uq_pseudo` (`pseudo`),
  KEY `idx_activite` (`derniere_activite`),
  KEY `idx_filiere` (`filiere`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un jeu = une épreuve. `nom_jeu` est la clé utilisée par le code PHP.
CREATE TABLE IF NOT EXISTS `jeux` (
  `id_jeu` int(11) NOT NULL AUTO_INCREMENT,
  `nom_jeu` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `concepteur` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `points_max` int(11) NOT NULL,
  `phase` enum('Qualifications','Finale') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Qualifications',
  `tentatives_max` int(11) DEFAULT NULL COMMENT 'Nombre maximal de tentatives par étudiant (NULL = illimité)',
  `chemin` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Dossier du jeu, relatif à la racine du site',
  `filiere` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'igl' COMMENT 'Seuls les étudiants de cette filière voient et jouent ce jeu',
  PRIMARY KEY (`id_jeu`),
  UNIQUE KEY `uq_nom_jeu` (`nom_jeu`),
  KEY `idx_jeux_filiere` (`filiere`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un score par étudiant et par jeu : c'est cette contrainte qui applique
-- la règle « une seule tentative ». Les colonnes score_dix / bonnes_reponses /
-- temps_total_ms servent au détail du quiz Vrai ou Faux.
CREATE TABLE IF NOT EXISTS `scores_jeux` (
  `id_score` int(11) NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(11) NOT NULL,
  `id_jeu` int(11) DEFAULT NULL,
  `id_partie` int(11) UNSIGNED DEFAULT NULL,
  `points_obtenus` int(11) NOT NULL DEFAULT '0',
  `score_dix` decimal(3,1) NOT NULL DEFAULT 0.0,
  `bonnes_reponses` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `temps_total_ms` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `date_enregistrement` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_score`),
  UNIQUE KEY `uq_etudiant_jeu` (`id_etudiant`,`id_jeu`),
  UNIQUE KEY `uniq_id_partie` (`id_partie`),
  KEY `id_jeu` (`id_jeu`),
  CONSTRAINT `scores_jeux_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE,
  CONSTRAINT `scores_jeux_ibfk_2` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Essais récents (connexion, inscription, mot de passe) : limite les attaques
-- par répétition. `cle` est une empreinte : ni e-mail ni adresse IP en clair.
CREATE TABLE IF NOT EXISTS `securite_tentatives` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `cle` char(64) CHARACTER SET ascii NOT NULL,
  `date_tentative` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cle_date` (`cle`, `date_tentative`),
  KEY `idx_date` (`date_tentative`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demandes « mot de passe oublié », traitées par un administrateur.
-- Toutes les dates sont en UTC.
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


-- ============================================================
-- 2. MISE À NIVEAU DES BASES DÉJÀ INSTALLÉES
--    (les CREATE TABLE ci-dessus ne s'appliquent qu'aux bases neuves)
-- ============================================================

DROP PROCEDURE IF EXISTS `maj_schema_hackathon`;
DELIMITER $$
CREATE PROCEDURE `maj_schema_hackathon`()
BEGIN
  DECLARE doublons INT DEFAULT 0;

  -- 2.1 etudiants : mot de passe, profil (pseudo, avatar) et présence
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND COLUMN_NAME = 'mot_de_passe') THEN
    ALTER TABLE `etudiants`
      ADD COLUMN `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER `email`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND COLUMN_NAME = 'pseudo') THEN
    ALTER TABLE `etudiants`
      ADD COLUMN `pseudo` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `prenoms`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND COLUMN_NAME = 'avatar') THEN
    ALTER TABLE `etudiants`
      ADD COLUMN `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `pseudo`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND COLUMN_NAME = 'derniere_activite') THEN
    ALTER TABLE `etudiants`
      ADD COLUMN `derniere_activite` datetime DEFAULT NULL;
  END IF;

  -- Rôle et suspension (page d'administration)
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND COLUMN_NAME = 'role') THEN
    ALTER TABLE `etudiants`
      ADD COLUMN `role` enum('joueur','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'joueur' AFTER `filiere`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND COLUMN_NAME = 'banni') THEN
    ALTER TABLE `etudiants`
      ADD COLUMN `banni` tinyint(1) NOT NULL DEFAULT 0 AFTER `statut_competition`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND COLUMN_NAME = 'banni_le') THEN
    ALTER TABLE `etudiants`
      ADD COLUMN `banni_le` datetime DEFAULT NULL AFTER `banni`;
  END IF;

  SET doublons = (SELECT COUNT(*) FROM (SELECT `pseudo` FROM `etudiants`
                                        WHERE `pseudo` IS NOT NULL GROUP BY `pseudo` HAVING COUNT(*) > 1) d);
  IF doublons = 0 AND NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND INDEX_NAME = 'uq_pseudo') THEN
    ALTER TABLE `etudiants` ADD UNIQUE KEY `uq_pseudo` (`pseudo`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND INDEX_NAME = 'idx_activite') THEN
    ALTER TABLE `etudiants` ADD KEY `idx_activite` (`derniere_activite`);
  END IF;

  -- 2.2 jeux.tentatives_max, jeux.chemin, unicité du nom
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'jeux' AND COLUMN_NAME = 'tentatives_max') THEN
    ALTER TABLE `jeux` ADD COLUMN `tentatives_max` int(11) DEFAULT NULL;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'jeux' AND COLUMN_NAME = 'chemin') THEN
    ALTER TABLE `jeux` ADD COLUMN `chemin` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL;
  END IF;

  SET doublons = (SELECT COUNT(*) FROM (SELECT `nom_jeu` FROM `jeux` GROUP BY `nom_jeu` HAVING COUNT(*) > 1) d);
  IF doublons = 0 AND NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'jeux' AND INDEX_NAME = 'uq_nom_jeu') THEN
    ALTER TABLE `jeux` ADD UNIQUE KEY `uq_nom_jeu` (`nom_jeu`);
  END IF;

  -- 2.3 colonnes de détail de scores_jeux
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'id_partie') THEN
    ALTER TABLE `scores_jeux` ADD COLUMN `id_partie` int(11) UNSIGNED DEFAULT NULL AFTER `id_jeu`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'score_dix') THEN
    ALTER TABLE `scores_jeux` ADD COLUMN `score_dix` decimal(3,1) NOT NULL DEFAULT 0.0 AFTER `points_obtenus`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'bonnes_reponses') THEN
    ALTER TABLE `scores_jeux` ADD COLUMN `bonnes_reponses` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 AFTER `score_dix`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'temps_total_ms') THEN
    ALTER TABLE `scores_jeux` ADD COLUMN `temps_total_ms` int(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `bonnes_reponses`;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'date_enregistrement') THEN
    ALTER TABLE `scores_jeux` ADD COLUMN `date_enregistrement` timestamp NULL DEFAULT CURRENT_TIMESTAMP;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND INDEX_NAME = 'uniq_id_partie') THEN
    ALTER TABLE `scores_jeux` ADD UNIQUE KEY `uniq_id_partie` (`id_partie`);
  END IF;

  -- Unicité (étudiant, jeu) : posée seulement si aucune partie en double n'existe déjà.
  SET doublons = (SELECT COUNT(*) FROM (SELECT `id_etudiant`, `id_jeu` FROM `scores_jeux`
                                        GROUP BY `id_etudiant`, `id_jeu` HAVING COUNT(*) > 1) d);
  IF doublons = 0 AND NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND INDEX_NAME = 'uq_etudiant_jeu') THEN
    ALTER TABLE `scores_jeux` ADD UNIQUE KEY `uq_etudiant_jeu` (`id_etudiant`,`id_jeu`);
  END IF;

  -- 2.4 unicité du rang des questions de Code Challenge
  IF EXISTS (SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cc_questions') THEN
    SET doublons = (SELECT COUNT(*) FROM (SELECT `rang` FROM `cc_questions` GROUP BY `rang` HAVING COUNT(*) > 1) d);
    IF doublons = 0 AND NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cc_questions' AND INDEX_NAME = 'uq_cc_rang') THEN
      ALTER TABLE `cc_questions` ADD UNIQUE KEY `uq_cc_rang` (`rang`);
    END IF;
  END IF;

  -- 2.5 filières : chaque jeu appartient à une filière, chaque étudiant aussi
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'jeux' AND COLUMN_NAME = 'filiere') THEN
    ALTER TABLE `jeux`
      ADD COLUMN `filiere` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'igl' AFTER `chemin`,
      ADD KEY `idx_jeux_filiere` (`filiere`);
  END IF;

  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etudiants' AND INDEX_NAME = 'idx_filiere') THEN
    ALTER TABLE `etudiants` ADD KEY `idx_filiere` (`filiere`);
  END IF;

  -- Codes de filière en minuscules (igl, agro, mine), comme dans les adresses /agro/….
  -- Anciens libellés (« Génie Informatique », « IGL »…) : IGL par défaut.
  UPDATE `etudiants`
     SET `filiere` = CASE LOWER(`filiere`) WHEN 'agro' THEN 'agro' WHEN 'mine' THEN 'mine' ELSE 'igl' END
   WHERE BINARY `filiere` NOT IN ('igl', 'agro', 'mine');
  UPDATE `jeux` SET `filiere` = LOWER(`filiere`) WHERE BINARY `filiere` <> LOWER(`filiere`);
  ALTER TABLE `etudiants` ALTER COLUMN `filiere` SET DEFAULT 'igl';
  ALTER TABLE `jeux` ALTER COLUMN `filiere` SET DEFAULT 'igl';
END$$
DELIMITER ;
CALL `maj_schema_hackathon`();
DROP PROCEDURE IF EXISTS `maj_schema_hackathon`;


-- ============================================================
-- 3. LES JEUX : IGL (jeux/jeux_IGL/), AGRO (jeux/jeu_AGRO/), MINE (jeux/jeu_MINE/)
--    `nom_jeu` doit correspondre EXACTEMENT au nom attendu par le code PHP.
--    `filiere` : seuls les étudiants de cette filière voient et jouent le jeu.
-- ============================================================

INSERT INTO `jeux` (`nom_jeu`, `description`, `concepteur`, `points_max`, `phase`, `tentatives_max`, `chemin`, `filiere`) VALUES
  ('Vrai ou Faux — Culture informatique',
   '15 affirmations sur l''informatique, 10 secondes par question, un score sur 10.',
   'Othniel', 10, 'Qualifications', 1, 'jeux/jeux_IGL/vrai-ou-faux/', 'igl'),
  ('code_challenge',
   '10 questions d''algorithmique à trous en pseudocode, 30 secondes par question.',
   'Paul', 10, 'Qualifications', 1, 'jeux/jeux_IGL/code-challenge/', 'igl'),
  ('QCM Ultime',
   '10 questions d''informatique, 7 secondes chacune, sans retour en arrière.',
   'Samir', 10, 'Qualifications', 1, 'jeux/jeux_IGL/qcm-ultime/', 'igl'),
  ('Chasseur de bugs C',
   'Trouver l''erreur de compilation dans 10 bouts de code C, 3 vies, 25 secondes par code.',
   'Jean Lahoban', 10, 'Qualifications', 1, 'jeux/jeux_IGL/chasseur-bugs-c/', 'igl'),
  ('Quiz Réseau & Linux',
   '10 questions sur Linux, les ports réseau et Windows, 15 secondes chacune, 2 points par réponse.',
   NULL, 20, 'Qualifications', 1, 'jeux/jeux_IGL/reseau-linux/', 'igl')
ON DUPLICATE KEY UPDATE
  `description`    = VALUES(`description`),
  `concepteur`     = VALUES(`concepteur`),
  `points_max`     = VALUES(`points_max`),
  `phase`          = VALUES(`phase`),
  `tentatives_max` = VALUES(`tentatives_max`),
  `chemin`         = VALUES(`chemin`),
  `filiere`        = VALUES(`filiere`);

-- Jeux de la filière Agro (dossier jeux/jeu_AGRO/, catalogue dans jeux/jeu_AGRO/catalogue.php).
INSERT INTO `jeux` (`nom_jeu`, `description`, `concepteur`, `points_max`, `phase`, `tentatives_max`, `chemin`, `filiere`) VALUES
  ('Quiz Terre vivante', '10 questions de géodynamique interne sur la structure terrestre, les séismes, les volcans et les roches. 10 secondes par question.', 'Agro UIYA', 10, 'Qualifications', 1, 'jeux/jeu_AGRO/quiz.php', 'agro'),
  ('Memory du bureau', '10 paires sur le matériel informatique et les notions de bureautique Word et Excel. 10 secondes par paire.', 'Agro UIYA', 10, 'Qualifications', 1, 'jeux/jeu_AGRO/memory.php', 'agro'),
  ('Cell Lab', '10 défis de biologie cellulaire sur le cycle cellulaire et les méthodes de cytologie. 10 secondes par séquence.', 'Agro UIYA', 10, 'Qualifications', 1, 'jeux/jeu_AGRO/cycle.php', 'agro'),
  ('Atlas tectonique', '10 situations de géodynamique interne sur les dorsales, la subduction, la collision et les failles. 10 secondes par question.', 'Agro UIYA', 10, 'Qualifications', 1, 'jeux/jeu_AGRO/parcelle.php', 'agro'),
  ('Enquête documentaire', '10 missions de méthodologie documentaire sur les outils de recherche et la fiabilité des sources. 10 secondes par mission.', 'Agro UIYA', 10, 'Qualifications', 1, 'jeux/jeu_AGRO/fouille.php', 'agro')
ON DUPLICATE KEY UPDATE
  `description`=VALUES(`description`), `concepteur`=VALUES(`concepteur`), `points_max`=VALUES(`points_max`),
  `phase`=VALUES(`phase`), `tentatives_max`=VALUES(`tentatives_max`), `chemin`=VALUES(`chemin`), `filiere`=VALUES(`filiere`);

-- Jeux de la filière Mine & Géologie (dossier jeux/jeu_MINE/, noms repris dans php/connexion.php).
INSERT INTO `jeux` (`nom_jeu`, `description`, `concepteur`, `points_max`, `phase`, `tentatives_max`, `chemin`, `filiere`) VALUES
  ('Quiz Géologie', '10 questions sur les roches, les minéraux et la mine. 7 secondes par question.', 'Géomine UIYA', 10, 'Qualifications', 1, 'jeux/jeu_MINE/quiz.php', 'mine'),
  ('Memory Minéraux', 'Associer 5 minerais à leur métal ou à leur formule, en 7 secondes.', 'Géomine UIYA', 10, 'Qualifications', 1, 'jeux/jeu_MINE/memory.php', 'mine'),
  ('Échelle de Mohs', '5 manches : classer 3 minéraux du plus tendre au plus dur, 7 secondes par manche.', 'Géomine UIYA', 10, 'Qualifications', 1, 'jeux/jeu_MINE/mohs.php', 'mine'),
  ('Galerie Grisou', 'Un démineur dans la mine : dégager un maximum de cases sans toucher le grisou, en 7 secondes.', 'Géomine UIYA', 10, 'Qualifications', 1, 'jeux/jeu_MINE/grisou.php', 'mine'),
  ('Fouille au filon', 'Un maximum de coups de pioche en 7 secondes pour trouver diamants et pépites.', 'Géomine UIYA', 10, 'Qualifications', 1, 'jeux/jeu_MINE/fouille.php', 'mine')
ON DUPLICATE KEY UPDATE
  `description`=VALUES(`description`), `concepteur`=VALUES(`concepteur`), `points_max`=VALUES(`points_max`),
  `phase`=VALUES(`phase`), `tentatives_max`=VALUES(`tentatives_max`), `chemin`=VALUES(`chemin`), `filiere`=VALUES(`filiere`);

-- Garde-fou côté base : refuse un score de trop pour les jeux limités en tentatives,
-- et tout score d'un étudiant sur un jeu d'une autre filière.
DROP TRIGGER IF EXISTS `trg_scores_tentatives`;
DELIMITER $$
CREATE TRIGGER `trg_scores_tentatives` BEFORE INSERT ON `scores_jeux`
FOR EACH ROW
BEGIN
  DECLARE max_t INT;
  DECLARE deja INT;
  IF (SELECT `filiere` FROM `jeux` WHERE `id_jeu` = NEW.`id_jeu`)
     <> (SELECT `filiere` FROM `etudiants` WHERE `id_etudiant` = NEW.`id_etudiant`) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce jeu appartient à une autre filière';
  END IF;
  SET max_t = (SELECT `tentatives_max` FROM `jeux` WHERE `id_jeu` = NEW.`id_jeu`);
  IF max_t IS NOT NULL THEN
    SET deja = (SELECT COUNT(*) FROM `scores_jeux`
                WHERE `id_etudiant` = NEW.`id_etudiant` AND `id_jeu` = NEW.`id_jeu`);
    IF deja >= max_t THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nombre maximal de tentatives atteint pour ce jeu';
    END IF;
  END IF;
END$$
DELIMITER ;


-- ============================================================
-- 4. JEU « VRAI OU FAUX » (dossier jeux/jeux_IGL/vrai-ou-faux/)
-- ============================================================

CREATE TABLE IF NOT EXISTS `quiz_questions` (
  `id_question` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Identifiant stable pour les mises à jour',
  `id_jeu` int(11) NOT NULL,
  `enonce` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reponse` tinyint(1) NOT NULL COMMENT '1 = VRAI, 0 = FAUX',
  `explication` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `difficulte` enum('facile','moyen','difficile') COLLATE utf8mb4_unicode_ci NOT NULL,
  `theme` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_question`),
  UNIQUE KEY `uniq_code` (`code`),
  KEY `idx_jeu_difficulte` (`id_jeu`,`difficulte`),
  CONSTRAINT `quiz_questions_jeu` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_parties` (
  `id_partie` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `token` char(64) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Jeton secret de la partie (jamais réutilisé)',
  `id_etudiant` int(11) NOT NULL,
  `id_jeu` int(11) NOT NULL,
  `ordre_questions` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Tableau JSON des id_question dans l''ordre de la partie',
  `index_courant` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Index de la question en cours (0 à 14)',
  `question_debut_ms` bigint(20) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Horodatage serveur (ms) du début de la question',
  `statut` enum('en_cours','terminee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_cours',
  `date_debut` datetime NOT NULL,
  `date_fin` datetime DEFAULT NULL,
  PRIMARY KEY (`id_partie`),
  UNIQUE KEY `uniq_token` (`token`),
  KEY `idx_etudiant` (`id_etudiant`),
  KEY `idx_jeu_statut` (`id_jeu`,`statut`),
  CONSTRAINT `quiz_parties_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE,
  CONSTRAINT `quiz_parties_jeu` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_reponses` (
  `id_reponse` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_partie` int(11) UNSIGNED NOT NULL,
  `id_question` int(11) UNSIGNED NOT NULL,
  `reponse_joueur` tinyint(1) DEFAULT NULL COMMENT '1 = VRAI, 0 = FAUX, NULL = temps écoulé',
  `est_correcte` tinyint(1) NOT NULL DEFAULT 0,
  `temps_reponse_ms` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `date_reponse` datetime NOT NULL,
  PRIMARY KEY (`id_reponse`),
  UNIQUE KEY `uniq_partie_question` (`id_partie`,`id_question`),
  KEY `idx_question` (`id_question`),
  CONSTRAINT `quiz_reponses_partie` FOREIGN KEY (`id_partie`) REFERENCES `quiz_parties` (`id_partie`) ON DELETE CASCADE,
  CONSTRAINT `quiz_reponses_question` FOREIGN KEY (`id_question`) REFERENCES `quiz_questions` (`id_question`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @id_jeu_quiz = (
  SELECT `id_jeu` FROM `jeux`
  WHERE `nom_jeu` = 'Vrai ou Faux — Culture informatique'
  LIMIT 1
);

-- Les 15 questions : 5 faciles, 6 moyennes, 4 difficiles (VRAI = 1, FAUX = 0).
INSERT INTO `quiz_questions`
  (`code`, `id_jeu`, `enonce`, `reponse`, `explication`, `difficulte`, `theme`)
VALUES
  ('html_structure', @id_jeu_quiz,
   'HTML sert à structurer le contenu d''une page web.', 1,
   'HTML décrit la structure et le sens du contenu (titres, paragraphes, liens) ; CSS gère la présentation.',
   'facile', 'Web'),

  ('octet_8_bits', @id_jeu_quiz,
   'Un octet correspond à 8 bits.', 1,
   'Un octet (byte) regroupe 8 bits, soit 256 valeurs possibles.',
   'facile', 'Matériel'),

  ('js_egal_comparaison', @id_jeu_quiz,
   'En JavaScript, le signe = sert à comparer deux valeurs.', 0,
   'Le signe = est l''opérateur d''affectation ; pour comparer, on utilise == ou, de préférence, ===.',
   'facile', 'Programmation'),

  ('index_html_accueil', @id_jeu_quiz,
   'Le fichier index.html est généralement la page d''accueil d''un site web.', 1,
   'Les serveurs web renvoient souvent index.html lorsqu''aucun fichier précis n''est demandé.',
   'facile', 'Web'),

  ('ssd_plateaux', @id_jeu_quiz,
   'Un SSD contient des plateaux magnétiques qui tournent, comme un disque dur classique.', 0,
   'Un SSD stocke les données dans de la mémoire flash, sans pièce mobile ; les plateaux concernent les disques durs (HDD).',
   'facile', 'Matériel'),

  ('sql_delete_all', @id_jeu_quiz,
   'En SQL, une commande DELETE FROM sans clause WHERE supprime toutes les lignes de la table.', 1,
   'Sans WHERE, la suppression s''applique à toutes les lignes. D''où l''importance de tester la clause avant d''exécuter.',
   'moyen', 'Bases de données'),

  ('http_sans_etat', @id_jeu_quiz,
   'HTTP est un protocole sans état : par défaut, il ne mémorise pas les requêtes précédentes.', 1,
   'Chaque requête HTTP est indépendante ; les sessions et les cookies servent à conserver un état côté serveur ou client.',
   'moyen', 'Réseaux'),

  ('linux_chmod_x', @id_jeu_quiz,
   'Sous Linux, la commande chmod +x script.sh rend le fichier exécutable.', 1,
   'chmod +x ajoute le droit d''exécution au fichier, ce qui permet de le lancer comme un programme.',
   'moyen', 'Systèmes & Linux'),

  ('git_commit_auto', @id_jeu_quiz,
   'Git enregistre automatiquement chaque modification dans un commit, sans commande de votre part.', 0,
   'Il faut ajouter les fichiers (git add) puis créer le commit (git commit) : rien n''est enregistré automatiquement.',
   'moyen', 'Git & outils'),

  ('sql_pk_null', @id_jeu_quiz,
   'Une clé primaire peut contenir la valeur NULL.', 0,
   'Une clé primaire est obligatoirement unique et non nulle : elle identifie chaque ligne de façon certaine.',
   'moyen', 'Bases de données'),

  ('intel_4004', @id_jeu_quiz,
   'Le premier microprocesseur commercial, l''Intel 4004, a été lancé en 1971.', 1,
   'L''Intel 4004, conçu à l''origine pour une calculatrice, a marqué le début de l''informatique sur puce.',
   'moyen', 'Culture informatique'),

  ('python_liste_immuable', @id_jeu_quiz,
   'En Python, une liste est immuable : on ne peut pas la modifier après sa création.', 0,
   'Une liste Python est modifiable (mutable) ; ce sont les tuples qui sont immuables.',
   'difficile', 'Programmation'),

  ('bst_log_n', @id_jeu_quiz,
   'Dans un arbre binaire de recherche équilibré, la recherche s''effectue en O(log n) en moyenne.', 1,
   'À chaque comparaison, on écarte la moitié des éléments, ce qui donne une complexité logarithmique.',
   'difficile', 'Algorithmique'),

  ('hash_reversible', @id_jeu_quiz,
   'Le hachage cryptographique est réversible : on peut retrouver le message d''origine à partir de son empreinte.', 0,
   'Une fonction de hachage est à sens unique : on peut vérifier une empreinte, mais pas reconstruire le message.',
   'difficile', 'Sécurité'),

  ('udp_ordre', @id_jeu_quiz,
   'Le protocole UDP garantit que les paquets arrivent dans l''ordre d''envoi.', 0,
   'UDP ne garantit ni la livraison ni l''ordre ; TCP s''en charge, au prix d''un contrôle plus lourd.',
   'difficile', 'Réseaux')
ON DUPLICATE KEY UPDATE
  `id_jeu` = VALUES(`id_jeu`),
  `enonce` = VALUES(`enonce`),
  `reponse` = VALUES(`reponse`),
  `explication` = VALUES(`explication`),
  `difficulte` = VALUES(`difficulte`),
  `theme` = VALUES(`theme`);


-- ============================================================
-- 5. JEU « CODE CHALLENGE » (dossier jeux/jeux_IGL/code-challenge/)
-- ============================================================

CREATE TABLE IF NOT EXISTS `cc_questions` (
  `id_question` INT NOT NULL AUTO_INCREMENT,
  `rang` TINYINT NOT NULL COMMENT 'position dans l''épreuve, 1 à 10',
  `consigne` VARCHAR(255) NOT NULL,
  `code` TEXT NOT NULL COMMENT 'lignes de pseudocode, trous notés {1}, {2}…',
  `nb_trous` TINYINT NOT NULL,
  `temps_s` SMALLINT NOT NULL,
  `reponses` TEXT NOT NULL COMMENT 'JSON : réponses acceptées par trou, ex. [["i"],[">="]]',
  `statut` ENUM('en_attente','valide') NOT NULL DEFAULT 'en_attente' COMMENT 'validation par un administrateur',
  PRIMARY KEY (`id_question`),
  UNIQUE KEY `uq_cc_rang` (`rang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une seule tentative par étudiant, même abandonnée (UNIQUE sur id_etudiant).
CREATE TABLE IF NOT EXISTS `cc_tentatives` (
  `id_tentative` INT NOT NULL AUTO_INCREMENT,
  `id_etudiant` INT NOT NULL,
  `debut` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fin` DATETIME NULL,
  `question_courante` TINYINT NOT NULL DEFAULT 1,
  `debut_question` DATETIME(3) NULL COMMENT 'heure serveur d''envoi de la question, pour contrôler le chrono',
  `score` TINYINT NULL,
  `bonnes_8_10` TINYINT NULL COMMENT 'départage : bonnes réponses aux questions 8 à 10',
  `temps_bonnes` DECIMAL(6,1) NULL COMMENT 'départage : temps cumulé sur les bonnes réponses (s)',
  `temps_total` DECIMAL(6,1) NULL,
  `statut` ENUM('en_cours','termine','suspect','a_verifier') NOT NULL DEFAULT 'en_cours',
  PRIMARY KEY (`id_tentative`),
  UNIQUE KEY `uq_cc_etudiant` (`id_etudiant`),
  CONSTRAINT `fk_cc_tent_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cc_reponses` (
  `id_reponse` INT NOT NULL AUTO_INCREMENT,
  `id_tentative` INT NOT NULL,
  `id_question` INT NOT NULL,
  `saisies` VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'valeurs saisies, séparées par |',
  `correcte` TINYINT(1) NOT NULL DEFAULT 0,
  `temps_s` DECIMAL(5,2) NOT NULL,
  PRIMARY KEY (`id_reponse`),
  UNIQUE KEY `uq_cc_reponse` (`id_tentative`, `id_question`),
  CONSTRAINT `fk_cc_rep_tentative` FOREIGN KEY (`id_tentative`) REFERENCES `cc_tentatives` (`id_tentative`) ON DELETE CASCADE,
  CONSTRAINT `fk_cc_rep_question` FOREIGN KEY (`id_question`) REFERENCES `cc_questions` (`id_question`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal anti-triche : sorties de page, reprises après coupure.
CREATE TABLE IF NOT EXISTS `cc_evenements` (
  `id_evenement` INT NOT NULL AUTO_INCREMENT,
  `id_tentative` INT NOT NULL,
  `type_evenement` VARCHAR(30) NOT NULL COMMENT 'ex. sortie_page',
  `question` TINYINT NULL,
  `rang` TINYINT NULL COMMENT '1re, 2e, 3e sortie',
  `absence_s` DECIMAL(6,1) NULL,
  `cree_le` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_evenement`),
  KEY `idx_cc_evt_tentative` (`id_tentative`),
  CONSTRAINT `fk_cc_evt_tentative` FOREIGN KEY (`id_tentative`) REFERENCES `cc_tentatives` (`id_tentative`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fenêtre d'ouverture de l'épreuve, en heure UTC (= heure de Côte d'Ivoire).
-- À RESSERRER LE JOUR J : mettez l'heure réelle de l'épreuve.
CREATE TABLE IF NOT EXISTS `cc_config` (
  `id` TINYINT NOT NULL,
  `ouverture` DATETIME NOT NULL,
  `fermeture` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cc_config` (`id`, `ouverture`, `fermeture`) VALUES (1, '2026-11-01 00:00:00', '2026-12-31 23:59:59')
  ON DUPLICATE KEY UPDATE `ouverture` = VALUES(`ouverture`), `fermeture` = VALUES(`fermeture`);

-- Les 10 questions de pseudocode (trous notés {1}, {2}…).
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (1, 'Complétez pour afficher 15.', 'somme = 0
Pour i de 1 à 5
  somme = somme + {1}
FinPour
Afficher somme', 1, 30, '[["i"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (2, 'Affichez « Majeur » si age vaut 18 ou plus.', 'age = 20
Si age {1} 18 Alors
  Afficher "Majeur"
FinSi', 1, 30, '[[">="]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (3, 'Comptez les nombres pairs de 1 à 10 : doit afficher 5.', 'c = 0
Pour i de 1 à 10
  Si i MOD 2 = {1} Alors
    c = c + 1
  FinSi
FinPour
Afficher c', 1, 30, '[["0"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (4, 'Calculez 5 ! : doit afficher 120.', 'f = {1}
Pour i de 1 à {2}
  f = f * i
FinPour
Afficher f', 2, 30, '[["1"],["5"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (5, 'Affichez le maximum du tableau : doit afficher 9.', 'T = [4, 9, 2, 7]
max = T[1]
Pour i de 2 à 4
  Si T[i] {1} max Alors max = {2}
FinPour
Afficher max', 2, 30, '[[">"],["T[i]"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (6, 'Comptez les divisions par 3 jusqu''à atteindre 1 : doit afficher 4.', 'n = 81
k = 0
Tant que n {1} 1
  n = n / {2}
  k = k + 1
FinTantQue
Afficher k', 2, 30, '[[">"],["3"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (7, 'Somme des éléments pairs du tableau : doit afficher 16.', 'T = [3, 8, 5, 6, 2]
s = {1}
Pour i de 1 à {2}
  Si T[i] MOD 2 = {3} Alors
    s = s + T[i]
  FinSi
FinPour
Afficher s', 3, 30, '[["0"],["5"],["0"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (8, 'Plus petit n tel que 2^n dépasse 100 : doit afficher 7.', 'p = 1
n = 0
Tant que p {1} 100
  p = p * {2}
  n = n + {3}
FinTantQue
Afficher n', 3, 30, '[["<=","<"],["2"],["1"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (9, 'Inversez le tableau : T doit devenir [5, 4, 3, 2, 1].', 'T = [1, 2, 3, 4, 5]
n = 5
Pour i de 1 à n {1} 2
  j = n - i + {2}
  tmp = {3}
  T[i] = T[j]
  T[j] = {4}
FinPour', 4, 30, '[["DIV"],["1"],["T[i]"],["tmp"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (10, 'nb = nombre d''admis (note ≥ 10) ; affichez la moyenne des 3 notes.', 'Enregistrement Etudiant : nom, note
E = [Etudiant("Ali", 12), Etudiant("Awa", 16), Etudiant("Kofi", 9)]
total = 0
nb = {1}
Pour i de 1 à 3
  Si E[i].note {2} 10 Alors
    nb = nb + {3}
  FinSi
  total = total + E[i].{4}
FinPour
Afficher total / {5}', 5, 30, '[["0"],[">="],["1"],["note"],["3"]]', 'valide') ON DUPLICATE KEY UPDATE consigne=VALUES(consigne), code=VALUES(code), nb_trous=VALUES(nb_trous), temps_s=VALUES(temps_s), reponses=VALUES(reponses), statut=VALUES(statut);


-- ============================================================
-- 6. VUES DE CLASSEMENT
--    (compatibles MySQL 5.7 : aucune fonction de fenêtrage)
-- ============================================================

-- Classement des qualifications : total des points de chaque étudiant sur les
-- jeux de SA filière. Toujours filtrer par filière (WHERE filiere = 'igl'…).
CREATE OR REPLACE VIEW `tableau_score` AS
SELECT
  e.`id_etudiant`,
  e.`nom`,
  e.`prenoms`,
  e.`pseudo`,
  e.`avatar`,
  COALESCE(NULLIF(e.`pseudo`, ''), CONCAT(e.`prenoms`, ' ', e.`nom`)) AS `candidat`,
  e.`filiere`,
  e.`statut_competition`,
  e.`derniere_activite`,
  COALESCE(SUM(s.`points_obtenus`), 0) AS `total_points`,
  COUNT(s.`id_score`) AS `jeux_joues`
FROM `etudiants` e
LEFT JOIN `scores_jeux` s ON s.`id_etudiant` = e.`id_etudiant`
     AND s.`id_jeu` IN (SELECT j.`id_jeu` FROM `jeux` j WHERE j.`filiere` = e.`filiere`)
WHERE e.`banni` = 0
GROUP BY e.`id_etudiant`, e.`nom`, e.`prenoms`, e.`pseudo`, e.`avatar`,
         e.`filiere`, e.`statut_competition`, e.`derniere_activite`
ORDER BY `total_points` DESC, `jeux_joues` DESC, `candidat` ASC;

-- Les 10 premiers des qualifications, toutes filières mêlées : pour l'organisation.
-- Par filière : SELECT * FROM tableau_score WHERE filiere = 'agro' LIMIT 10;
CREATE OR REPLACE VIEW `top_10_finalistes` AS
SELECT * FROM `tableau_score` LIMIT 10;

-- Classement de l'étape finale : uniquement les jeux de phase « Finale ».
CREATE OR REPLACE VIEW `tableau_score_finale` AS
SELECT
  e.`id_etudiant`,
  e.`nom`,
  e.`prenoms`,
  e.`avatar`,
  COALESCE(NULLIF(e.`pseudo`, ''), CONCAT(e.`prenoms`, ' ', e.`nom`)) AS `candidat`,
  e.`filiere`,
  COALESCE(SUM(s.`points_obtenus`), 0) AS `total_points`
FROM `etudiants` e
INNER JOIN `scores_jeux` s ON s.`id_etudiant` = e.`id_etudiant`
INNER JOIN `jeux` j ON j.`id_jeu` = s.`id_jeu` AND j.`phase` = 'Finale'
GROUP BY e.`id_etudiant`, e.`nom`, e.`prenoms`, e.`pseudo`, e.`avatar`, e.`filiere`
ORDER BY `total_points` DESC, e.`nom` ASC;

-- Classement interne de Code Challenge, avec départage :
-- score, puis bonnes réponses aux questions 8 à 10, puis temps sur les bonnes réponses.
CREATE OR REPLACE VIEW `cc_classement` AS
SELECT e.`id_etudiant`, e.`nom`, e.`prenoms`, t.`score`, t.`bonnes_8_10`, t.`temps_bonnes`, t.`temps_total`, t.`statut`
FROM `cc_tentatives` t
JOIN `etudiants` e ON e.`id_etudiant` = t.`id_etudiant`
WHERE t.`statut` <> 'en_cours'
ORDER BY t.`score` DESC, t.`bonnes_8_10` DESC, t.`temps_bonnes` ASC;


-- ============================================================
-- 7. DONNÉES DE DÉMONSTRATION : 13 joueurs fictifs et leurs scores
--
--    Installées UNIQUEMENT tant qu'aucun vrai compte n'existe : rejouer ce
--    script pendant la compétition n'ajoute ni ne modifie rien ici.
--
--    Mot de passe de tous ces comptes : demo12345 (public !)
--    À EFFACER AVANT LA VRAIE COMPÉTITION (les scores suivent, par cascade),
--    une fois le premier vrai compte créé, sinon ce script les réinstalle :
--        DELETE FROM etudiants WHERE email LIKE '%.demo@uiya.test';
--
--    Pour une installation sans démonstration : supprimer cette section.
-- ============================================================

SET @demo := (SELECT COUNT(*) = 0 FROM `etudiants` WHERE `email` NOT LIKE '%.demo@uiya.test');

-- Les 7 premiers sont marqués « en ligne », les autres hors ligne depuis une heure.
INSERT INTO `etudiants` (`nom`, `prenoms`, `pseudo`, `email`, `mot_de_passe`, `filiere`, `derniere_activite`)
SELECT * FROM (
  SELECT 'Koné' AS nom, 'Awa' AS prenoms, 'NightFox' AS pseudo, 'awa.demo@uiya.test' AS email, '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK' AS mdp, 'igl' AS filiere, UTC_TIMESTAMP() AS activite UNION ALL
  SELECT 'Kouamé',   'Yao',     'Zephyr',   'yao.demo@uiya.test',     '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',                 UTC_TIMESTAMP() UNION ALL
  SELECT 'Diallo',   'Fatou',   'BitStorm', 'fatou.demo@uiya.test',   '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',             UTC_TIMESTAMP() UNION ALL
  SELECT 'Lahoban',  'Jean',    'Kernel',   'jean.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl', UTC_TIMESTAMP() UNION ALL
  SELECT 'Traoré',   'Samir',   'Vortex',   'samir.demo@uiya.test',   '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',            UTC_TIMESTAMP() UNION ALL
  SELECT 'Aka',      'Othniel', 'Phénix',   'othniel.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',          UTC_TIMESTAMP() UNION ALL
  SELECT 'Yéo',      'Paul',    'NullPtr',  'paul.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',                 UTC_TIMESTAMP() UNION ALL
  SELECT 'Bamba',    'Aminata', 'Sigma',    'aminata.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',             UTC_TIMESTAMP() - INTERVAL 1 HOUR UNION ALL
  SELECT 'Mensah',   'Kofi',    'Daemon',   'kofi.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl', UTC_TIMESTAMP() - INTERVAL 1 HOUR UNION ALL
  SELECT 'Cissé',    'Mariam',  'RootKid',  'mariam.demo@uiya.test',  '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',            UTC_TIMESTAMP() - INTERVAL 1 HOUR UNION ALL
  SELECT 'Gbagbo',   'Serge',   'Glitch',   'serge.demo@uiya.test',   '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',          UTC_TIMESTAMP() - INTERVAL 1 HOUR UNION ALL
  SELECT 'Ouattara', 'Ines',    'Overflow', 'ines.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',                 UTC_TIMESTAMP() - INTERVAL 1 HOUR UNION ALL
  SELECT 'Sanogo',   'Ismaël',  'ByteMe',   'ismael.demo@uiya.test',  '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'igl',             UTC_TIMESTAMP() - INTERVAL 1 HOUR
) d
WHERE @demo
ON DUPLICATE KEY UPDATE
  `pseudo`            = VALUES(`pseudo`),
  `filiere`           = VALUES(`filiere`),
  `derniere_activite` = VALUES(`derniere_activite`);

-- Les scores, jeu par jeu. Le LEFT JOIN final évite tout doublon.
INSERT INTO `scores_jeux` (`id_etudiant`, `id_jeu`, `points_obtenus`)
SELECT e.`id_etudiant`, j.`id_jeu`, v.`points`
FROM (
  SELECT 'awa.demo@uiya.test' AS email, 'Vrai ou Faux — Culture informatique' AS jeu, 10 AS points UNION ALL
  SELECT 'awa.demo@uiya.test',     'code_challenge',                       9  UNION ALL
  SELECT 'awa.demo@uiya.test',     'QCM Ultime',                           10 UNION ALL
  SELECT 'awa.demo@uiya.test',     'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'yao.demo@uiya.test',     'Vrai ou Faux — Culture informatique',  9  UNION ALL
  SELECT 'yao.demo@uiya.test',     'code_challenge',                       10 UNION ALL
  SELECT 'yao.demo@uiya.test',     'QCM Ultime',                           8  UNION ALL
  SELECT 'yao.demo@uiya.test',     'Chasseur de bugs C',                   9  UNION ALL

  SELECT 'fatou.demo@uiya.test',   'Vrai ou Faux — Culture informatique',  10 UNION ALL
  SELECT 'fatou.demo@uiya.test',   'code_challenge',                       8  UNION ALL
  SELECT 'fatou.demo@uiya.test',   'QCM Ultime',                           9  UNION ALL
  SELECT 'fatou.demo@uiya.test',   'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'jean.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  8  UNION ALL
  SELECT 'jean.demo@uiya.test',    'code_challenge',                       9  UNION ALL
  SELECT 'jean.demo@uiya.test',    'QCM Ultime',                           8  UNION ALL
  SELECT 'jean.demo@uiya.test',    'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'samir.demo@uiya.test',   'Vrai ou Faux — Culture informatique',  9  UNION ALL
  SELECT 'samir.demo@uiya.test',   'code_challenge',                       7  UNION ALL
  SELECT 'samir.demo@uiya.test',   'QCM Ultime',                           9  UNION ALL
  SELECT 'samir.demo@uiya.test',   'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'othniel.demo@uiya.test', 'Vrai ou Faux — Culture informatique',  7  UNION ALL
  SELECT 'othniel.demo@uiya.test', 'code_challenge',                       9  UNION ALL
  SELECT 'othniel.demo@uiya.test', 'QCM Ultime',                           7  UNION ALL
  SELECT 'othniel.demo@uiya.test', 'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'paul.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  8  UNION ALL
  SELECT 'paul.demo@uiya.test',    'code_challenge',                       8  UNION ALL
  SELECT 'paul.demo@uiya.test',    'QCM Ultime',                           6  UNION ALL
  SELECT 'paul.demo@uiya.test',    'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'aminata.demo@uiya.test', 'Vrai ou Faux — Culture informatique',  9  UNION ALL
  SELECT 'aminata.demo@uiya.test', 'code_challenge',                       6  UNION ALL
  SELECT 'aminata.demo@uiya.test', 'QCM Ultime',                           7  UNION ALL
  SELECT 'aminata.demo@uiya.test', 'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'kofi.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  6  UNION ALL
  SELECT 'kofi.demo@uiya.test',    'code_challenge',                       8  UNION ALL
  SELECT 'kofi.demo@uiya.test',    'QCM Ultime',                           8  UNION ALL
  SELECT 'kofi.demo@uiya.test',    'Chasseur de bugs C',                   6  UNION ALL

  SELECT 'mariam.demo@uiya.test',  'Vrai ou Faux — Culture informatique',  7  UNION ALL
  SELECT 'mariam.demo@uiya.test',  'code_challenge',                       7  UNION ALL
  SELECT 'mariam.demo@uiya.test',  'QCM Ultime',                           7  UNION ALL
  SELECT 'mariam.demo@uiya.test',  'Chasseur de bugs C',                   6  UNION ALL

  SELECT 'serge.demo@uiya.test',   'Vrai ou Faux — Culture informatique',  6  UNION ALL
  SELECT 'serge.demo@uiya.test',   'code_challenge',                       6  UNION ALL
  SELECT 'serge.demo@uiya.test',   'QCM Ultime',                           6  UNION ALL
  SELECT 'serge.demo@uiya.test',   'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'ines.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  5  UNION ALL
  SELECT 'ines.demo@uiya.test',    'code_challenge',                       7  UNION ALL
  SELECT 'ines.demo@uiya.test',    'Chasseur de bugs C',                   6  UNION ALL

  SELECT 'ismael.demo@uiya.test',  'Vrai ou Faux — Culture informatique',  4  UNION ALL
  SELECT 'ismael.demo@uiya.test',  'QCM Ultime',                           5
) v
JOIN `etudiants` e ON e.`email` = v.`email`
JOIN `jeux` j ON j.`nom_jeu` = v.`jeu`
LEFT JOIN `scores_jeux` s ON s.`id_etudiant` = e.`id_etudiant` AND s.`id_jeu` = j.`id_jeu`
WHERE @demo AND s.`id_score` IS NULL;


-- ============================================================
-- 8. COMPTE MYSQL À DROITS MINIMAUX (facultatif, au lieu de root)
--
--    1. Remplacer A_REMPLACER par un mot de passe long et aléatoire.
--    2. Retirer les « -- » des deux lignes et les exécuter en root.
--       Ne pas enregistrer ce mot de passe ici : ce fichier est dans Git.
--    3. Reporter le même mot de passe dans includes/config.local.php.
-- ============================================================
-- CREATE USER IF NOT EXISTS 'hackathon_app'@'localhost' IDENTIFIED BY 'A_REMPLACER';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON `hackathon_uiya_l1`.* TO 'hackathon_app'@'localhost';


-- ============================================================
--  Terminé. Vérification rapide :
--    SELECT nom_jeu, points_max, tentatives_max FROM jeux;
--    SELECT * FROM tableau_score;
-- ============================================================
SELECT 'Base hackathon_uiya_l1 prête : 15 jeux (5 par filière : IGL, Agro, Mine).' AS `Installation`;
