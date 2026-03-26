-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 25 mars 2026 à 15:14
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `swiftdrop_db`
--

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

CREATE TABLE `commandes` (
  `id` int(11) NOT NULL,
  `reference` varchar(20) NOT NULL,
  `client_id` int(11) NOT NULL,
  `livreur_id` int(11) DEFAULT NULL,
  `lieu_enlevement` varchar(255) NOT NULL,
  `repere_enlevement` varchar(255) DEFAULT NULL,
  `tel_enlevement` varchar(20) DEFAULT NULL,
  `lieu_livraison` varchar(255) NOT NULL,
  `repere_livraison` varchar(255) DEFAULT NULL,
  `tel_destinataire` varchar(20) DEFAULT NULL,
  `photo_colis` varchar(255) DEFAULT NULL,
  `description_colis` varchar(500) DEFAULT NULL,
  `heure_nuit` tinyint(1) DEFAULT 0,
  `supplement_nuit` decimal(10,2) DEFAULT 0.00,
  `nb_articles` int(11) DEFAULT 1,
  `type_service` enum('classique','transporteur') DEFAULT 'classique',
  `montant` decimal(10,2) NOT NULL,
  `commission` decimal(10,2) DEFAULT NULL,
  `statut` enum('en_attente','acceptee','en_cours','livree','annulee','litige') DEFAULT 'en_attente',
  `code_validation` varchar(4) DEFAULT NULL,
  `paiement_statut` enum('en_attente','bloque','libere','rembourse') DEFAULT 'en_attente',
  `operateur_paiement` enum('MTN MoMo','Moov Money','Celtiis Cash') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `commandes`
--

INSERT INTO `commandes` (`id`, `reference`, `client_id`, `livreur_id`, `lieu_enlevement`, `repere_enlevement`, `tel_enlevement`, `lieu_livraison`, `repere_livraison`, `tel_destinataire`, `photo_colis`, `description_colis`, `heure_nuit`, `supplement_nuit`, `nb_articles`, `type_service`, `montant`, `commission`, `statut`, `code_validation`, `paiement_statut`, `operateur_paiement`, `created_at`, `updated_at`) VALUES
(1, 'PAK-2026-1007', 10, 6, 'Grande marcher', 'à coté de la mosquée', '0144270370', 'zongo', 'En face l\'école primaire public', '0159542624', '0', 'Médicament', 0, 0.00, 2, 'classique', 2000.00, 400.00, 'annulee', '6080', 'rembourse', 'MTN MoMo', '2026-03-19 08:26:29', '2026-03-19 09:50:58'),
(2, 'PAK-2026-2206', 10, 7, 'Grande marcher', 'wansirou', '0144270370', 'zongo', 'ganou', '0159542624', '0', 'document', 0, 0.00, 8, 'transporteur', 1000.00, 200.00, 'en_cours', '1223', 'bloque', 'Moov Money', '2026-03-22 09:35:04', '2026-03-23 08:55:59'),
(3, 'PAK-2026-2489', 10, 7, 'tian', 'auto gars', '0144270370', 'koroborou', 'En face l\'école primaire public', '0111111111', NULL, 'sac de riz', 0, 0.00, 2, 'classique', 2000.00, 400.00, 'livree', '5005', 'libere', 'Moov Money', '2026-03-23 09:02:59', '2026-03-23 09:21:49'),
(4, 'PAK-2026-7004', 10, 7, 'tourou', 'auto gars', '0144270370', 'zongo', 'En face l\'école primaire public', '0122222222', '0', 'Médicament', 0, 0.00, 3, 'classique', 3000.00, 600.00, 'acceptee', '1211', 'bloque', 'Moov Money', '2026-03-23 09:44:23', '2026-03-23 09:45:37');

-- --------------------------------------------------------

--
-- Structure de la table `litiges`
--

CREATE TABLE `litiges` (
  `id` int(11) NOT NULL,
  `commande_id` int(11) NOT NULL,
  `declare_par` int(11) NOT NULL,
  `motif` text NOT NULL,
  `statut` enum('ouvert','en_cours','resolu') DEFAULT 'ouvert',
  `resolution` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `litiges`
--

INSERT INTO `litiges` (`id`, `commande_id`, `declare_par`, `motif`, `statut`, `resolution`, `created_at`) VALUES
(1, 1, 10, '[mauvais_lieu] le livreur n\'a pas le colis à l\'endroit prévu', 'resolu', '', '2026-03-19 09:48:53');

-- --------------------------------------------------------

--
-- Structure de la table `livreurs`
--

CREATE TABLE `livreurs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `npi` varchar(30) DEFAULT NULL,
  `cip_photo` varchar(255) DEFAULT NULL,
  `cip_expiration` date DEFAULT NULL,
  `permis_photo` varchar(255) DEFAULT NULL,
  `numero_plaque` varchar(20) DEFAULT NULL,
  `type_vehicule` enum('Moto','Tricycle','Voiture') DEFAULT 'Moto',
  `quartier` varchar(100) DEFAULT NULL,
  `gps_lat` decimal(10,8) DEFAULT NULL,
  `gps_lng` decimal(11,8) DEFAULT NULL,
  `gps_updated_at` datetime DEFAULT NULL,
  `note_moyenne` decimal(3,2) DEFAULT 5.00,
  `nb_courses` int(11) DEFAULT 0,
  `solde` decimal(10,2) DEFAULT 0.00,
  `disponible` tinyint(1) DEFAULT 0,
  `validation` enum('en_attente','valide','refuse') DEFAULT 'en_attente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `livreurs`
--

INSERT INTO `livreurs` (`id`, `user_id`, `npi`, `cip_photo`, `cip_expiration`, `permis_photo`, `numero_plaque`, `type_vehicule`, `quartier`, `gps_lat`, `gps_lng`, `gps_updated_at`, `note_moyenne`, `nb_courses`, `solde`, `disponible`, `validation`, `created_at`) VALUES
(1, 6, '89252624', 'cip_1773824857_352.jpg', NULL, 'permis_1773824857_588.jpg', 'CH 5555', 'Moto', NULL, 9.35154206, 2.63483500, '2026-03-19 11:49:13', 5.00, 1, 1600.00, 1, 'valide', '2026-03-18 09:07:38'),
(2, 7, '89252625', 'cip_1773827038_187.jpg', '2030-05-02', 'permis_1773827038_183.jpg', 'CH 5556', 'Voiture', 'Ganou', NULL, NULL, NULL, 5.00, 1, 1600.00, 0, 'valide', '2026-03-18 09:43:59');

-- --------------------------------------------------------

--
-- Structure de la table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `commande_id` int(11) NOT NULL,
  `expediteur_id` int(11) NOT NULL,
  `contenu` text NOT NULL,
  `lu` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `messages`
--

INSERT INTO `messages` (`id`, `commande_id`, `expediteur_id`, `contenu`, `lu`, `created_at`) VALUES
(1, 1, 10, 'bonjour', 1, '2026-03-19 08:37:23'),
(2, 1, 10, 'cc', 1, '2026-03-19 09:04:17'),
(3, 2, 10, 'je ne voix pas', 1, '2026-03-23 09:10:29');

-- --------------------------------------------------------

--
-- Structure de la table `notations`
--

CREATE TABLE `notations` (
  `id` int(11) NOT NULL,
  `commande_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `livreur_id` int(11) NOT NULL,
  `note` tinyint(4) NOT NULL,
  `commentaire` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `titre` varchar(150) DEFAULT NULL,
  `message` text NOT NULL,
  `type` enum('info','succes','alerte','erreur') DEFAULT 'info',
  `lu` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `titre`, `message`, `type`, `lu`, `created_at`) VALUES
(1, 6, 'Nouvelle mission', 'Nouvelle mission #PAK-2026-1007 : Grande marcher → zongo', 'info', 1, '2026-03-19 08:37:09'),
(2, 10, 'Livraison confirmée', 'Votre colis #PAK-2026-1007 a été livré. Merci !', 'succes', 1, '2026-03-19 09:24:50'),
(3, 8, 'Nouveau litige', 'Litige déclaré sur commande #PAK-2026-1007 par mouba', 'alerte', 0, '2026-03-19 09:48:53'),
(4, 7, 'Mission assignée', 'Mission assignée par admin : PAK-2026-2206 — Grande marcher → zongo', 'info', 1, '2026-03-23 08:53:15'),
(5, 7, 'Mission assignée', 'Mission assignée par admin : PAK-2026-2489 — tian → koroborou', 'info', 1, '2026-03-23 09:14:09'),
(6, 10, 'Livraison confirmée', 'Votre colis #PAK-2026-2489 a été livré. Merci !', 'succes', 1, '2026-03-23 09:21:51'),
(7, 7, 'Nouvelle mission', 'Nouvelle mission #PAK-2026-7004 : tourou → zongo', 'info', 1, '2026-03-23 09:45:37');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telephone` varchar(20) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('client','livreur','admin') NOT NULL DEFAULT 'client',
  `type_client` enum('Particulier','Commerçant','Artisan','Pharmaceutique','Restaurateur','Autre') DEFAULT 'Particulier',
  `numero_momo` varchar(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT 'default.png',
  `statut` enum('actif','inactif','suspendu','en_attente_otp') DEFAULT 'en_attente_otp',
  `otp_code` varchar(4) DEFAULT NULL,
  `otp_expires_at` datetime DEFAULT NULL,
  `telephone_verifie` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `email`, `telephone`, `mot_de_passe`, `role`, `type_client`, `numero_momo`, `photo`, `statut`, `otp_code`, `otp_expires_at`, `telephone_verifie`, `created_at`) VALUES
(6, 'koto soule', 'soule@gmail.com', '0159542625', '$2y$10$6MkVRhoEh7fAxbDL35qB8ecrgxZrQehEpmWpDn7qoGYgED43WaRJ2', 'livreur', 'Particulier', '59 54 2624', 'livreur_1773825528_735.jpg', 'actif', NULL, NULL, 1, '2026-03-18 09:07:37'),
(7, 'sabi kadri', 'kadri@gmail.com', '0159542626', '$2y$10$4/PFY8aV4phfKkf7HcuK8OiRrjTkKmUiaD7NdRKaffz3uNgKzgEgq', 'livreur', 'Particulier', '59 54 2624', 'default.png', 'actif', NULL, NULL, 1, '2026-03-18 09:43:58'),
(8, 'KOTO Rafiou', 'raf58sakakoto@gmail.com', '0159542624', '$2y$10$zUWjUZAlDRRj5rR.pa7LneAIfVr8tdPq663o2GCgrzkYWEzHu6SXG', 'admin', 'Autre', '59 54 2624', 'default.png', 'actif', NULL, NULL, 1, '2026-03-18 11:28:31'),
(10, 'mouba', 'nouba@gmail.com', '0144270370', '$2y$10$GqYJ6h0AtamsJouPa2JPf.kz81w20XT8BQbFO9TRwh6rBwZcC9whG', 'client', 'Restaurateur', '59 54 2624', 'default.png', 'actif', NULL, NULL, 1, '2026-03-18 12:06:14');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference` (`reference`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `livreur_id` (`livreur_id`);

--
-- Index pour la table `litiges`
--
ALTER TABLE `litiges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `commande_id` (`commande_id`),
  ADD KEY `declare_par` (`declare_par`);

--
-- Index pour la table `livreurs`
--
ALTER TABLE `livreurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `npi` (`npi`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `commande_id` (`commande_id`),
  ADD KEY `expediteur_id` (`expediteur_id`);

--
-- Index pour la table `notations`
--
ALTER TABLE `notations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `commande_id` (`commande_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `livreur_id` (`livreur_id`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `telephone` (`telephone`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `commandes`
--
ALTER TABLE `commandes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `litiges`
--
ALTER TABLE `litiges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `livreurs`
--
ALTER TABLE `livreurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `notations`
--
ALTER TABLE `notations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD CONSTRAINT `commandes_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `commandes_ibfk_2` FOREIGN KEY (`livreur_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `litiges`
--
ALTER TABLE `litiges`
  ADD CONSTRAINT `litiges_ibfk_1` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`),
  ADD CONSTRAINT `litiges_ibfk_2` FOREIGN KEY (`declare_par`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `livreurs`
--
ALTER TABLE `livreurs`
  ADD CONSTRAINT `livreurs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`expediteur_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `notations`
--
ALTER TABLE `notations`
  ADD CONSTRAINT `notations_ibfk_1` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`),
  ADD CONSTRAINT `notations_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `notations_ibfk_3` FOREIGN KEY (`livreur_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
