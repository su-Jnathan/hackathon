-- ============================================================
--  HACKATHON UIYA — Base du quiz « VRAI ou FAUX »
--
--  Installation complète, à exécuter UNE FOIS :
--    mysql -u root < database.sql
--
--  Le script crée la base `hackathon_uiya_l1`, les tables existantes
--  du hackathon (etudiants, jeux, scores_jeux), les tables du quiz,
--  le jeu « Vrai ou Faux » et ses 15 questions.
--
--  Il ne supprime aucune donnée : toutes les créations sont
--  conditionnelles (IF NOT EXISTS / WHERE NOT EXISTS).
-- ============================================================

SET NAMES utf8mb4;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE DATABASE IF NOT EXISTS `hackathon_uiya_l1`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hackathon_uiya_l1`;

-- ------------------------------------------------------------
-- 1. Tables existantes du hackathon
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `etudiants` (
  `id_etudiant` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenoms` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filiere` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut_competition` enum('En competition','Qualifie Finale','Elimine') COLLATE utf8mb4_unicode_ci DEFAULT 'En competition',
  `date_inscription` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_etudiant`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jeux` (
  `id_jeu` int(11) NOT NULL AUTO_INCREMENT,
  `nom_jeu` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `concepteur` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `points_max` int(11) NOT NULL,
  `phase` enum('Qualifications','Finale') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Qualifications',
  PRIMARY KEY (`id_jeu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scores_jeux` (
  `id_score` int(11) NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(11) NOT NULL,
  `id_jeu` int(11) DEFAULT NULL,
  `id_partie` int(11) UNSIGNED DEFAULT NULL,
  `points_obtenus` int(11) NOT NULL DEFAULT '0',
  `score_dix` decimal(3,1) NOT NULL DEFAULT 0.0,
  `bonnes_reponses` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `temps_total_ms` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_score`),
  UNIQUE KEY `uniq_id_partie` (`id_partie`),
  KEY `id_etudiant` (`id_etudiant`),
  KEY `id_jeu` (`id_jeu`),
  CONSTRAINT `scores_jeux_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`),
  CONSTRAINT `scores_jeux_ibfk_2` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si la base existait déjà avec l'ancienne table `scores_jeux`,
-- on ajoute uniquement les colonnes manquantes (aucune donnée perdue).
DROP PROCEDURE IF EXISTS `quiz_maj_scores_jeux`;
DELIMITER $$
CREATE PROCEDURE `quiz_maj_scores_jeux`()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'id_partie'
  ) THEN
    ALTER TABLE `scores_jeux`
      ADD COLUMN `id_partie` int(11) UNSIGNED DEFAULT NULL AFTER `id_jeu`;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'score_dix'
  ) THEN
    ALTER TABLE `scores_jeux`
      ADD COLUMN `score_dix` decimal(3,1) NOT NULL DEFAULT 0.0 AFTER `points_obtenus`;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'bonnes_reponses'
  ) THEN
    ALTER TABLE `scores_jeux`
      ADD COLUMN `bonnes_reponses` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 AFTER `score_dix`;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND COLUMN_NAME = 'temps_total_ms'
  ) THEN
    ALTER TABLE `scores_jeux`
      ADD COLUMN `temps_total_ms` int(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `bonnes_reponses`;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scores_jeux' AND INDEX_NAME = 'uniq_id_partie'
  ) THEN
    ALTER TABLE `scores_jeux`
      ADD UNIQUE KEY `uniq_id_partie` (`id_partie`);
  END IF;
END$$
DELIMITER ;
CALL `quiz_maj_scores_jeux`();
DROP PROCEDURE IF EXISTS `quiz_maj_scores_jeux`;

-- ------------------------------------------------------------
-- 2. Tables du quiz
-- ------------------------------------------------------------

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

-- ------------------------------------------------------------
-- 3. Le jeu dans la table `jeux`
-- ------------------------------------------------------------

INSERT INTO `jeux` (`nom_jeu`, `description`, `concepteur`, `points_max`, `phase`)
SELECT
  'Vrai ou Faux — Culture informatique',
  '15 affirmations sur l''informatique, 20 secondes par question, un score sur 10.',
  'DevSquad',
  10,
  'Qualifications'
WHERE NOT EXISTS (
  SELECT 1 FROM `jeux` WHERE `nom_jeu` = 'Vrai ou Faux — Culture informatique'
);

SET @id_jeu_quiz = (
  SELECT `id_jeu` FROM `jeux`
  WHERE `nom_jeu` = 'Vrai ou Faux — Culture informatique'
  LIMIT 1
);

-- ------------------------------------------------------------
-- 4. Les 15 questions (5 faciles, 6 moyennes, 4 difficiles)
--    VRAI = 1, FAUX = 0
-- ------------------------------------------------------------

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
