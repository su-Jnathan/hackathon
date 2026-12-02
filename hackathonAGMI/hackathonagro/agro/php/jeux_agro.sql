-- À exécuter une fois : ajoute les 5 jeux Agronomie (10 points max chacun).
-- Adapte les colonnes si ta table `jeux` en possède d'autres.
INSERT INTO jeux (nom_jeu, points_max) VALUES
  ('Quiz Agro', 10),
  ('Memory Cultures', 10),
  ('Cycle de culture', 10),
  ('Parcelle saine', 10),
  ('Récolte au champ', 10);

-- Les anciens jeux « Mine & Géologie » ne sont plus utilisés. Pour les retirer de la table `jeux`
-- (seulement si aucun score n'y est rattaché, sinon la clé étrangère refusera) :
-- DELETE FROM jeux WHERE nom_jeu IN ('Quiz Géologie','Memory Minéraux','Échelle de Mohs','Galerie Grisou','Fouille au filon');
