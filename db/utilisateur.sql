-- Compte MySQL à droits minimaux pour le site (au lieu de root).
-- 1. Remplacer A_REMPLACER par un mot de passe long et aléatoire.
-- 2. Exécuter ce script en root.
-- 3. Reporter le même mot de passe dans includes/config.local.php.
CREATE USER IF NOT EXISTS 'hackathon_app'@'localhost' IDENTIFIED BY 'A_REMPLACER';
GRANT SELECT, INSERT, UPDATE, DELETE ON `hackathon_uiya_l1`.* TO 'hackathon_app'@'localhost';
