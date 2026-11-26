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
-- Base de données : `hackathon`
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
(1, '2026-11-21 09:30:00', '2026-11-21 10:30:00');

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
  KEY `idx_rang` (`rang`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `cc_questions`
--

INSERT INTO `cc_questions` (`id_question`, `rang`, `consigne`, `code`, `nb_trous`, `temps_s`, `reponses`, `statut`) VALUES
(1, 1, 'Complétez pour afficher 15.', 'somme = 0\r\nPour i de 1 à 5\r\n  somme = somme + {1}\r\nFinPour\r\nAfficher somme', 1, 30, '[[\"i\"]]', 'valide'),
(2, 2, 'Affichez « Majeur » si age vaut 18 ou plus.', 'age = 20\r\nSi age {1} 18 Alors\r\n  Afficher \"Majeur\"\r\nFinSi', 1, 30, '[[\">=\"]]', 'valide'),
(3, 3, 'Comptez les nombres pairs de 1 à 10 : doit afficher 5.', 'c = 0\r\nPour i de 1 à 10\r\n  Si i MOD 2 = {1} Alors\r\n    c = c + 1\r\n  FinSi\r\nFinPour\r\nAfficher c', 1, 30, '[[\"0\"]]', 'valide'),
(4, 4, 'Calculez 5 ! : doit afficher 120.', 'f = {1}\r\nPour i de 1 à {2}\r\n  f = f * i\r\nFinPour\r\nAfficher f', 2, 30, '[[\"1\"],[\"5\"]]', 'valide'),
(5, 5, 'Affichez le maximum du tableau : doit afficher 9.', 'T = [4, 9, 2, 7]\r\nmax = T[1]\r\nPour i de 2 à 4\r\n  Si T[i] {1} max Alors max = {2}\r\nFinPour\r\nAfficher max', 2, 30, '[[\">\"],[\"T[i]\"]]', 'valide'),
(6, 6, 'Comptez les divisions par 3 jusqu\'à atteindre 1 : doit afficher 4.', 'n = 81\r\nk = 0\r\nTant que n {1} 1\r\n  n = n / {2}\r\n  k = k + 1\r\nFinTantQue\r\nAfficher k', 2, 30, '[[\">\"],[\"3\"]]', 'valide'),
(7, 7, 'Somme des éléments pairs du tableau : doit afficher 16.', 'T = [3, 8, 5, 6, 2]\r\ns = {1}\r\nPour i de 1 à {2}\r\n  Si T[i] MOD 2 = {3} Alors\r\n    s = s + T[i]\r\n  FinSi\r\nFinPour\r\nAfficher s', 3, 30, '[[\"0\"],[\"5\"],[\"0\"]]', 'valide'),
(8, 8, 'Plus petit n tel que 2^n dépasse 100 : doit afficher 7.', 'p = 1\r\nn = 0\r\nTant que p {1} 100\r\n  p = p * {2}\r\n  n = n + {3}\r\nFinTantQue\r\nAfficher n', 3, 30, '[[\"<=\",\"<\"],[\"2\"],[\"1\"]]', 'valide'),
(9, 9, 'Inversez le tableau : T doit devenir [5, 4, 3, 2, 1].', 'T = [1, 2, 3, 4, 5]\r\nn = 5\r\nPour i de 1 à n {1} 2\r\n  j = n - i + {2}\r\n  tmp = {3}\r\n  T[i] = T[j]\r\n  T[j] = {4}\r\nFinPour', 4, 30, '[[\"DIV\"],[\"1\"],[\"T[i]\"],[\"tmp\"]]', 'valide'),
(10, 10, 'nb = nombre d\'admis (note ≥ 10) ; affichez la moyenne des 3 notes.', 'Enregistrement Etudiant : nom, note\r\nE = [Etudiant(\"Ali\", 12), Etudiant(\"Awa\", 16), Etudiant(\"Kofi\", 9)]\r\ntotal = 0\r\nnb = {1}\r\nPour i de 1 à 3\r\n  Si E[i].note {2} 10 Alors\r\n    nb = nb + {3}\r\n  FinSi\r\n  total = total + E[i].{4}\r\nFinPour\r\nAfficher total / {5}', 5, 30, '[[\"0\"],[\">=\"],[\"1\"],[\"note\"],[\"3\"]]', 'valide');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `jeux`
--

INSERT INTO `jeux` (`id_jeu`, `nom_jeu`, `description`, `concepteur`, `points_max`, `phase`, `tentatives_max`) VALUES
(1, 'code_challenge', '10 questions d\'algorithmique à trous en pseudocode, 30 secondes par question', 'paul', 10, 'Qualifications', 1),
(2, 'Vrai ou Faux — Culture informatique', '15 affirmations sur l\'informatique, 20 secondes par question, un score sur 10.', 'DevSquad', 10, 'Qualifications', NULL);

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(1, 'html_structure', 2, 'HTML sert à structurer le contenu d\'une page web.', 1, 'HTML décrit la structure et le sens du contenu (titres, paragraphes, liens) ; CSS gère la présentation.', 'facile', 'Web'),
(2, 'octet_8_bits', 2, 'Un octet correspond à 8 bits.', 1, 'Un octet (byte) regroupe 8 bits, soit 256 valeurs possibles.', 'facile', 'Matériel'),
(3, 'js_egal_comparaison', 2, 'En JavaScript, le signe = sert à comparer deux valeurs.', 0, 'Le signe = est l\'opérateur d\'affectation ; pour comparer, on utilise == ou, de préférence, ===.', 'facile', 'Programmation'),
(4, 'index_html_accueil', 2, 'Le fichier index.html est généralement la page d\'accueil d\'un site web.', 1, 'Les serveurs web renvoient souvent index.html lorsqu\'aucun fichier précis n\'est demandé.', 'facile', 'Web'),
(5, 'ssd_plateaux', 2, 'Un SSD contient des plateaux magnétiques qui tournent, comme un disque dur classique.', 0, 'Un SSD stocke les données dans de la mémoire flash, sans pièce mobile ; les plateaux concernent les disques durs (HDD).', 'facile', 'Matériel'),
(6, 'sql_delete_all', 2, 'En SQL, une commande DELETE FROM sans clause WHERE supprime toutes les lignes de la table.', 1, 'Sans WHERE, la suppression s\'applique à toutes les lignes. D\'où l\'importance de tester la clause avant d\'exécuter.', 'moyen', 'Bases de données'),
(7, 'http_sans_etat', 2, 'HTTP est un protocole sans état : par défaut, il ne mémorise pas les requêtes précédentes.', 1, 'Chaque requête HTTP est indépendante ; les sessions et les cookies servent à conserver un état côté serveur ou client.', 'moyen', 'Réseaux'),
(8, 'linux_chmod_x', 2, 'Sous Linux, la commande chmod +x script.sh rend le fichier exécutable.', 1, 'chmod +x ajoute le droit d\'exécution au fichier, ce qui permet de le lancer comme un programme.', 'moyen', 'Systèmes & Linux'),
(9, 'git_commit_auto', 2, 'Git enregistre automatiquement chaque modification dans un commit, sans commande de votre part.', 0, 'Il faut ajouter les fichiers (git add) puis créer le commit (git commit) : rien n\'est enregistré automatiquement.', 'moyen', 'Git & outils'),
(10, 'sql_pk_null', 2, 'Une clé primaire peut contenir la valeur NULL.', 0, 'Une clé primaire est obligatoirement unique et non nulle : elle identifie chaque ligne de façon certaine.', 'moyen', 'Bases de données'),
(11, 'intel_4004', 2, 'Le premier microprocesseur commercial, l\'Intel 4004, a été lancé en 1971.', 1, 'L\'Intel 4004, conçu à l\'origine pour une calculatrice, a marqué le début de l\'informatique sur puce.', 'moyen', 'Culture informatique'),
(12, 'python_liste_immuable', 2, 'En Python, une liste est immuable : on ne peut pas la modifier après sa création.', 0, 'Une liste Python est modifiable (mutable) ; ce sont les tuples qui sont immuables.', 'difficile', 'Programmation'),
(13, 'bst_log_n', 2, 'Dans un arbre binaire de recherche équilibré, la recherche s\'effectue en O(log n) en moyenne.', 1, 'À chaque comparaison, on écarte la moitié des éléments, ce qui donne une complexité logarithmique.', 'difficile', 'Algorithmique'),
(14, 'hash_reversible', 2, 'Le hachage cryptographique est réversible : on peut retrouver le message d\'origine à partir de son empreinte.', 0, 'Une fonction de hachage est à sens unique : on peut vérifier une empreinte, mais pas reconstruire le message.', 'difficile', 'Sécurité'),
(15, 'udp_ordre', 2, 'Le protocole UDP garantit que les paquets arrivent dans l\'ordre d\'envoi.', 0, 'UDP ne garantit ni la livraison ni l\'ordre ; TCP s\'en charge, au prix d\'un contrôle plus lourd.', 'difficile', 'Réseaux');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- --------------------------------------------------------

--
-- Structure de la vue `cc_classement`
--
DROP TABLE IF EXISTS `cc_classement`;

DROP VIEW IF EXISTS `cc_classement`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `cc_classement`  AS SELECT `e`.`id_etudiant` AS `id_etudiant`, `e`.`nom` AS `nom`, `e`.`prenoms` AS `prenoms`, `t`.`score` AS `score`, `t`.`bonnes_8_10` AS `bonnes_8_10`, `t`.`temps_bonnes` AS `temps_bonnes`, `t`.`temps_total` AS `temps_total`, `t`.`statut` AS `statut` FROM (`cc_tentatives` `t` join `etudiants` `e` on((`e`.`id_etudiant` = `t`.`id_etudiant`))) WHERE (`t`.`statut` <> 'en_cours') ORDER BY `t`.`score` DESC, `t`.`bonnes_8_10` DESC, `t`.`temps_bonnes` ASC  ;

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
  ADD CONSTRAINT `fk_cc_tent_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`);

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
  ADD CONSTRAINT `scores_jeux_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `etudiants` (`id_etudiant`),
  ADD CONSTRAINT `scores_jeux_ibfk_2` FOREIGN KEY (`id_jeu`) REFERENCES `jeux` (`id_jeu`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
