# Modèle de données — `hackathon_uiya_l1`

Base de la compétition individuelle de jeux éducatifs des étudiants de Licence 1
de l'Université Internationale de Yamoussoukro (UIYA).

Tout s'installe avec un seul script, idempotent et non destructif :

```bash
mysql -u root < db/schema.sql
```

---

## Fonctionnement de la compétition

1. **Inscription** — chaque étudiant crée un compte (`etudiants`).
2. **Qualifications** — il joue aux cinq épreuves, **une seule tentative par jeu**.
   Chaque partie terminée écrit une ligne dans `scores_jeux`.
3. **Classement** — les points de tous les jeux s'additionnent en temps réel
   (vue `tableau_score`).
4. **Finale** — les 10 premiers sont retenus (vue `top_10_finalistes`), et leurs
   parties de phase « Finale » alimentent `tableau_score_finale`.

---

## Socle commun

```
+----------------------+          +----------------------+          +--------------------+
|       etudiants      |          |     scores_jeux      |          |        jeux        |
+----------------------+          +----------------------+          +--------------------+
| PK id_etudiant       |<---------| FK id_etudiant       |     +--->| PK id_jeu          |
|    nom               |          | FK id_jeu            |-----+    |    nom_jeu  UNIQUE |
|    prenoms           |          | FK id_partie   (quiz)|          |    description     |
|    pseudo     UNIQUE |          |    points_obtenus    |          |    concepteur      |
|    avatar            |          |    score_dix         |          |    points_max      |
|    email      UNIQUE |          |    bonnes_reponses   |          |    phase           |
|    mot_de_passe      |          |    temps_total_ms    |          |    tentatives_max  |
|    filiere           |          |    date_enregistrem. |          |    chemin          |
|    statut_competition|          +----------------------+          +--------------------+
|    date_inscription  |           UNIQUE (id_etudiant, id_jeu)
|    derniere_activite |
+----------------------+
```

- `etudiants.mot_de_passe` contient une **empreinte `password_hash()`**, jamais un
  mot de passe en clair.
- `etudiants.pseudo` est le nom affiché au classement (unique, facultatif) et
  `etudiants.avatar` le chemin de la photo de profil, relatif à la racine du site.
  Quand le pseudo est vide, les vues affichent « prénoms nom ».
- `etudiants.derniere_activite` est rafraîchie à chaque requête du joueur : c'est
  elle qui alimente la liste « en ligne » du tableau de bord (5 minutes de marge).
- `demandes_mot_de_passe` garde les demandes de réinitialisation : statut, administrateur,
  dates et **empreinte** du lien. `uq_attente` n'autorise qu'une demande en attente par compte.
- `scores_jeux.uq_etudiant_jeu` est la contrainte qui applique la règle
  « une seule tentative par jeu ». Le déclencheur `trg_scores_tentatives` la double
  en s'appuyant sur `jeux.tentatives_max`.
- `jeux.chemin` indique le dossier de l'épreuve (`jeux/jeux_IGL/vrai-ou-faux/`…) : c'est ce
  qui permet à `jeux.php` de construire la liste sans rien coder en dur.
- Les colonnes `score_dix`, `bonnes_reponses` et `temps_total_ms` ne sont remplies
  que par le quiz « Vrai ou Faux », qui a besoin d'un détail plus fin.

## Tables propres aux jeux

| Jeu | Tables | Rôle |
|---|---|---|
| Vrai ou Faux | `quiz_questions`, `quiz_parties`, `quiz_reponses` | banque de 15 questions, parties en cours (jeton + chrono serveur), réponses |
| Code Challenge | `cc_questions`, `cc_tentatives`, `cc_reponses`, `cc_evenements`, `cc_config` | 10 questions à trous, tentative unique, journal anti-triche, fenêtre horaire |

Les trois autres jeux (QCM Ultime, Chasseur de bugs C, Quiz Réseau & Linux) n'ont pas de table dédiée :
leurs questions sont dans `questions.php`, côté serveur, et `includes/epreuve.php` corrige et enregistre le score.

---

## Vues de classement

| Vue | Contenu |
|---|---|
| `tableau_score` | Classement général : `candidat` (pseudo ou prénoms nom), `avatar`, `filiere`, `derniere_activite`, `total_points`, `jeux_joues`. Un étudiant sans partie y figure avec 0 point. |
| `top_10_finalistes` | Les 10 premiers de `tableau_score`. |
| `tableau_score_finale` | Même principe, limité aux jeux de phase `Finale`. |
| `cc_classement` | Classement interne de Code Challenge, avec départage (score, bonnes réponses 8-10, temps). |

Les vues n'utilisent **aucune fonction de fenêtrage** : elles fonctionnent sur
MySQL 5.7 comme sur MySQL 8. Le rang est calculé à l'affichage, côté PHP.

---

## Requêtes utiles

```sql
-- Classement général
SELECT * FROM tableau_score ORDER BY total_points DESC, jeux_joues DESC;

-- Les finalistes
SELECT * FROM top_10_finalistes;

-- Scores d'un étudiant, jeu par jeu
SELECT j.nom_jeu, s.points_obtenus, s.date_enregistrement
FROM scores_jeux s JOIN jeux j ON j.id_jeu = s.id_jeu
WHERE s.id_etudiant = 1;

-- Taux de réussite par question du quiz
SELECT q.enonce,
       ROUND(100 * AVG(r.est_correcte)) AS pourcentage_reussite,
       COUNT(*) AS reponses
FROM quiz_reponses r JOIN quiz_questions q ON q.id_question = r.id_question
GROUP BY q.id_question, q.enonce
ORDER BY pourcentage_reussite ASC;

-- Qui est en ligne (même règle que le tableau de bord : 5 minutes)
SELECT candidat, derniere_activite
FROM tableau_score
WHERE derniere_activite >= UTC_TIMESTAMP() - INTERVAL 5 MINUTE
ORDER BY derniere_activite DESC;

-- Ouvrir ou fermer l'épreuve Code Challenge (heures UTC)
UPDATE cc_config SET ouverture = '2026-11-21 09:30:00', fermeture = '2026-11-21 10:30:00' WHERE id = 1;

-- Marquer les qualifiés après les qualifications
UPDATE etudiants SET statut_competition = 'Qualifie Finale'
WHERE id_etudiant IN (SELECT id_etudiant FROM top_10_finalistes);
```

---

## Données de démonstration

La section 7 de `db/schema.sql` ajoute 13 joueurs fictifs avec leurs scores, pour présenter le
tableau de bord avant l'arrivée des vrais candidats. Elle ne
fait rien dès qu'un vrai compte existe.

Tous leurs e-mails se terminent par `.demo@uiya.test`, ce qui rend le ménage
immédiat :

```sql
DELETE FROM etudiants WHERE email LIKE '%.demo@uiya.test';
```

## Remise à zéro avant la compétition

À n'exécuter **qu'avant le jour J** : ces commandes effacent les parties de test.

```sql
DELETE FROM scores_jeux;
DELETE FROM quiz_parties;   -- supprime aussi quiz_reponses (cascade)
DELETE FROM cc_tentatives;  -- supprime aussi cc_reponses et cc_evenements (cascade)
DELETE FROM etudiants;      -- supprime les comptes de test
```

Les photos de profil restent sur le disque après la suppression des comptes :
videz aussi `assets/avatars/` si vous repartez de zéro.
