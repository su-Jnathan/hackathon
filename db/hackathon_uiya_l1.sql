-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 26 nov. 2026 à 10:58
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
-- Base de données : `hackathon_uiya_l1`
--

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `cc_classement`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `cc_classement`;
CREATE TABLE IF NOT EXISTS `cc_classement` (
`id_etudiant` int(11)
,`nom` varchar(50)
,`prenoms` varchar(100)
,`score` tinyint(4)
,`bonnes_8_10` tinyint(4)
,`temps_bonnes` decimal(6,1)
,`temps_total` decimal(6,1)
,`statut` enum('en_cours','termine','suspect','a_verifier')
);

-- --------------------------------------------------------

--
-- Structure de la table `cc_config`
--

DROP TABLE IF EXISTS `cc_config`;
CREATE TABLE IF NOT EXISTS `cc_config` (
  `id` tinyint(4) NOT NULL,
  `ouverture` datetime NOT NULL,
  `fermeture` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `cc_config`
--

INSERT INTO `cc_config` (`id`, `ouverture`, `fermeture`) VALUES
(1, '2026-11-01 00:00:00', '2026-12-31 23:59:59');

-- --------------------------------------------------------

--
-- Structure de la table `cc_evenements`
--

DROP TABLE IF EXISTS `cc_evenements`;
CREATE TABLE IF NOT EXISTS `cc_evenements` (
  `id_evenement` int(11) NOT NULL AUTO_INCREMENT,
  `id_tentative` int(11) NOT NULL,
  `type_evenement` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ex. sortie_page',
  `question` tinyint(4) DEFAULT NULL,
  `rang` tinyint(4) DEFAULT NULL COMMENT '1re, 2e, 3e sortie',
  `absence_s` decimal(6,1) DEFAULT NULL,
  `cree_le` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_evenement`),
  KEY `idx_cc_evt_tentative` (`id_tentative`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cc_questions`
--

DROP TABLE IF EXISTS `cc_questions`;
CREATE TABLE IF NOT EXISTS `cc_questions` (
  `id_question` int(11) NOT NULL AUTO_INCREMENT,
  `rang` tinyint(4) NOT NULL COMMENT 'position dans l''épreuve, 1 à 10',
  `consigne` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'lignes de pseudocode, trous notés {1}, {2}…',
  `nb_trous` tinyint(4) NOT NULL,
  `temps_s` smallint(6) NOT NULL,
  `reponses` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'JSON : réponses acceptées par trou, ex. [["i"],[">="]]',
  `statut` enum('en_attente','valide') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente' COMMENT 'validation par un administrateur',
  PRIMARY KEY (`id_question`),
  UNIQUE KEY `uq_cc_rang` (`rang`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `cc_questions`
--

INSERT INTO `cc_questions` (`id_question`, `rang`, `consigne`, `code`, `nb_trous`, `temps_s`, `reponses`, `statut`) VALUES
(1, 1, 'Complétez pour afficher 15.', 'somme = 0\nPour i de 1 à 5\n  somme = somme + {1}\nFinPour\nAfficher somme', 1, 30, '[[\"i\"]]', 'valide'),
(2, 2, 'Affichez « Majeur » si age vaut 18 ou plus.', 'age = 20\nSi age {1} 18 Alors\n  Afficher \"Majeur\"\nFinSi', 1, 30, '[[\">=\"]]', 'valide'),
(3, 3, 'Comptez les nombres pairs de 1 à 10 : doit afficher 5.', 'c = 0\nPour i de 1 à 10\n  Si i MOD 2 = {1} Alors\n    c = c + 1\n  FinSi\nFinPour\nAfficher c', 1, 30, '[[\"0\"]]', 'valide'),
(4, 4, 'Calculez 5 ! : doit afficher 120.', 'f = {1}\nPour i de 1 à {2}\n  f = f * i\nFinPour\nAfficher f', 2, 30, '[[\"1\"],[\"5\"]]', 'valide'),
(5, 5, 'Affichez le maximum du tableau : doit afficher 9.', 'T = [4, 9, 2, 7]\nmax = T[1]\nPour i de 2 à 4\n  Si T[i] {1} max Alors max = {2}\nFinPour\nAfficher max', 2, 30, '[[\">\"],[\"T[i]\"]]', 'valide'),
(6, 6, 'Comptez les divisions par 3 jusqu\'à atteindre 1 : doit afficher 4.', 'n = 81\nk = 0\nTant que n {1} 1\n  n = n / {2}\n  k = k + 1\nFinTantQue\nAfficher k', 2, 30, '[[\">\"],[\"3\"]]', 'valide'),
(7, 7, 'Somme des éléments pairs du tableau : doit afficher 16.', 'T = [3, 8, 5, 6, 2]\ns = {1}\nPour i de 1 à {2}\n  Si T[i] MOD 2 = {3} Alors\n    s = s + T[i]\n  FinSi\nFinPour\nAfficher s', 3, 30, '[[\"0\"],[\"5\"],[\"0\"]]', 'valide'),
(8, 8, 'Plus petit n tel que 2^n dépasse 100 : doit afficher 7.', 'p = 1\nn = 0\nTant que p {1} 100\n  p = p * {2}\n  n = n + {3}\nFinTantQue\nAfficher n', 3, 30, '[[\"<=\",\"<\"],[\"2\"],[\"1\"]]', 'valide'),
(9, 9, 'Inversez le tableau : T doit devenir [5, 4, 3, 2, 1].', 'T = [1, 2, 3, 4, 5]\nn = 5\nPour i de 1 à n {1} 2\n  j = n - i + {2}\n  tmp = {3}\n  T[i] = T[j]\n  T[j] = {4}\nFinPour', 4, 30, '[[\"DIV\"],[\"1\"],[\"T[i]\"],[\"tmp\"]]', 'valide'),
(10, 10, 'nb = nombre d\'admis (note ≥ 10) ; affichez la moyenne des 3 notes.', 'Enregistrement Etudiant : nom, note\nE = [Etudiant(\"Ali\", 12), Etudiant(\"Awa\", 16), Etudiant(\"Kofi\", 9)]\ntotal = 0\nnb = {1}\nPour i de 1 à 3\n  Si E[i].note {2} 10 Alors\n    nb = nb + {3}\n  FinSi\n  total = total + E[i].{4}\nFinPour\nAfficher total / {5}', 5, 30, '[[\"0\"],[\">=\"],[\"1\"],[\"note\"],[\"3\"]]', 'valide');

-- --------------------------------------------------------

--
-- Structure de la table `cc_reponses`
--

DROP TABLE IF EXISTS `cc_reponses`;
CREATE TABLE IF NOT EXISTS `cc_reponses` (
  `id_reponse` int(11) NOT NULL AUTO_INCREMENT,
  `id_tentative` int(11) NOT NULL,
  `id_question` int(11) NOT NULL,
  `saisies` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'valeurs saisies, séparées par |',
  `correcte` tinyint(1) NOT NULL DEFAULT '0',
  `temps_s` decimal(5,2) NOT NULL,
  PRIMARY KEY (`id_reponse`),
  UNIQUE KEY `uq_cc_reponse` (`id_tentative`,`id_question`),
  KEY `fk_cc_rep_question` (`id_question`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `cc_reponses`
--

INSERT INTO `cc_reponses` (`id_reponse`, `id_tentative`, `id_question`, `saisies`, `correcte`, `temps_s`) VALUES
(1, 7, 1, 'i', 1, '21.26'),
(2, 7, 2, '>', 0, '13.61'),
(3, 7, 3, '', 0, '30.00'),
(4, 7, 4, '|', 0, '30.00'),
(5, 7, 5, '|', 0, '3.55'),
(6, 7, 6, '|', 0, '0.45'),
(7, 7, 7, '||', 0, '2.22'),
(8, 7, 8, '||', 0, '0.18'),
(9, 7, 9, '|||', 0, '0.17'),
(10, 7, 10, '||||', 0, '1.01');

-- --------------------------------------------------------

--
-- Structure de la table `cc_tentatives`
--

DROP TABLE IF EXISTS `cc_tentatives`;
CREATE TABLE IF NOT EXISTS `cc_tentatives` (
  `id_tentative` int(11) NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(11) NOT NULL,
  `debut` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fin` datetime DEFAULT NULL,
  `question_courante` tinyint(4) NOT NULL DEFAULT '1',
  `debut_question` datetime(3) DEFAULT NULL COMMENT 'heure serveur d''envoi de la question, pour contrôler le chrono',
  `score` tinyint(4) DEFAULT NULL,
  `bonnes_8_10` tinyint(4) DEFAULT NULL COMMENT 'départage : bonnes réponses aux questions 8 à 10',
  `temps_bonnes` decimal(6,1) DEFAULT NULL COMMENT 'départage : temps cumulé sur les bonnes réponses (s)',
  `temps_total` decimal(6,1) DEFAULT NULL,
  `statut` enum('en_cours','termine','suspect','a_verifier') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_cours',
  PRIMARY KEY (`id_tentative`),
  UNIQUE KEY `uq_cc_etudiant` (`id_etudiant`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `cc_tentatives`
--

INSERT INTO `cc_tentatives` (`id_tentative`, `id_etudiant`, `debut`, `fin`, `question_courante`, `debut_question`, `score`, `bonnes_8_10`, `temps_bonnes`, `temps_total`, `statut`) VALUES
(7, 2, '2026-11-23 13:19:10', '2026-11-23 13:21:01', 11, NULL, 1, 0, '21.3', '102.5', 'termine');

-- --------------------------------------------------------

--
-- Structure de la table `etudiants`
--

DROP TABLE IF EXISTS `etudiants`;
CREATE TABLE IF NOT EXISTS `etudiants` (
  `id_etudiant` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenoms` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pseudo` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'Empreinte password_hash(), jamais le mot de passe en clair',
  `filiere` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('joueur','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'joueur',
  `statut_competition` enum('En competition','Qualifie Finale','Elimine') COLLATE utf8mb4_unicode_ci DEFAULT 'En competition',
  `banni` tinyint(1) NOT NULL DEFAULT '0',
  `banni_le` datetime DEFAULT NULL,
  `date_inscription` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `derniere_activite` datetime DEFAULT NULL,
  PRIMARY KEY (`id_etudiant`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uq_pseudo` (`pseudo`),
  KEY `idx_activite` (`derniere_activite`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `etudiants`
--

INSERT INTO `etudiants` (`id_etudiant`, `nom`, `prenoms`, `pseudo`, `avatar`, `email`, `mot_de_passe`, `filiere`, `role`, `statut_competition`, `banni`, `banni_le`, `date_inscription`, `derniere_activite`) VALUES
(2, 'sidibé', 'Jonathan', 'le codeur', 'assets/avatars/954d6b2f3a1c59c5.jpg', 'jonathanyakro@icloud.com', '$2y$10$N9qA5ajOd.AZ5MT/IQTRxOSDxaD8Rn59eBekL.CG0JwrR44KmnVAO', 'Génie Logiciel (IGL)', 'joueur', 'En competition', 0, NULL, '2026-11-23 10:43:37', '2026-11-24 11:06:14'),
(21, 'Koné', 'Awa', 'NightFox', NULL, 'awa.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Logiciel (IGL)', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-24 10:06:52'),
(22, 'Kouamé', 'Yao', 'Zephyr', NULL, 'yao.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Cybersécurité', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 11:13:45'),
(23, 'Diallo', 'Fatou', 'BitStorm', NULL, 'fatou.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Data Science & IA', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 11:13:45'),
(24, 'Lahoban', 'Jean', 'Kernel', NULL, 'jean.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Réseaux et Télécommunications', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 11:13:45'),
(25, 'Traoré', 'Samir', 'Vortex', NULL, 'samir.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Informatique', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 11:13:45'),
(26, 'Aka', 'Othniel', 'Phénix', NULL, 'othniel.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Logiciel (IGL)', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 11:13:45'),
(27, 'Yéo', 'Paul', 'NullPtr', NULL, 'paul.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Cybersécurité', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 11:13:45'),
(28, 'Bamba', 'Aminata', 'Sigma', NULL, 'aminata.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Data Science & IA', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 10:13:45'),
(29, 'Mensah', 'Kofi', 'Daemon', NULL, 'kofi.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Réseaux et Télécommunications', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 10:13:45'),
(30, 'Cissé', 'Mariam', 'RootKid', NULL, 'mariam.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Informatique', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-23 10:13:45'),
(31, 'Gbagbo', 'Serge', 'Glitch', NULL, 'serge.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Logiciel (IGL)', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-24 09:00:54'),
(32, 'Ouattara', 'Ines', 'Overflow', NULL, 'ines.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Cybersécurité', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-24 10:21:22'),
(33, 'Sanogo', 'Ismaël', 'ByteMe', NULL, 'ismael.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Data Science & IA', 'joueur', 'En competition', 0, NULL, '2026-11-23 11:13:45', '2026-11-24 09:16:23');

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
  `tentatives_max` int(11) DEFAULT NULL COMMENT 'Nombre maximal de tentatives par étudiant (NULL = illimité)',
  `chemin` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Dossier du jeu, relatif à la racine du site',
  PRIMARY KEY (`id_jeu`),
  UNIQUE KEY `uq_nom_jeu` (`nom_jeu`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `jeux`
--

INSERT INTO `jeux` (`id_jeu`, `nom_jeu`, `description`, `concepteur`, `points_max`, `phase`, `tentatives_max`, `chemin`) VALUES
(1, 'Vrai ou Faux — Culture informatique', '15 affirmations sur l\'informatique, 10 secondes par question, un score sur 10.', 'Othniel', 10, 'Qualifications', 1, 'jeux/vrai-ou-faux/'),
(2, 'code_challenge', '10 questions d\'algorithmique à trous en pseudocode, 30 secondes par question.', 'Paul', 10, 'Qualifications', 1, 'jeux/code-challenge/'),
(3, 'QCM Ultime', '10 questions d\'informatique, 7 secondes chacune, sans retour en arrière.', 'Samir', 10, 'Qualifications', 1, 'jeux/qcm-ultime/'),
(4, 'Chasseur de bugs C', 'Trouver l\'erreur de compilation dans 10 bouts de code C, 3 vies, 25 secondes par code.', 'Jean Lahoban', 10, 'Qualifications', 1, 'jeux/chasseur-bugs-c/');

-- --------------------------------------------------------

--
-- Structure de la table `quiz_parties`
--

DROP TABLE IF EXISTS `quiz_parties`;
CREATE TABLE IF NOT EXISTS `quiz_parties` (
  `id_partie` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `token` char(64) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Jeton secret de la partie (jamais réutilisé)',
  `id_etudiant` int(11) NOT NULL,
  `id_jeu` int(11) NOT NULL,
  `ordre_questions` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Tableau JSON des id_question dans l''ordre de la partie',
  `index_courant` tinyint(3) UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Index de la question en cours (0 à 14)',
  `question_debut_ms` bigint(20) UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Horodatage serveur (ms) du début de la question',
  `statut` enum('en_cours','terminee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_cours',
  `date_debut` datetime NOT NULL,
  `date_fin` datetime DEFAULT NULL,
  PRIMARY KEY (`id_partie`),
  UNIQUE KEY `uniq_token` (`token`),
  KEY `idx_etudiant` (`id_etudiant`),
  KEY `idx_jeu_statut` (`id_jeu`,`statut`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `quiz_parties`
--

INSERT INTO `quiz_parties` (`id_partie`, `token`, `id_etudiant`, `id_jeu`, `ordre_questions`, `index_courant`, `question_debut_ms`, `statut`, `date_debut`, `date_fin`) VALUES
(2, '73491058f7d19f364e82c40d538b3d8e1b7c34d38f1329bbb6fc6fd8509dc305', 2, 1, '[1,2,5,4,3,6,9,10,7,11,8,12,15,14,13]', 15, 0, 'terminee', '2026-11-23 10:45:36', '2026-11-23 10:46:11');

-- --------------------------------------------------------

--
-- Structure de la table `quiz_questions`
--

DROP TABLE IF EXISTS `quiz_questions`;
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
  KEY `idx_jeu_difficulte` (`id_jeu`,`difficulte`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `quiz_questions`
--

INSERT INTO `quiz_questions` (`id_question`, `code`, `id_jeu`, `enonce`, `reponse`, `explication`, `difficulte`, `theme`) VALUES
(1, 'html_structure', 1, 'HTML sert à structurer le contenu d\'une page web.', 1, 'HTML décrit la structure et le sens du contenu (titres, paragraphes, liens) ; CSS gère la présentation.', 'facile', 'Web'),
(2, 'octet_8_bits', 1, 'Un octet correspond à 8 bits.', 1, 'Un octet (byte) regroupe 8 bits, soit 256 valeurs possibles.', 'facile', 'Matériel'),
(3, 'js_egal_comparaison', 1, 'En JavaScript, le signe = sert à comparer deux valeurs.', 0, 'Le signe = est l\'opérateur d\'affectation ; pour comparer, on utilise == ou, de préférence, ===.', 'facile', 'Programmation'),
(4, 'index_html_accueil', 1, 'Le fichier index.html est généralement la page d\'accueil d\'un site web.', 1, 'Les serveurs web renvoient souvent index.html lorsqu\'aucun fichier précis n\'est demandé.', 'facile', 'Web'),
(5, 'ssd_plateaux', 1, 'Un SSD contient des plateaux magnétiques qui tournent, comme un disque dur classique.', 0, 'Un SSD stocke les données dans de la mémoire flash, sans pièce mobile ; les plateaux concernent les disques durs (HDD).', 'facile', 'Matériel'),
(6, 'sql_delete_all', 1, 'En SQL, une commande DELETE FROM sans clause WHERE supprime toutes les lignes de la table.', 1, 'Sans WHERE, la suppression s\'applique à toutes les lignes. D\'où l\'importance de tester la clause avant d\'exécuter.', 'moyen', 'Bases de données'),
(7, 'http_sans_etat', 1, 'HTTP est un protocole sans état : par défaut, il ne mémorise pas les requêtes précédentes.', 1, 'Chaque requête HTTP est indépendante ; les sessions et les cookies servent à conserver un état côté serveur ou client.', 'moyen', 'Réseaux'),
(8, 'linux_chmod_x', 1, 'Sous Linux, la commande chmod +x script.sh rend le fichier exécutable.', 1, 'chmod +x ajoute le droit d\'exécution au fichier, ce qui permet de le lancer comme un programme.', 'moyen', 'Systèmes & Linux'),
(9, 'git_commit_auto', 1, 'Git enregistre automatiquement chaque modification dans un commit, sans commande de votre part.', 0, 'Il faut ajouter les fichiers (git add) puis créer le commit (git commit) : rien n\'est enregistré automatiquement.', 'moyen', 'Git & outils'),
(10, 'sql_pk_null', 1, 'Une clé primaire peut contenir la valeur NULL.', 0, 'Une clé primaire est obligatoirement unique et non nulle : elle identifie chaque ligne de façon certaine.', 'moyen', 'Bases de données'),
(11, 'intel_4004', 1, 'Le premier microprocesseur commercial, l\'Intel 4004, a été lancé en 1971.', 1, 'L\'Intel 4004, conçu à l\'origine pour une calculatrice, a marqué le début de l\'informatique sur puce.', 'moyen', 'Culture informatique'),
(12, 'python_liste_immuable', 1, 'En Python, une liste est immuable : on ne peut pas la modifier après sa création.', 0, 'Une liste Python est modifiable (mutable) ; ce sont les tuples qui sont immuables.', 'difficile', 'Programmation'),
(13, 'bst_log_n', 1, 'Dans un arbre binaire de recherche équilibré, la recherche s\'effectue en O(log n) en moyenne.', 1, 'À chaque comparaison, on écarte la moitié des éléments, ce qui donne une complexité logarithmique.', 'difficile', 'Algorithmique'),
(14, 'hash_reversible', 1, 'Le hachage cryptographique est réversible : on peut retrouver le message d\'origine à partir de son empreinte.', 0, 'Une fonction de hachage est à sens unique : on peut vérifier une empreinte, mais pas reconstruire le message.', 'difficile', 'Sécurité'),
(15, 'udp_ordre', 1, 'Le protocole UDP garantit que les paquets arrivent dans l\'ordre d\'envoi.', 0, 'UDP ne garantit ni la livraison ni l\'ordre ; TCP s\'en charge, au prix d\'un contrôle plus lourd.', 'difficile', 'Réseaux');

-- --------------------------------------------------------

--
-- Structure de la table `quiz_reponses`
--

DROP TABLE IF EXISTS `quiz_reponses`;
CREATE TABLE IF NOT EXISTS `quiz_reponses` (
  `id_reponse` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_partie` int(11) UNSIGNED NOT NULL,
  `id_question` int(11) UNSIGNED NOT NULL,
  `reponse_joueur` tinyint(1) DEFAULT NULL COMMENT '1 = VRAI, 0 = FAUX, NULL = temps écoulé',
  `est_correcte` tinyint(1) NOT NULL DEFAULT '0',
  `temps_reponse_ms` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `date_reponse` datetime NOT NULL,
  PRIMARY KEY (`id_reponse`),
  UNIQUE KEY `uniq_partie_question` (`id_partie`,`id_question`),
  KEY `idx_question` (`id_question`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `quiz_reponses`
--

INSERT INTO `quiz_reponses` (`id_reponse`, `id_partie`, `id_question`, `reponse_joueur`, `est_correcte`, `temps_reponse_ms`, `date_reponse`) VALUES
(16, 2, 1, 1, 1, 3930, '2026-11-23 10:45:40'),
(17, 2, 2, 1, 1, 2985, '2026-11-23 10:45:46'),
(18, 2, 5, 1, 0, 2568, '2026-11-23 10:45:49'),
(19, 2, 4, 1, 1, 948, '2026-11-23 10:45:51'),
(20, 2, 3, 1, 0, 576, '2026-11-23 10:45:53'),
(21, 2, 6, 1, 1, 638, '2026-11-23 10:45:54'),
(22, 2, 9, 1, 0, 1324, '2026-11-23 10:45:57'),
(23, 2, 10, 1, 0, 514, '2026-11-23 10:45:58'),
(24, 2, 7, 1, 1, 694, '2026-11-23 10:46:00'),
(25, 2, 11, 1, 1, 786, '2026-11-23 10:46:02'),
(26, 2, 8, 1, 1, 745, '2026-11-23 10:46:04'),
(27, 2, 12, 1, 0, 560, '2026-11-23 10:46:06'),
(28, 2, 15, 1, 0, 584, '2026-11-23 10:46:07'),
(29, 2, 14, 1, 0, 748, '2026-11-23 10:46:09'),
(30, 2, 13, 1, 1, 860, '2026-11-23 10:46:11');

-- --------------------------------------------------------

--
-- Structure de la table `scores_jeux`
--

DROP TABLE IF EXISTS `scores_jeux`;
CREATE TABLE IF NOT EXISTS `scores_jeux` (
  `id_score` int(11) NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(11) NOT NULL,
  `id_jeu` int(11) DEFAULT NULL,
  `id_partie` int(11) UNSIGNED DEFAULT NULL,
  `points_obtenus` int(11) NOT NULL DEFAULT '0',
  `score_dix` decimal(3,1) NOT NULL DEFAULT '0.0',
  `bonnes_reponses` tinyint(3) UNSIGNED NOT NULL DEFAULT '0',
  `temps_total_ms` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `date_enregistrement` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_score`),
  UNIQUE KEY `uq_etudiant_jeu` (`id_etudiant`,`id_jeu`),
  UNIQUE KEY `uniq_id_partie` (`id_partie`),
  KEY `id_jeu` (`id_jeu`)
) ENGINE=InnoDB AUTO_INCREMENT=194 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `scores_jeux`
--

INSERT INTO `scores_jeux` (`id_score`, `id_etudiant`, `id_jeu`, `id_partie`, `points_obtenus`, `score_dix`, `bonnes_reponses`, `temps_total_ms`, `date_enregistrement`) VALUES
(4, 2, 1, 2, 5, '5.3', 8, 18460, '2026-11-23 10:46:11'),
(59, 21, 1, NULL, 10, '0.0', 0, 0, '2026-11-23 11:13:45'),
(60, 21, 2, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(61, 21, 3, NULL, 10, '0.0', 0, 0, '2026-11-23 11:13:45'),
(62, 21, 4, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(63, 22, 1, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(64, 22, 2, NULL, 10, '0.0', 0, 0, '2026-11-23 11:13:45'),
(65, 22, 3, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(66, 22, 4, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(67, 23, 1, NULL, 10, '0.0', 0, 0, '2026-11-23 11:13:45'),
(68, 23, 2, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(69, 23, 3, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(70, 23, 4, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(71, 24, 1, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(72, 24, 2, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(73, 24, 3, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(74, 24, 4, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(75, 25, 1, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(76, 25, 2, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(77, 25, 3, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(78, 25, 4, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(79, 26, 1, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(80, 26, 2, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(81, 26, 3, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(82, 26, 4, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(83, 27, 1, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(84, 27, 2, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(85, 27, 3, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(86, 27, 4, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(87, 28, 1, NULL, 9, '0.0', 0, 0, '2026-11-23 11:13:45'),
(88, 28, 2, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(89, 28, 3, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(90, 28, 4, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(91, 29, 1, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(92, 29, 2, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(93, 29, 3, NULL, 8, '0.0', 0, 0, '2026-11-23 11:13:45'),
(94, 29, 4, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(95, 30, 1, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(96, 30, 2, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(97, 30, 3, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(98, 30, 4, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(99, 31, 1, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(100, 31, 2, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(101, 31, 3, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(102, 31, 4, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(103, 32, 1, NULL, 5, '0.0', 0, 0, '2026-11-23 11:13:45'),
(104, 32, 2, NULL, 7, '0.0', 0, 0, '2026-11-23 11:13:45'),
(105, 32, 4, NULL, 6, '0.0', 0, 0, '2026-11-23 11:13:45'),
(106, 33, 1, NULL, 4, '0.0', 0, 0, '2026-11-23 11:13:45'),
(107, 33, 3, NULL, 5, '0.0', 0, 0, '2026-11-23 11:13:45'),
(139, 2, 2, NULL, 1, '0.0', 0, 0, '2026-11-23 13:21:01'),
(156, 2, 3, NULL, 0, '0.0', 0, 0, '2026-11-24 08:56:49'),
(193, 2, 4, NULL, 0, '0.0', 0, 0, '2026-11-24 11:02:44');

--
-- Déclencheurs `scores_jeux`
--
DROP TRIGGER IF EXISTS `trg_scores_tentatives`;
DELIMITER $$
CREATE TRIGGER `trg_scores_tentatives` BEFORE INSERT ON `scores_jeux` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `tableau_score`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `tableau_score`;
CREATE TABLE IF NOT EXISTS `tableau_score` (
`id_etudiant` int(11)
,`nom` varchar(50)
,`prenoms` varchar(100)
,`pseudo` varchar(30)
,`avatar` varchar(255)
,`candidat` varchar(151)
,`filiere` varchar(50)
,`statut_competition` enum('En competition','Qualifie Finale','Elimine')
,`derniere_activite` datetime
,`total_points` decimal(32,0)
,`jeux_joues` bigint(21)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `tableau_score_finale`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `tableau_score_finale`;
CREATE TABLE IF NOT EXISTS `tableau_score_finale` (
`id_etudiant` int(11)
,`nom` varchar(50)
,`prenoms` varchar(100)
,`avatar` varchar(255)
,`candidat` varchar(151)
,`filiere` varchar(50)
,`total_points` decimal(32,0)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `top_10_finalistes`
-- (Voir ci-dessous la vue réelle)
--
DROP VIEW IF EXISTS `top_10_finalistes`;
CREATE TABLE IF NOT EXISTS `top_10_finalistes` (
`id_etudiant` int(11)
,`nom` varchar(50)
,`prenoms` varchar(100)
,`pseudo` varchar(30)
,`avatar` varchar(255)
,`candidat` varchar(151)
,`filiere` varchar(50)
,`statut_competition` enum('En competition','Qualifie Finale','Elimine')
,`derniere_activite` datetime
,`total_points` decimal(32,0)
,`jeux_joues` bigint(21)
);

-- --------------------------------------------------------

--
-- Structure de la vue `cc_classement`
--
DROP TABLE IF EXISTS `cc_classement`;

DROP VIEW IF EXISTS `cc_classement`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `cc_classement`  AS SELECT `e`.`id_etudiant` AS `id_etudiant`, `e`.`nom` AS `nom`, `e`.`prenoms` AS `prenoms`, `t`.`score` AS `score`, `t`.`bonnes_8_10` AS `bonnes_8_10`, `t`.`temps_bonnes` AS `temps_bonnes`, `t`.`temps_total` AS `temps_total`, `t`.`statut` AS `statut` FROM (`cc_tentatives` `t` join `etudiants` `e` on((`e`.`id_etudiant` = `t`.`id_etudiant`))) WHERE (`t`.`statut` <> 'en_cours') ORDER BY `t`.`score` DESC, `t`.`bonnes_8_10` DESC, `t`.`temps_bonnes` ASC  ;

-- --------------------------------------------------------

--
-- Structure de la vue `tableau_score`
--
DROP TABLE IF EXISTS `tableau_score`;

DROP VIEW IF EXISTS `tableau_score`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `tableau_score`  AS SELECT `e`.`id_etudiant` AS `id_etudiant`, `e`.`nom` AS `nom`, `e`.`prenoms` AS `prenoms`, `e`.`pseudo` AS `pseudo`, `e`.`avatar` AS `avatar`, coalesce(nullif(`e`.`pseudo`,''),concat(`e`.`prenoms`,' ',`e`.`nom`)) AS `candidat`, `e`.`filiere` AS `filiere`, `e`.`statut_competition` AS `statut_competition`, `e`.`derniere_activite` AS `derniere_activite`, coalesce(sum(`s`.`points_obtenus`),0) AS `total_points`, count(`s`.`id_score`) AS `jeux_joues` FROM (`etudiants` `e` left join `scores_jeux` `s` on((`s`.`id_etudiant` = `e`.`id_etudiant`))) WHERE (`e`.`banni` = 0) GROUP BY `e`.`id_etudiant`, `e`.`nom`, `e`.`prenoms`, `e`.`pseudo`, `e`.`avatar`, `e`.`filiere`, `e`.`statut_competition`, `e`.`derniere_activite` ORDER BY `total_points` DESC, `jeux_joues` DESC, `candidat` ASC  ;

-- --------------------------------------------------------

--
-- Structure de la vue `tableau_score_finale`
--
DROP TABLE IF EXISTS `tableau_score_finale`;

DROP VIEW IF EXISTS `tableau_score_finale`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `tableau_score_finale`  AS SELECT `e`.`id_etudiant` AS `id_etudiant`, `e`.`nom` AS `nom`, `e`.`prenoms` AS `prenoms`, `e`.`avatar` AS `avatar`, coalesce(nullif(`e`.`pseudo`,''),concat(`e`.`prenoms`,' ',`e`.`nom`)) AS `candidat`, `e`.`filiere` AS `filiere`, coalesce(sum(`s`.`points_obtenus`),0) AS `total_points` FROM ((`etudiants` `e` join `scores_jeux` `s` on((`s`.`id_etudiant` = `e`.`id_etudiant`))) join `jeux` `j` on(((`j`.`id_jeu` = `s`.`id_jeu`) and (`j`.`phase` = 'Finale')))) GROUP BY `e`.`id_etudiant`, `e`.`nom`, `e`.`prenoms`, `e`.`pseudo`, `e`.`avatar`, `e`.`filiere` ORDER BY `total_points` DESC, `e`.`nom` ASC  ;

-- --------------------------------------------------------

--
-- Structure de la vue `top_10_finalistes`
--
DROP TABLE IF EXISTS `top_10_finalistes`;

DROP VIEW IF EXISTS `top_10_finalistes`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `top_10_finalistes`  AS SELECT `tableau_score`.`id_etudiant` AS `id_etudiant`, `tableau_score`.`nom` AS `nom`, `tableau_score`.`prenoms` AS `prenoms`, `tableau_score`.`pseudo` AS `pseudo`, `tableau_score`.`avatar` AS `avatar`, `tableau_score`.`candidat` AS `candidat`, `tableau_score`.`filiere` AS `filiere`, `tableau_score`.`statut_competition` AS `statut_competition`, `tableau_score`.`derniere_activite` AS `derniere_activite`, `tableau_score`.`total_points` AS `total_points`, `tableau_score`.`jeux_joues` AS `jeux_joues` FROM `tableau_score` LIMIT 0, 1010  ;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `cc_evenements`
--
ALTER TABLE `cc_evenements`
  ADD CONSTRAINT `fk_cc_evt_tentative` FOREIGN KEY (`id_tentative`) REFERENCES `cc_tentatives` (`id_tentative`) ON DELETE CASCADE;

--
-- Contraintes pour la table `cc_reponses`
--
ALTER TABLE `cc_reponses`
  ADD CONSTRAINT `fk_cc_rep_question` FOREIGN KEY (`id_question`) REFERENCES `cc_questions` (`id_question`),
  ADD CONSTRAINT `fk_cc_rep_tentative` FOREIGN KEY (`id_tentative`) REFERENCES `cc_tentatives` (`id_tentative`) ON DELETE CASCADE;

--
-- Contraintes pour la table `cc_tentatives`
--
ALTER TABLE `cc_tentatives`
  ADD CONSTRAINT `fk_cc_tent_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE;

--
-- Contraintes pour la table `quiz_parties`
--
ALTER TABLE `quiz_parties`
  ADD CONSTRAINT `quiz_parties_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_parties_jeu` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE;

--
-- Contraintes pour la table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `quiz_questions_jeu` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE;

--
-- Contraintes pour la table `quiz_reponses`
--
ALTER TABLE `quiz_reponses`
  ADD CONSTRAINT `quiz_reponses_partie` FOREIGN KEY (`id_partie`) REFERENCES `quiz_parties` (`id_partie`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_reponses_question` FOREIGN KEY (`id_question`) REFERENCES `quiz_questions` (`id_question`) ON DELETE CASCADE;

--
-- Contraintes pour la table `scores_jeux`
--
ALTER TABLE `scores_jeux`
  ADD CONSTRAINT `scores_jeux_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`) ON DELETE CASCADE,
  ADD CONSTRAINT `scores_jeux_ibfk_2` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
