-- phpMyAdmin SQL Dump
-- version 4.9.7
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 19 juin 2025 à 20:16
-- Version du serveur :  8.0.27
-- Version de PHP : 7.4.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_csc_mukuba_paie`
--

-- --------------------------------------------------------

--
-- Structure de la table `classes`
--

DROP TABLE IF EXISTS `classes`;
CREATE TABLE IF NOT EXISTS `classes` (
  `id_classe` int NOT NULL AUTO_INCREMENT,
  `nom_classe` varchar(50) NOT NULL,
  `a_options` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_classe`),
  UNIQUE KEY `nom_classe` (`nom_classe`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `classes`
--

INSERT INTO `classes` (`id_classe`, `nom_classe`, `a_options`) VALUES
(1, '1ère', 1),
(2, '2ère', 1),
(3, '8ème', 0),
(4, '7ème', 0),
(5, '3ème', 1),
(6, '4ème', 1);

-- --------------------------------------------------------

--
-- Structure de la table `depots_caissiers`
--

DROP TABLE IF EXISTS `depots_caissiers`;
CREATE TABLE IF NOT EXISTS `depots_caissiers` (
  `id_depot` int NOT NULL AUTO_INCREMENT,
  `id_caissier` int NOT NULL,
  `id_admin_validateur` int NOT NULL,
  `montant_depose` decimal(10,2) NOT NULL,
  `date_du_depot` date NOT NULL,
  `date_enregistrement` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text,
  PRIMARY KEY (`id_depot`),
  KEY `id_caissier` (`id_caissier`),
  KEY `id_admin_validateur` (`id_admin_validateur`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `eleves`
--

DROP TABLE IF EXISTS `eleves`;
CREATE TABLE IF NOT EXISTS `eleves` (
  `id_eleve` int NOT NULL AUTO_INCREMENT,
  `matricule` varchar(20) NOT NULL,
  `id_utilisateur` int NOT NULL,
  `id_classe` int NOT NULL,
  `id_option` int DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `adresse` text,
  PRIMARY KEY (`id_eleve`),
  UNIQUE KEY `matricule` (`matricule`),
  KEY `id_utilisateur` (`id_utilisateur`),
  KEY `id_classe` (`id_classe`),
  KEY `id_option` (`id_option`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `eleves`
--

INSERT INTO `eleves` (`id_eleve`, `matricule`, `id_utilisateur`, `id_classe`, `id_option`, `date_naissance`, `adresse`) VALUES
(1, '2021020025', 3, 3, 3, '2021-08-01', 'Lubumbashi'),
(2, '2022022234', 4, 4, 3, '2022-12-12', 'Kindu'),
(3, '2021020000', 5, 3, 3, NULL, NULL),
(4, '2021020001', 6, 2, 4, NULL, NULL),
(5, '2021020002', 7, 5, 4, NULL, NULL),
(6, '2021020003', 0, 6, 4, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `frais`
--

DROP TABLE IF EXISTS `frais`;
CREATE TABLE IF NOT EXISTS `frais` (
  `id_frais` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(255) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `date_echeance` date DEFAULT NULL,
  `id_classe_cible` int DEFAULT NULL,
  `id_option_cible` int DEFAULT NULL,
  `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_frais`),
  KEY `id_classe_cible` (`id_classe_cible`),
  KEY `id_option_cible` (`id_option_cible`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `frais`
--

INSERT INTO `frais` (`id_frais`, `libelle`, `montant`, `date_echeance`, `id_classe_cible`, `id_option_cible`, `date_creation`) VALUES
(1, 'le frais technique', '5000.00', '2025-06-17', 3, NULL, '2025-06-16 23:38:51'),
(2, 'le frais pour la participation de l\'exame', '10000.00', '2025-09-28', 3, 4, '2025-06-16 23:40:13'),
(3, 'frais de  divers', '20000.00', '2026-01-29', 1, NULL, '2025-06-16 23:40:52'),
(4, 'Frais de visite', '15.00', '2025-11-25', NULL, NULL, '2025-06-19 20:00:08');

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id_notification` int NOT NULL AUTO_INCREMENT,
  `id_utilisateur_destinataire` int NOT NULL,
  `message` text NOT NULL,
  `type_notification` enum('PAIEMENT_RECU','NOUVEAU_FRAIS','DEPOT_RECU','DEPOT_OUBLIE','FRAIS_SUPPRIME','PASSWORD_RESET','MESSAGE_ADMIN') DEFAULT NULL,
  `est_lu` tinyint(1) NOT NULL DEFAULT '0',
  `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notification`),
  KEY `id_utilisateur_destinataire` (`id_utilisateur_destinataire`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `notifications`
--

INSERT INTO `notifications` (`id_notification`, `id_utilisateur_destinataire`, `message`, `type_notification`, `est_lu`, `date_creation`) VALUES
(1, 2, 'Votre mot de passe a été réinitialisé par un administrateur. Le nouveau mot de passe est : 123456', 'PASSWORD_RESET', 1, '2025-06-17 00:37:23'),
(2, 3, 'Votre mot de passe a été réinitialisé par un administrateur. Le nouveau mot de passe est : 123456', 'PASSWORD_RESET', 1, '2025-06-17 01:10:11'),
(3, 3, 'salut', 'NOUVEAU_FRAIS', 1, '2025-06-17 01:36:55'),
(4, 4, 'salut', 'NOUVEAU_FRAIS', 0, '2025-06-17 01:36:55'),
(5, 3, 'Paiement reçu pour : le frais technique. Montant : 5000.00 $.', 'PAIEMENT_RECU', 1, '2025-06-19 18:46:00'),
(6, 2, 'ALERTE : Vous n\'avez pas encore déposé vos encaissements du 19/06/2025. Montant attendu : 5000.00 $.', 'DEPOT_OUBLIE', 1, '2025-06-19 18:46:53'),
(7, 5, 'Paiement reçu pour : le frais technique. Montant : 5000.00 $.', 'PAIEMENT_RECU', 0, '2025-06-19 18:56:18');

-- --------------------------------------------------------

--
-- Structure de la table `options`
--

DROP TABLE IF EXISTS `options`;
CREATE TABLE IF NOT EXISTS `options` (
  `id_option` int NOT NULL AUTO_INCREMENT,
  `nom_option` varchar(100) NOT NULL,
  PRIMARY KEY (`id_option`),
  UNIQUE KEY `nom_option` (`nom_option`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `options`
--

INSERT INTO `options` (`id_option`, `nom_option`) VALUES
(1, 'HP'),
(2, 'SCIENTIFIQUE'),
(3, 'COUP ET COUTURE'),
(4, 'ELECTRONIQUE');

-- --------------------------------------------------------

--
-- Structure de la table `paiements`
--

DROP TABLE IF EXISTS `paiements`;
CREATE TABLE IF NOT EXISTS `paiements` (
  `id_paiement` int NOT NULL AUTO_INCREMENT,
  `reference_recu` varchar(50) NOT NULL,
  `id_eleve` int NOT NULL,
  `id_frais` int NOT NULL,
  `id_caissier` int NOT NULL,
  `montant_paye` decimal(10,2) NOT NULL,
  `date_paiement` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `methode_paiement` varchar(50) DEFAULT 'Espèces',
  `date_modification` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_paiement`),
  UNIQUE KEY `reference_recu` (`reference_recu`),
  KEY `id_eleve` (`id_eleve`),
  KEY `id_frais` (`id_frais`),
  KEY `id_caissier` (`id_caissier`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `paiements`
--

INSERT INTO `paiements` (`id_paiement`, `reference_recu`, `id_eleve`, `id_frais`, `id_caissier`, `montant_paye`, `date_paiement`, `methode_paiement`, `date_modification`) VALUES
(1, 'RECU-68545AE6297A2', 1, 1, 2, '5000.00', '2025-06-19 18:46:00', 'Espèces', NULL),
(2, 'RECU-68545D5293244', 3, 1, 2, '5000.00', '2025-06-19 18:56:18', 'Espèces', '2025-06-19 19:43:54');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id_utilisateur` int NOT NULL AUTO_INCREMENT,
  `nom_utilisateur` varchar(50) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('admin','caissier','eleve') NOT NULL,
  `nom_complet` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `est_actif` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_utilisateur`),
  UNIQUE KEY `nom_utilisateur` (`nom_utilisateur`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id_utilisateur`, `nom_utilisateur`, `mot_de_passe`, `role`, `nom_complet`, `email`, `telephone`, `est_actif`, `date_creation`) VALUES
(1, 'kisimbikagloire@gmail.com', '$2y$10$maUuOPEy99glXdZfngwz1OGWJSp3X.K4TNsY/FDyjkwfvoLMBPK/u', 'admin', 'kisimbika gloire', 'kisimbikagloire@gmail.com', NULL, 1, '2025-06-16 22:51:59'),
(2, 'caissier@gmail.com', '$2y$10$A5aIWNLClRADR4jza31QYejSRpWWW8vAE/rWdBFZWgyoJQzwGXHA.', 'caissier', 'caissier', 'caissier@gmail.com', NULL, 1, '2025-06-16 23:32:03'),
(3, 'eleve@gmail.com', '$2y$10$nX9tXQDJ.dZrvzPCfJjaFegyyuYwUtOC./.1dappGouIwT9nLcpcC', 'eleve', 'eleve', 'eleve@gmail.com', NULL, 1, '2025-06-17 01:09:28'),
(4, 'norcel@gmail.com', '$2y$10$QD9mUWiQtKknVJmFT9nLVOj7Zz61Wr9K2BcjVjZL99Yy..NlfuBYS', 'eleve', 'norcel', 'norcel@gmail.com', NULL, 1, '2025-06-17 01:31:30'),
(5, 'eleve1@gmail.com', '$2y$10$WJCsNNXUlf3suaQOlWsBPemr0gOj4Zxgo5.ViyOEpzJg9bqtligAe', 'eleve', 'eleve1', 'eleve1@gmail.com', NULL, 1, '2025-06-19 19:36:12'),
(6, 'eleve2@gmail.com', '$2y$10$brDm6NiwtIIx57Thm65ASer2/mePP.9Ml/81n1huBtMm//1jcdN4W', 'eleve', 'eleve2', 'eleve2@gmail.com', NULL, 1, '2025-06-19 19:37:09'),
(7, 'eleve3@gmail.com', '$2y$10$7lFsr6hopMUIQLlzUg2xbeoxCo6MCcHfVDv4gdikAsY0MfyTv/Pmq', 'eleve', 'eleve3', 'eleve3@gmail.com', NULL, 1, '2025-06-19 19:37:54');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
