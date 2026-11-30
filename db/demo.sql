-- ============================================================
--  HACKATHON UIYA — Jeu de données de DÉMONSTRATION
--
--  Remplit le classement avec 13 joueurs fictifs et leurs scores,
--  pour présenter le tableau de bord sans attendre de vrais candidats.
--
--  Import :
--      mysql -u root hackathon_uiya_l1 < db/demo.sql
--
--  Mot de passe de tous les comptes de démonstration : demo12345
--  Connexion d'exemple : awa.demo@uiya.test
--
--  Rejouable sans risque : aucun doublon n'est créé.
--
--  POUR TOUT EFFACER AVANT LA VRAIE COMPÉTITION :
--      DELETE FROM etudiants WHERE email LIKE '%.demo@uiya.test';
--  (les scores suivent automatiquement, par cascade)
-- ============================================================

USE `hackathon_uiya_l1`;

-- ------------------------------------------------------------
-- 1. Les joueurs
--    Les 7 premiers sont marqués « en ligne » (activité à l'instant),
--    les autres sont hors ligne (activité il y a une heure).
--    La présence expire après 5 minutes : rejouez ce script pour
--    les faire réapparaître en ligne pendant une démonstration.
-- ------------------------------------------------------------

INSERT INTO `etudiants` (`nom`, `prenoms`, `pseudo`, `email`, `mot_de_passe`, `filiere`, `derniere_activite`) VALUES
  ('Koné',     'Awa',     'NightFox', 'awa.demo@uiya.test',     '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Logiciel (IGL)',          UTC_TIMESTAMP()),
  ('Kouamé',   'Yao',     'Zephyr',   'yao.demo@uiya.test',     '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Cybersécurité',                 UTC_TIMESTAMP()),
  ('Diallo',   'Fatou',   'BitStorm', 'fatou.demo@uiya.test',   '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Data Science & IA',             UTC_TIMESTAMP()),
  ('Lahoban',  'Jean',    'Kernel',   'jean.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Réseaux et Télécommunications', UTC_TIMESTAMP()),
  ('Traoré',   'Samir',   'Vortex',   'samir.demo@uiya.test',   '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Informatique',            UTC_TIMESTAMP()),
  ('Aka',      'Othniel', 'Phénix',   'othniel.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Logiciel (IGL)',          UTC_TIMESTAMP()),
  ('Yéo',      'Paul',    'NullPtr',  'paul.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Cybersécurité',                 UTC_TIMESTAMP()),
  ('Bamba',    'Aminata', 'Sigma',    'aminata.demo@uiya.test', '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Data Science & IA',             UTC_TIMESTAMP() - INTERVAL 1 HOUR),
  ('Mensah',   'Kofi',    'Daemon',   'kofi.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Réseaux et Télécommunications', UTC_TIMESTAMP() - INTERVAL 1 HOUR),
  ('Cissé',    'Mariam',  'RootKid',  'mariam.demo@uiya.test',  '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Informatique',            UTC_TIMESTAMP() - INTERVAL 1 HOUR),
  ('Gbagbo',   'Serge',   'Glitch',   'serge.demo@uiya.test',   '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Génie Logiciel (IGL)',          UTC_TIMESTAMP() - INTERVAL 1 HOUR),
  ('Ouattara', 'Ines',    'Overflow', 'ines.demo@uiya.test',    '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Cybersécurité',                 UTC_TIMESTAMP() - INTERVAL 1 HOUR),
  ('Sanogo',   'Ismaël',  'ByteMe',   'ismael.demo@uiya.test',  '$2y$10$gGGkmwirBQhWU0fk.cfaPuSJMZW77IbvrrvVgTRqtx20Z2uC1ixMK', 'Data Science & IA',             UTC_TIMESTAMP() - INTERVAL 1 HOUR)
ON DUPLICATE KEY UPDATE
  `pseudo`            = VALUES(`pseudo`),
  `filiere`           = VALUES(`filiere`),
  `derniere_activite` = VALUES(`derniere_activite`);

-- ------------------------------------------------------------
-- 2. Les scores, jeu par jeu
--    Le LEFT JOIN final évite tout doublon : un score déjà présent
--    n'est pas réinséré (le déclencheur « une seule tentative » reste donc
--    satisfait et le script peut être rejoué).
-- ------------------------------------------------------------

INSERT INTO `scores_jeux` (`id_etudiant`, `id_jeu`, `points_obtenus`)
SELECT e.`id_etudiant`, j.`id_jeu`, v.`points`
FROM (
  SELECT 'awa.demo@uiya.test' AS email, 'Vrai ou Faux — Culture informatique' AS jeu, 10 AS points UNION ALL
  SELECT 'awa.demo@uiya.test',     'code_challenge',                       9  UNION ALL
  SELECT 'awa.demo@uiya.test',     'QCM Ultime',                           10 UNION ALL
  SELECT 'awa.demo@uiya.test',     'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'yao.demo@uiya.test',     'Vrai ou Faux — Culture informatique',  9  UNION ALL
  SELECT 'yao.demo@uiya.test',     'code_challenge',                       10 UNION ALL
  SELECT 'yao.demo@uiya.test',     'QCM Ultime',                           8  UNION ALL
  SELECT 'yao.demo@uiya.test',     'Chasseur de bugs C',                   9  UNION ALL

  SELECT 'fatou.demo@uiya.test',   'Vrai ou Faux — Culture informatique',  10 UNION ALL
  SELECT 'fatou.demo@uiya.test',   'code_challenge',                       8  UNION ALL
  SELECT 'fatou.demo@uiya.test',   'QCM Ultime',                           9  UNION ALL
  SELECT 'fatou.demo@uiya.test',   'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'jean.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  8  UNION ALL
  SELECT 'jean.demo@uiya.test',    'code_challenge',                       9  UNION ALL
  SELECT 'jean.demo@uiya.test',    'QCM Ultime',                           8  UNION ALL
  SELECT 'jean.demo@uiya.test',    'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'samir.demo@uiya.test',   'Vrai ou Faux — Culture informatique',  9  UNION ALL
  SELECT 'samir.demo@uiya.test',   'code_challenge',                       7  UNION ALL
  SELECT 'samir.demo@uiya.test',   'QCM Ultime',                           9  UNION ALL
  SELECT 'samir.demo@uiya.test',   'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'othniel.demo@uiya.test', 'Vrai ou Faux — Culture informatique',  7  UNION ALL
  SELECT 'othniel.demo@uiya.test', 'code_challenge',                       9  UNION ALL
  SELECT 'othniel.demo@uiya.test', 'QCM Ultime',                           7  UNION ALL
  SELECT 'othniel.demo@uiya.test', 'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'paul.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  8  UNION ALL
  SELECT 'paul.demo@uiya.test',    'code_challenge',                       8  UNION ALL
  SELECT 'paul.demo@uiya.test',    'QCM Ultime',                           6  UNION ALL
  SELECT 'paul.demo@uiya.test',    'Chasseur de bugs C',                   8  UNION ALL

  SELECT 'aminata.demo@uiya.test', 'Vrai ou Faux — Culture informatique',  9  UNION ALL
  SELECT 'aminata.demo@uiya.test', 'code_challenge',                       6  UNION ALL
  SELECT 'aminata.demo@uiya.test', 'QCM Ultime',                           7  UNION ALL
  SELECT 'aminata.demo@uiya.test', 'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'kofi.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  6  UNION ALL
  SELECT 'kofi.demo@uiya.test',    'code_challenge',                       8  UNION ALL
  SELECT 'kofi.demo@uiya.test',    'QCM Ultime',                           8  UNION ALL
  SELECT 'kofi.demo@uiya.test',    'Chasseur de bugs C',                   6  UNION ALL

  SELECT 'mariam.demo@uiya.test',  'Vrai ou Faux — Culture informatique',  7  UNION ALL
  SELECT 'mariam.demo@uiya.test',  'code_challenge',                       7  UNION ALL
  SELECT 'mariam.demo@uiya.test',  'QCM Ultime',                           7  UNION ALL
  SELECT 'mariam.demo@uiya.test',  'Chasseur de bugs C',                   6  UNION ALL

  SELECT 'serge.demo@uiya.test',   'Vrai ou Faux — Culture informatique',  6  UNION ALL
  SELECT 'serge.demo@uiya.test',   'code_challenge',                       6  UNION ALL
  SELECT 'serge.demo@uiya.test',   'QCM Ultime',                           6  UNION ALL
  SELECT 'serge.demo@uiya.test',   'Chasseur de bugs C',                   7  UNION ALL

  SELECT 'ines.demo@uiya.test',    'Vrai ou Faux — Culture informatique',  5  UNION ALL
  SELECT 'ines.demo@uiya.test',    'code_challenge',                       7  UNION ALL
  SELECT 'ines.demo@uiya.test',    'Chasseur de bugs C',                   6  UNION ALL

  SELECT 'ismael.demo@uiya.test',  'Vrai ou Faux — Culture informatique',  4  UNION ALL
  SELECT 'ismael.demo@uiya.test',  'QCM Ultime',                           5
) v
JOIN `etudiants` e ON e.`email` = v.`email`
JOIN `jeux` j ON j.`nom_jeu` = v.`jeu`
LEFT JOIN `scores_jeux` s ON s.`id_etudiant` = e.`id_etudiant` AND s.`id_jeu` = j.`id_jeu`
WHERE s.`id_score` IS NULL;

SELECT CONCAT(COUNT(*), ' joueurs de démonstration en base') AS `Démonstration`
FROM `etudiants` WHERE `email` LIKE '%.demo@uiya.test';
