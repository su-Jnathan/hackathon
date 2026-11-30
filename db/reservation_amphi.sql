-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 26 nov. 2026 à 11:00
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
-- Base de données : `reservation_amphi`
--

-- --------------------------------------------------------

--
-- Structure de la table `amphi`
--

DROP TABLE IF EXISTS `amphi`;
CREATE TABLE IF NOT EXISTS `amphi` (
  `id_amphi` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacite` int(11) NOT NULL,
  PRIMARY KEY (`id_amphi`),
  UNIQUE KEY `numero` (`numero`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `amphi`
--

INSERT INTO `amphi` (`id_amphi`, `numero`, `capacite`) VALUES
(1, 'A01', 500),
(2, 'A02', 500),
(3, 'A03', 500),
(4, 'A04', 500),
(5, 'A05', 200),
(6, 'A06', 200),
(7, 'A07', 200),
(8, 'A08', 200),
(9, 'A09', 200),
(10, 'A10', 200),
(11, 'A11', 150),
(12, 'A12', 150),
(13, 'A13', 150),
(14, 'A14', 150),
(15, 'A15', 150),
(16, 'A16', 150),
(17, 'A17', 150),
(18, 'A18', 150),
(19, 'A19', 150),
(20, 'A20', 150);

-- --------------------------------------------------------

--
-- Structure de la table `nettoyage`
--

DROP TABLE IF EXISTS `nettoyage`;
CREATE TABLE IF NOT EXISTS `nettoyage` (
  `id_nettoyage` int(11) NOT NULL AUTO_INCREMENT,
  `debut` datetime NOT NULL,
  `fin` datetime NOT NULL,
  `id_amphi` int(11) NOT NULL,
  PRIMARY KEY (`id_nettoyage`),
  KEY `idx_nettoyage_creneau` (`id_amphi`,`debut`,`fin`)
) ENGINE=InnoDB AUTO_INCREMENT=321 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `nettoyage`
--

INSERT INTO `nettoyage` (`id_nettoyage`, `debut`, `fin`, `id_amphi`) VALUES
(233, '2026-11-13 14:00:00', '2026-11-13 18:00:00', 1),
(234, '2026-11-14 07:00:00', '2026-11-14 11:00:00', 1),
(154, '2026-11-16 09:00:00', '2026-11-16 13:00:00', 1),
(153, '2026-11-21 08:00:00', '2026-11-21 12:00:00', 1),
(313, '2026-11-26 15:00:00', '2026-11-26 19:00:00', 1),
(314, '2026-11-27 13:00:00', '2026-11-27 17:00:00', 1),
(274, '2026-12-15 10:00:00', '2026-12-15 14:00:00', 1),
(273, '2026-12-16 12:00:00', '2026-12-16 16:00:00', 1),
(235, '2026-11-13 13:00:00', '2026-11-13 17:00:00', 2),
(236, '2026-11-14 10:00:00', '2026-11-14 14:00:00', 2),
(155, '2026-11-18 12:00:00', '2026-11-18 16:00:00', 2),
(156, '2026-11-20 09:00:00', '2026-11-20 13:00:00', 2),
(315, '2026-11-26 10:00:00', '2026-11-26 14:00:00', 2),
(316, '2026-11-27 10:00:00', '2026-11-27 14:00:00', 2),
(276, '2026-12-14 08:00:00', '2026-12-14 12:00:00', 2),
(275, '2026-12-17 16:00:00', '2026-12-17 20:00:00', 2),
(238, '2026-11-13 15:00:00', '2026-11-13 19:00:00', 3),
(237, '2026-11-14 12:00:00', '2026-11-14 16:00:00', 3),
(157, '2026-11-16 14:00:00', '2026-11-16 18:00:00', 3),
(158, '2026-11-19 15:00:00', '2026-11-19 19:00:00', 3),
(317, '2026-11-25 16:00:00', '2026-11-25 20:00:00', 3),
(318, '2026-11-28 16:00:00', '2026-11-28 20:00:00', 3),
(278, '2026-12-14 14:00:00', '2026-12-14 18:00:00', 3),
(277, '2026-12-17 10:00:00', '2026-12-17 14:00:00', 3),
(240, '2026-11-13 14:00:00', '2026-11-13 18:00:00', 4),
(239, '2026-11-14 07:00:00', '2026-11-14 11:00:00', 4),
(159, '2026-11-16 09:00:00', '2026-11-16 13:00:00', 4),
(160, '2026-11-18 09:00:00', '2026-11-18 13:00:00', 4),
(320, '2026-11-27 12:00:00', '2026-11-27 16:00:00', 4),
(319, '2026-11-28 11:00:00', '2026-11-28 15:00:00', 4),
(280, '2026-12-16 13:00:00', '2026-12-16 17:00:00', 4),
(279, '2026-12-17 08:00:00', '2026-12-17 12:00:00', 4),
(221, '2026-11-13 12:07:00', '2026-11-13 14:07:00', 5),
(222, '2026-11-14 11:00:00', '2026-11-14 13:00:00', 5),
(141, '2026-11-16 10:00:00', '2026-11-16 12:00:00', 5),
(142, '2026-11-18 16:00:00', '2026-11-18 18:00:00', 5),
(302, '2026-11-26 09:00:00', '2026-11-26 11:00:00', 5),
(301, '2026-11-28 17:00:00', '2026-11-28 19:00:00', 5),
(261, '2026-12-16 09:00:00', '2026-12-16 11:00:00', 5),
(262, '2026-12-18 11:00:00', '2026-12-18 13:00:00', 5),
(223, '2026-11-13 18:00:00', '2026-11-13 20:00:00', 6),
(224, '2026-11-14 12:00:00', '2026-11-14 14:00:00', 6),
(143, '2026-11-19 15:00:00', '2026-11-19 17:00:00', 6),
(144, '2026-11-20 13:00:00', '2026-11-20 15:00:00', 6),
(304, '2026-11-27 10:00:00', '2026-11-27 12:00:00', 6),
(303, '2026-11-28 09:00:00', '2026-11-28 11:00:00', 6),
(264, '2026-12-16 12:00:00', '2026-12-16 14:00:00', 6),
(263, '2026-12-19 17:00:00', '2026-12-19 19:00:00', 6),
(226, '2026-11-13 17:00:00', '2026-11-13 19:00:00', 7),
(225, '2026-11-14 14:00:00', '2026-11-14 16:00:00', 7),
(146, '2026-11-16 11:00:00', '2026-11-16 13:00:00', 7),
(145, '2026-11-19 18:00:00', '2026-11-19 20:00:00', 7),
(305, '2026-11-25 17:00:00', '2026-11-25 19:00:00', 7),
(306, '2026-11-28 14:00:00', '2026-11-28 16:00:00', 7),
(266, '2026-12-14 07:00:00', '2026-12-14 09:00:00', 7),
(265, '2026-12-18 13:00:00', '2026-12-18 15:00:00', 7),
(228, '2026-11-13 17:00:00', '2026-11-13 19:00:00', 8),
(227, '2026-11-14 12:00:00', '2026-11-14 14:00:00', 8),
(148, '2026-11-16 16:00:00', '2026-11-16 18:00:00', 8),
(147, '2026-11-19 08:00:00', '2026-11-19 10:00:00', 8),
(308, '2026-11-24 08:19:00', '2026-11-24 10:19:00', 8),
(307, '2026-11-25 11:00:00', '2026-11-25 13:00:00', 8),
(268, '2026-12-16 12:00:00', '2026-12-16 14:00:00', 8),
(267, '2026-12-18 11:00:00', '2026-12-18 13:00:00', 8),
(230, '2026-11-13 17:00:00', '2026-11-13 19:00:00', 9),
(229, '2026-11-14 08:00:00', '2026-11-14 10:00:00', 9),
(149, '2026-11-17 17:00:00', '2026-11-17 19:00:00', 9),
(150, '2026-11-18 18:00:00', '2026-11-18 20:00:00', 9),
(310, '2026-11-24 17:00:00', '2026-11-24 19:00:00', 9),
(309, '2026-11-27 14:00:00', '2026-11-27 16:00:00', 9),
(269, '2026-12-17 08:00:00', '2026-12-17 10:00:00', 9),
(270, '2026-12-18 10:00:00', '2026-12-18 12:00:00', 9),
(231, '2026-11-13 17:00:00', '2026-11-13 19:00:00', 10),
(232, '2026-11-14 17:00:00', '2026-11-14 19:00:00', 10),
(152, '2026-11-16 09:00:00', '2026-11-16 11:00:00', 10),
(151, '2026-11-21 15:00:00', '2026-11-21 17:00:00', 10),
(311, '2026-11-24 16:00:00', '2026-11-24 18:00:00', 10),
(312, '2026-11-25 13:00:00', '2026-11-25 15:00:00', 10),
(271, '2026-12-15 17:00:00', '2026-12-15 19:00:00', 10),
(272, '2026-12-18 11:00:00', '2026-12-18 13:00:00', 10),
(201, '2026-11-13 15:00:00', '2026-11-13 17:00:00', 11),
(202, '2026-11-14 16:00:00', '2026-11-14 18:00:00', 11),
(122, '2026-11-18 17:00:00', '2026-11-18 19:00:00', 11),
(121, '2026-11-19 15:00:00', '2026-11-19 17:00:00', 11),
(282, '2026-11-25 15:00:00', '2026-11-25 17:00:00', 11),
(281, '2026-11-27 16:00:00', '2026-11-27 18:00:00', 11),
(242, '2026-12-14 07:00:00', '2026-12-14 09:00:00', 11),
(241, '2026-12-15 17:00:00', '2026-12-15 19:00:00', 11),
(203, '2026-11-13 15:00:00', '2026-11-13 17:00:00', 12),
(204, '2026-11-14 13:00:00', '2026-11-14 15:00:00', 12),
(124, '2026-11-20 17:00:00', '2026-11-20 19:00:00', 12),
(123, '2026-11-21 13:00:00', '2026-11-21 15:00:00', 12),
(283, '2026-11-24 14:00:00', '2026-11-24 16:00:00', 12),
(284, '2026-11-25 09:00:00', '2026-11-25 11:00:00', 12),
(243, '2026-12-14 16:00:00', '2026-12-14 18:00:00', 12),
(244, '2026-12-16 14:00:00', '2026-12-16 16:00:00', 12),
(206, '2026-11-13 14:00:00', '2026-11-13 16:00:00', 13),
(205, '2026-11-14 10:00:00', '2026-11-14 12:00:00', 13),
(126, '2026-11-18 16:00:00', '2026-11-18 18:00:00', 13),
(125, '2026-11-21 11:00:00', '2026-11-21 13:00:00', 13),
(286, '2026-11-26 15:00:00', '2026-11-26 17:00:00', 13),
(285, '2026-11-27 07:00:00', '2026-11-27 09:00:00', 13),
(245, '2026-12-15 16:00:00', '2026-12-15 18:00:00', 13),
(246, '2026-12-17 15:00:00', '2026-12-17 17:00:00', 13),
(208, '2026-11-13 12:07:00', '2026-11-13 14:07:00', 14),
(207, '2026-11-14 15:00:00', '2026-11-14 17:00:00', 14),
(128, '2026-11-16 09:00:00', '2026-11-16 11:00:00', 14),
(127, '2026-11-19 08:00:00', '2026-11-19 10:00:00', 14),
(287, '2026-11-25 14:00:00', '2026-11-25 16:00:00', 14),
(288, '2026-11-26 18:00:00', '2026-11-26 20:00:00', 14),
(247, '2026-12-14 18:00:00', '2026-12-14 20:00:00', 14),
(248, '2026-12-18 15:00:00', '2026-12-18 17:00:00', 14),
(210, '2026-11-13 16:00:00', '2026-11-13 18:00:00', 15),
(209, '2026-11-14 18:00:00', '2026-11-14 20:00:00', 15),
(130, '2026-11-17 07:00:00', '2026-11-17 09:00:00', 15),
(129, '2026-11-19 13:00:00', '2026-11-19 15:00:00', 15),
(289, '2026-11-25 12:00:00', '2026-11-25 14:00:00', 15),
(290, '2026-11-28 11:00:00', '2026-11-28 13:00:00', 15),
(250, '2026-12-16 16:00:00', '2026-12-16 18:00:00', 15),
(249, '2026-12-18 13:00:00', '2026-12-18 15:00:00', 15),
(212, '2026-11-13 13:00:00', '2026-11-13 15:00:00', 16),
(211, '2026-11-14 13:00:00', '2026-11-14 15:00:00', 16),
(132, '2026-11-16 09:00:00', '2026-11-16 11:00:00', 16),
(131, '2026-11-19 16:00:00', '2026-11-19 18:00:00', 16),
(291, '2026-11-26 07:00:00', '2026-11-26 09:00:00', 16),
(292, '2026-11-28 11:00:00', '2026-11-28 13:00:00', 16),
(251, '2026-12-14 11:00:00', '2026-12-14 13:00:00', 16),
(252, '2026-12-18 10:00:00', '2026-12-18 12:00:00', 16),
(214, '2026-11-13 12:07:00', '2026-11-13 14:07:00', 17),
(213, '2026-11-14 16:00:00', '2026-11-14 18:00:00', 17),
(133, '2026-11-16 14:00:00', '2026-11-16 16:00:00', 17),
(134, '2026-11-20 17:00:00', '2026-11-20 19:00:00', 17),
(294, '2026-11-27 13:00:00', '2026-11-27 15:00:00', 17),
(293, '2026-11-28 08:00:00', '2026-11-28 10:00:00', 17),
(253, '2026-12-14 17:00:00', '2026-12-14 19:00:00', 17),
(254, '2026-12-17 13:00:00', '2026-12-17 15:00:00', 17),
(215, '2026-11-13 13:00:00', '2026-11-13 15:00:00', 18),
(216, '2026-11-14 10:00:00', '2026-11-14 12:00:00', 18),
(136, '2026-11-17 15:00:00', '2026-11-17 17:00:00', 18),
(135, '2026-11-19 17:00:00', '2026-11-19 19:00:00', 18),
(295, '2026-11-25 17:00:00', '2026-11-25 19:00:00', 18),
(296, '2026-11-26 13:00:00', '2026-11-26 15:00:00', 18),
(255, '2026-12-14 15:00:00', '2026-12-14 17:00:00', 18),
(256, '2026-12-15 09:00:00', '2026-12-15 11:00:00', 18),
(218, '2026-11-13 16:00:00', '2026-11-13 18:00:00', 19),
(217, '2026-11-14 18:00:00', '2026-11-14 20:00:00', 19),
(137, '2026-11-18 14:00:00', '2026-11-18 16:00:00', 19),
(138, '2026-11-21 08:00:00', '2026-11-21 10:00:00', 19),
(298, '2026-11-24 16:00:00', '2026-11-24 18:00:00', 19),
(297, '2026-11-26 12:00:00', '2026-11-26 14:00:00', 19),
(258, '2026-12-16 07:00:00', '2026-12-16 09:00:00', 19),
(257, '2026-12-17 07:00:00', '2026-12-17 09:00:00', 19),
(220, '2026-11-13 17:00:00', '2026-11-13 19:00:00', 20),
(219, '2026-11-14 07:00:00', '2026-11-14 09:00:00', 20),
(139, '2026-11-18 16:00:00', '2026-11-18 18:00:00', 20),
(140, '2026-11-21 15:00:00', '2026-11-21 17:00:00', 20),
(299, '2026-11-25 08:00:00', '2026-11-25 10:00:00', 20),
(300, '2026-11-26 18:00:00', '2026-11-26 20:00:00', 20),
(260, '2026-12-16 07:00:00', '2026-12-16 09:00:00', 20),
(259, '2026-12-17 10:00:00', '2026-12-17 12:00:00', 20);

-- --------------------------------------------------------

--
-- Structure de la table `notification`
--

DROP TABLE IF EXISTS `notification`;
CREATE TABLE IF NOT EXISTS `notification` (
  `id_notification` int(11) NOT NULL AUTO_INCREMENT,
  `type` enum('confirmation','annulation_admin','annulation_priorite','annulation_utilisateur','code_professeur','reinitialisation') COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `objet` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_envoi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statut_envoi` enum('envoye','simule','echec') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'simule',
  `id_utilisateur` int(11) DEFAULT NULL,
  `id_reservation` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_notification`),
  KEY `fk_notification_utilisateur` (`id_utilisateur`),
  KEY `fk_notification_reservation` (`id_reservation`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `notification`
--

INSERT INTO `notification` (`id_notification`, `type`, `email`, `objet`, `message`, `date_envoi`, `statut_envoi`, `id_utilisateur`, `id_reservation`) VALUES
(4, 'confirmation', 'jonathanyakro@icloud.com', 'Réservation confirmée – Amphi A11', 'Bonjour Jonathan sidibé,\n\nVotre réservation est confirmée. L\'amphi A11 (150 places) est libre et à votre disposition le samedi 14 novembre 2026 de 10h00 à 12h00.\n\nNombre de participants annoncé : 140.\nMerci de libérer la salle à l\'heure indiquée : un autre utilisateur peut l\'occuper une heure après votre départ.\n\nCette réservation peut encore être annulée par l\'administrateur (RG5) ou, si vous êtes étudiant, par un professeur qui réserve au plus tard la veille (RG2).\n\nVos réservations : http://localhost/reservation-amphi/mes-reservations.php\n\nUniSpace – Réservation des amphithéâtres', '2026-11-13 12:12:23', 'simule', 4, 3),
(5, 'confirmation', 'gohourouarthurothniel@gmail.com', 'Réservation confirmée – Amphi A12', 'Bonjour sid jonathan,\n\nVotre réservation est confirmée. L\'amphi A12 (150 places) est libre et à votre disposition le samedi 14 novembre 2026 de 10h00 à 12h00.\n\nNombre de participants annoncé : 80.\nMerci de libérer la salle à l\'heure indiquée : un autre utilisateur peut l\'occuper une heure après votre départ.\n\nCette réservation peut encore être annulée par l\'administrateur (RG5) ou, si vous êtes étudiant, par un professeur qui réserve au plus tard la veille (RG2).\n\nVos réservations : http://localhost/reservation-amphi/mes-reservations.php\n\nUniSpace – Réservation des amphithéâtres', '2026-11-13 12:16:08', 'simule', 5, 4),
(32, 'confirmation', 'gohourouarthurothniel@gmail.com', 'Réservation confirmée – Amphi A11', 'Bonjour sid jonathan,\n\nVotre réservation est confirmée. L\'amphi A11 (150 places) est libre et à votre disposition le mercredi 18 novembre 2026 de 10h00 à 12h00.\n\nNombre de participants annoncé : 80.\nMerci de libérer la salle à l\'heure indiquée : un autre utilisateur peut l\'occuper une heure après votre départ.\n\nCette réservation peut encore être annulée par l\'administrateur (RG5) ou, si vous êtes étudiant, par un professeur qui réserve au plus tard la veille (RG2).\n\nVos réservations : http://localhost/reservation-amphi/mes-reservations.php\n\nUniSpace – Réservation des amphithéâtres', '2026-11-17 13:43:07', 'simule', 5, 27),
(33, 'confirmation', 'jonathanyakro@icloud.com', 'Réservation confirmée – Amphi A12', 'Bonjour Jonathan sidibé,\n\nVotre réservation est confirmée. L\'amphi A12 (150 places) est libre et à votre disposition le mercredi 18 novembre 2026 de 10h00 à 12h00.\n\nNombre de participants annoncé : 80.\nMerci de libérer la salle à l\'heure indiquée : un autre utilisateur peut l\'occuper une heure après votre départ.\n\nCette réservation peut encore être annulée par l\'administrateur (RG5) ou, si vous êtes étudiant, par un professeur qui réserve au plus tard la veille (RG2).\n\nVos réservations : http://localhost/reservation-amphi/mes-reservations.php\n\nUniSpace – Réservation des amphithéâtres', '2026-11-17 13:43:43', 'simule', 4, 28),
(34, 'annulation_utilisateur', 'jonathanyakro@icloud.com', 'Réservation annulée – Amphi A12', 'Bonjour Jonathan sidibé,\n\nVotre réservation a bien été annulée à votre demande.\n\nAmphi A12 – mercredi 18 novembre 2026 de 10h00 à 12h00\nStatut de la réservation : ANNULEE_UTILISATEUR\nMotif : Annulation demandée par vous-même depuis votre espace UniSpace.\n\nLe créneau est de nouveau disponible pour les autres utilisateurs.\nRéserver un autre créneau : http://localhost/reservation-amphi/reserver.php\n\nUniSpace – Réservation des amphithéâtres', '2026-11-17 13:43:59', 'simule', 4, 28),
(35, 'confirmation', 'jonathanyakro@icloud.com', 'Réservation confirmée – Amphi A12', 'Bonjour Jonathan sidibé,\n\nVotre réservation est confirmée. L\'amphi A12 (150 places) est libre et à votre disposition le mercredi 18 novembre 2026 de 10h00 à 12h00.\n\nNombre de participants annoncé : 80.\nMerci de libérer la salle à l\'heure indiquée : un autre utilisateur peut l\'occuper une heure après votre départ.\n\nCette réservation peut encore être annulée par l\'administrateur (RG5) ou, si vous êtes étudiant, par un professeur qui réserve au plus tard la veille (RG2).\n\nVos réservations : http://localhost/reservation-amphi/mes-reservations.php\n\nUniSpace – Réservation des amphithéâtres', '2026-11-17 13:44:18', 'simule', 4, 29),
(36, 'annulation_utilisateur', 'jonathanyakro@icloud.com', 'Réservation annulée – Amphi A12', 'Bonjour Jonathan sidibé,\n\nVotre réservation a bien été annulée à votre demande.\n\nAmphi A12 – mercredi 18 novembre 2026 de 10h00 à 12h00\nStatut de la réservation : ANNULEE_UTILISATEUR\nMotif : Annulation demandée par vous-même depuis votre espace UniSpace.\n\nLe créneau est de nouveau disponible pour les autres utilisateurs.\nRéserver un autre créneau : http://localhost/reservation-amphi/reserver.php\n\nUniSpace – Réservation des amphithéâtres', '2026-11-17 13:44:25', 'simule', 4, 29);

-- --------------------------------------------------------

--
-- Structure de la table `parametre`
--

DROP TABLE IF EXISTS `parametre`;
CREATE TABLE IF NOT EXISTS `parametre` (
  `cle` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valeur` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_modification` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `parametre`
--

INSERT INTO `parametre` (`cle`, `valeur`, `date_modification`) VALUES
('code_professeur', 'PROF-2027', '2026-11-17 12:30:43'),
('derniere_generation_nettoyage', '2026-11-26', '2026-11-26 08:25:00');

-- --------------------------------------------------------

--
-- Structure de la table `reservation`
--

DROP TABLE IF EXISTS `reservation`;
CREATE TABLE IF NOT EXISTS `reservation` (
  `id_reservation` int(11) NOT NULL AUTO_INCREMENT,
  `debut` datetime NOT NULL,
  `fin` datetime NOT NULL,
  `nb_participants` int(11) NOT NULL,
  `motif` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('CONFIRMEE','ANNULEE_PRIORITE','ANNULEE_ADMIN','ANNULEE_UTILISATEUR') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CONFIRMEE',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_utilisateur` int(11) NOT NULL,
  `id_amphi` int(11) NOT NULL,
  PRIMARY KEY (`id_reservation`),
  KEY `fk_reservation_utilisateur` (`id_utilisateur`),
  KEY `idx_reservation_creneau` (`id_amphi`,`debut`,`fin`,`statut`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `reservation`
--

INSERT INTO `reservation` (`id_reservation`, `debut`, `fin`, `nb_participants`, `motif`, `statut`, `date_creation`, `id_utilisateur`, `id_amphi`) VALUES
(3, '2026-11-14 10:00:00', '2026-11-14 12:00:00', 140, 'revision', 'CONFIRMEE', '2026-11-13 12:12:23', 4, 11),
(4, '2026-11-14 10:00:00', '2026-11-14 12:00:00', 80, NULL, 'CONFIRMEE', '2026-11-13 12:16:08', 5, 12),
(27, '2026-11-18 10:00:00', '2026-11-18 12:00:00', 80, NULL, 'CONFIRMEE', '2026-11-17 13:43:07', 5, 11),
(28, '2026-11-18 10:00:00', '2026-11-18 12:00:00', 80, NULL, 'ANNULEE_UTILISATEUR', '2026-11-17 13:43:43', 4, 12),
(29, '2026-11-18 10:00:00', '2026-11-18 12:00:00', 80, NULL, 'ANNULEE_UTILISATEUR', '2026-11-17 13:44:18', 4, 12);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

DROP TABLE IF EXISTS `utilisateur`;
CREATE TABLE IF NOT EXISTS `utilisateur` (
  `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('etudiant','professeur','administrateur') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'etudiant',
  `date_inscription` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_utilisateur`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_utilisateur`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `date_inscription`) VALUES
(1, 'ADMINISTRATEUR', 'UniSpace', 'admin@unispace.ci', '$2y$10$KUh8XvZ8P0SvEzBQoTrUsO1hhpjdnPYtQhp9g/RuqzrYDB/PAg86y', 'administrateur', '2026-11-13 11:26:00'),
(4, 'sidibé', 'Jonathan', 'jonathanyakro@icloud.com', '$2y$10$6xZnWLnTmFkK.Ks9NNz18exj34h8k5TEqi2dKs6h7MkF07TZhYsM2', 'etudiant', '2026-11-13 12:11:21'),
(5, 'jonathan', 'sid', 'gohourouarthurothniel@gmail.com', '$2y$10$XH3aZcG2NgKSLXgAxRXjheI6Qa9Nl59F6JM1eqth2/jL5aCJ7eLK.', 'professeur', '2026-11-13 12:15:57');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `nettoyage`
--
ALTER TABLE `nettoyage`
  ADD CONSTRAINT `fk_nettoyage_amphi` FOREIGN KEY (`id_amphi`) REFERENCES `amphi` (`id_amphi`) ON DELETE CASCADE;

--
-- Contraintes pour la table `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `fk_notification_reservation` FOREIGN KEY (`id_reservation`) REFERENCES `reservation` (`id_reservation`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notification_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL;

--
-- Contraintes pour la table `reservation`
--
ALTER TABLE `reservation`
  ADD CONSTRAINT `fk_reservation_amphi` FOREIGN KEY (`id_amphi`) REFERENCES `amphi` (`id_amphi`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reservation_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
