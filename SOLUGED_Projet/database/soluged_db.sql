-- Base de données SOLUGED (BEAC / DAQSO)
-- Compatible WampServer (MySQL / MariaDB)

CREATE DATABASE IF NOT EXISTS `soluged_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `soluged_db`;

CREATE TABLE IF NOT EXISTS `rubriques` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `libelle` VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `matricule` VARCHAR(50) NOT NULL UNIQUE,
  `nom_complet` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `code_acces` VARCHAR(255) NOT NULL,
  `role` ENUM('administrateur', 'economiste_archiviste', 'economiste_consultant') NOT NULL,
  `actif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre` VARCHAR(255) NOT NULL,
  `annee` YEAR NOT NULL,
  `rubrique_id` INT NOT NULL,
  `pays` ENUM('CAMEROUN', 'CONGO', 'GABON', 'GUINEE_EQUATORIALE', 'REPUBLIQUE_CENTRAFRICAINE', 'TCHAD') NOT NULL,
  `chemin_fichier` VARCHAR(255) NOT NULL,
  `utilisateur_id` INT NOT NULL,
  `date_ajout` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_doc_rubrique` FOREIGN KEY (`rubrique_id`) REFERENCES `rubriques`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_doc_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `journal_activite` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `utilisateur_id` INT NOT NULL,
  `action` VARCHAR(255) NOT NULL,
  `entite` VARCHAR(100) NOT NULL,
  `date_action` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_journal_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO `rubriques` (`id`, `libelle`) VALUES
(1, 'Économie et Finances'),
(2, 'Politique Monétaire'),
(3, 'Audit et Qualité (DAQSO)'),
(4, 'Statistiques et Études'),
(5, 'Supervision Bancaire');

INSERT IGNORE INTO `utilisateurs` (`id`, `matricule`, `nom_complet`, `email`, `code_acces`, `role`, `actif`) VALUES
(1, 'BEAC-ADM-001', 'Administrateur DAQSO', 'admin@beac.int', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrateur', 1),
(2, 'BEAC-ARC-002', 'Économiste Archiviste Libreville', 'archiviste@beac.int', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'economiste_archiviste', 1),
(3, 'BEAC-CON-003', 'Économiste Consultant CEMAC', 'consultant@beac.int', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'economiste_consultant', 1);

INSERT IGNORE INTO `documents` (`id`, `titre`, `annee`, `rubrique_id`, `pays`, `chemin_fichier`, `utilisateur_id`) VALUES
(1, 'Rapport sur la politique monétaire et réserves de change CEMAC', 2026, 2, 'GABON', 'uploads/exemple_document_beac.txt', 2),
(2, 'Note de conjoncture économique et financière - Cameroun', 2026, 1, 'CAMEROUN', 'uploads/exemple_document_beac.txt', 2),
(3, 'Audit interne des systèmes de paiement SYGMA / SYSTAC', 2025, 3, 'CONGO', 'uploads/exemple_document_beac.txt', 1),
(4, 'Bilan macroéconomique annuel - Guinée Équatoriale', 2025, 4, 'GUINEE_EQUATORIALE', 'uploads/exemple_document_beac.txt', 2),
(5, 'Synthèse des opérations de refinancement bancaire', 2024, 5, 'TCHAD', 'uploads/exemple_document_beac.txt', 2);

INSERT IGNORE INTO `journal_activite` (`id`, `utilisateur_id`, `action`, `entite`) VALUES
(1, 1, 'Initialisation de la base de données SOLUGED', 'Système'),
(2, 2, 'Indexation initiale du fonds documentaire Tri-Axe', 'Document');
