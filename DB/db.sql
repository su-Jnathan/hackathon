CREATE DATABASE hackathon_uiya_l1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hackathon_uiya_l1;

CREATE TABLE etudiants (
    id_etudiant INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenoms VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    filiere VARCHAR(50) NOT NULL,
    statut_competition ENUM('En competition', 'Qualifie Finale', 'Elimine') DEFAULT 'En competition',
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE jeux (
    id_jeu INT AUTO_INCREMENT PRIMARY KEY,
    nom_jeu VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    concepteur VARCHAR(100),
    points_max INT NOT NULL,
    phase ENUM('Qualifications', 'Finale') NOT NULL DEFAULT 'Qualifications'
) ENGINE=InnoDB;

CREATE TABLE scores_jeux (
    id_score INT AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT NOT NULL,
    id_jeu INT NULL,
    points_obtenus INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant)
    FOREIGN KEY (id_jeu) REFERENCES jeux(id_jeu) ON DELETE CASCADE
) ENGINE=InnoDB;