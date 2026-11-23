-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : mer. 18 nov. 2026 à 10:54
-- Version du serveur : 5.7.40
-- Version de PHP : 8.0.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `uiya_hackaton`
--

-- --------------------------------------------------------

--
-- Structure de la table `etudiants`
--

DROP TABLE IF EXISTS `etudiants`;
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

-- --------------------------------------------------------

--
-- Structure de la table `jeux`
--

DROP TABLE IF EXISTS `jeux`;
CREATE TABLE IF NOT EXISTS `jeux` (
  `id_jeu` int(11) NOT NULL AUTO_INCREMENT,
  `nom_jeu` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `concepteur` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `points_max` int(11) NOT NULL,
  `phase` enum('Qualifications','Finale') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Qualifications',
  `tentatives_max` int(11) DEFAULT NULL COMMENT 'ajout : nombre maximal de tentatives par jeu (NULL = illimité)',
  PRIMARY KEY (`id_jeu`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `jeux`
--

INSERT INTO `jeux` (`id_jeu`, `nom_jeu`, `description`, `concepteur`, `points_max`, `phase`, `tentatives_max`) VALUES
(1, 'code_challenge', '10 questions d''algorithmique à trous en pseudocode, 30 secondes par question', 'paul', 10, 'Qualifications', 1);

-- --------------------------------------------------------

--
-- Structure de la table `scores_jeux`
--

DROP TABLE IF EXISTS `scores_jeux`;
CREATE TABLE IF NOT EXISTS `scores_jeux` (
  `id_score` int(11) NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(11) NOT NULL,
  `id_jeu` int(11) DEFAULT NULL,
  `points_obtenus` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_score`),
  KEY `id_etudiant` (`id_etudiant`),
  KEY `id_jeu` (`id_jeu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `scores_jeux`
--
ALTER TABLE `scores_jeux`
  ADD CONSTRAINT `scores_jeux_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`),
  ADD CONSTRAINT `scores_jeux_ibfk_2` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE;
COMMIT;


-- ============================================================
-- AJOUTS POUR « code_challenge » (Code Challenge Evolution)
-- Modifications des tables de l'équipe : colonne jeux.tentatives_max (ci-dessus) et déclencheur sur scores_jeux.
-- Tout le reste : tables préfixées cc_, sans toucher aux données de l'équipe.
-- ============================================================

-- 3) Garde-fou en base : refuse un score de trop, seulement pour les jeux qui ont une limite.
DROP TRIGGER IF EXISTS `trg_scores_tentatives`;
DELIMITER $$
CREATE TRIGGER `trg_scores_tentatives` BEFORE INSERT ON `scores_jeux`
FOR EACH ROW
BEGIN
  DECLARE max_t INT;
  DECLARE deja INT;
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

-- 4) Tables propres au jeu.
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
  KEY `idx_rang` (`rang`)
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
  CONSTRAINT `fk_cc_tent_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`)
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

-- 5) Classement du jeu avec départage : score, puis bonnes réponses Q8-10, puis temps sur les bonnes réponses.
CREATE OR REPLACE VIEW `cc_classement` AS
SELECT e.`id_etudiant`, e.`nom`, e.`prenoms`, t.`score`, t.`bonnes_8_10`, t.`temps_bonnes`, t.`temps_total`, t.`statut`
FROM `cc_tentatives` t
JOIN `etudiants` e ON e.`id_etudiant` = t.`id_etudiant`
WHERE t.`statut` <> 'en_cours'
ORDER BY t.`score` DESC, t.`bonnes_8_10` DESC, t.`temps_bonnes` ASC;

-- Rappel (côté PHP, fin de l'épreuve) : dans une même transaction, mettre à jour cc_tentatives
-- puis INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus) avec le score sur 10.

-- 6) Fenêtre d'ouverture et de fermeture de l'épreuve (heures de la base, UTC = Côte d'Ivoire).
--    Valeurs d'exemple à adapter : ouverture = lancement du hackathon, fermeture = 1 h plus tard.
CREATE TABLE IF NOT EXISTS `cc_config` (
  `id` TINYINT NOT NULL,
  `ouverture` DATETIME NOT NULL,
  `fermeture` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `cc_config` (`id`, `ouverture`, `fermeture`) VALUES (1, '2026-11-21 09:30:00', '2026-11-21 10:30:00')
  ON DUPLICATE KEY UPDATE `ouverture` = VALUES(`ouverture`), `fermeture` = VALUES(`fermeture`);

-- 7) Les 10 questions du jeu (statut valide)
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (1, 'Complétez pour afficher 15.', 'somme = 0
Pour i de 1 à 5
  somme = somme + {1}
FinPour
Afficher somme', 1, 30, '[["i"]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (2, 'Affichez « Majeur » si age vaut 18 ou plus.', 'age = 20
Si age {1} 18 Alors
  Afficher "Majeur"
FinSi', 1, 30, '[[">="]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (3, 'Comptez les nombres pairs de 1 à 10 : doit afficher 5.', 'c = 0
Pour i de 1 à 10
  Si i MOD 2 = {1} Alors
    c = c + 1
  FinSi
FinPour
Afficher c', 1, 30, '[["0"]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (4, 'Calculez 5 ! : doit afficher 120.', 'f = {1}
Pour i de 1 à {2}
  f = f * i
FinPour
Afficher f', 2, 30, '[["1"],["5"]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (5, 'Affichez le maximum du tableau : doit afficher 9.', 'T = [4, 9, 2, 7]
max = T[1]
Pour i de 2 à 4
  Si T[i] {1} max Alors max = {2}
FinPour
Afficher max', 2, 30, '[[">"],["T[i]"]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (6, 'Comptez les divisions par 3 jusqu''à atteindre 1 : doit afficher 4.', 'n = 81
k = 0
Tant que n {1} 1
  n = n / {2}
  k = k + 1
FinTantQue
Afficher k', 2, 30, '[[">"],["3"]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (7, 'Somme des éléments pairs du tableau : doit afficher 16.', 'T = [3, 8, 5, 6, 2]
s = {1}
Pour i de 1 à {2}
  Si T[i] MOD 2 = {3} Alors
    s = s + T[i]
  FinSi
FinPour
Afficher s', 3, 30, '[["0"],["5"],["0"]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (8, 'Plus petit n tel que 2^n dépasse 100 : doit afficher 7.', 'p = 1
n = 0
Tant que p {1} 100
  p = p * {2}
  n = n + {3}
FinTantQue
Afficher n', 3, 30, '[["<=","<"],["2"],["1"]]', 'valide');
INSERT INTO cc_questions (rang, consigne, code, nb_trous, temps_s, reponses, statut) VALUES (9, 'Inversez le tableau : T doit devenir [5, 4, 3, 2, 1].', 'T = [1, 2, 3, 4, 5]
n = 5
Pour i de 1 à n {1} 2
  j = n - i + {2}
  tmp = {3}
  T[i] = T[j]
  T[j] = {4}
FinPour', 4, 30, '[["DIV"],["1"],["T[i]"],["tmp"]]', 'valide');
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
Afficher total / {5}', 5, 30, '[["0"],[">="],["1"],["note"],["3"]]', 'valide');

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
