-- Installation non destructive : crée les tables si elles n'existent pas déjà.
CREATE DATABASE IF NOT EXISTS hackathon_uiya_l1
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE hackathon_uiya_l1;

CREATE TABLE IF NOT EXISTS equipes (
  id_equipe INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_equipe VARCHAR(80) NOT NULL,
  code_invitation CHAR(8) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_equipe),
  UNIQUE KEY uq_equipes_code_invitation (code_invitation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS etudiants (
  id_etudiant INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_equipe INT UNSIGNED NOT NULL,
  prenom VARCHAR(80) NOT NULL,
  nom VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  statut_competition ENUM('Actif', 'Elimine') NOT NULL DEFAULT 'Actif',
  inscrit_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_etudiant),
  UNIQUE KEY uq_etudiants_email (email),
  KEY idx_etudiants_equipe (id_equipe),
  CONSTRAINT fk_etudiants_equipe
    FOREIGN KEY (id_equipe) REFERENCES equipes (id_equipe)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jeux (
  id_jeu INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_jeu VARCHAR(150) NOT NULL,
  points_max TINYINT UNSIGNED NOT NULL DEFAULT 10,
  PRIMARY KEY (id_jeu),
  UNIQUE KEY uq_jeux_nom (nom_jeu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scores_jeux (
  id_score BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_etudiant INT UNSIGNED NOT NULL,
  id_jeu INT UNSIGNED NOT NULL,
  points_obtenus TINYINT UNSIGNED NOT NULL DEFAULT 0,
  statut_partie ENUM('en_cours', 'terminee') NOT NULL DEFAULT 'en_cours',
  commence_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  termine_le TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id_score),
  UNIQUE KEY uq_etudiant_jeu (id_etudiant, id_jeu),
  KEY idx_scores_jeu_points (id_jeu, points_obtenus),
  CONSTRAINT fk_scores_etudiant
    FOREIGN KEY (id_etudiant) REFERENCES etudiants (id_etudiant)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_scores_jeu
    FOREIGN KEY (id_jeu) REFERENCES jeux (id_jeu)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO jeux (nom_jeu, points_max) VALUES
  ('Quiz Géodynamique', 10),
  ('Memory Informatique', 10),
  ('Protocole de labo', 10),
  ('Zone sismique', 10),
  ('Chasse aux sources', 10);
