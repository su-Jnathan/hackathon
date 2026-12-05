# Modèle de données — `hackathon_uiya_l1`

La base reprend le modèle relationnel du ZIP `hackathon (2).zip` : comptes étudiants, catalogue, scores, sécurité et classement. Elle ajoute le catalogue Agro des cinq jeux issus des cours. Les tables des anciennes épreuves sont gardées pour conserver le modèle de référence; l’interface adaptée ne les affiche pas et le classement Agro les exclut.

## Installation

Importer [`schema.sql`](schema.sql) dans phpMyAdmin ou le client MySQL. Le fichier crée la base `hackathon_uiya_l1`, installe les tables et vues, synchronise les cinq entrées Agro et prépare les données de démonstration. Il est conçu pour être réimporté sans supprimer les tables ni les scores existants.

## Relations principales

```text
etudiants 1 ─────── * scores_jeux * ─────── 1 jeux
     │                                         │
     ├── * demandes_mot_de_passe               └── catalogue des jeux historiques et Agro
     └── présence, pseudo, avatar, filière

scores_jeux : une ligne par étudiant et jeu (UNIQUE id_etudiant + id_jeu)
```

### Tables communes

| Table | Rôle |
|---|---|
| `etudiants` | Compte, e-mail de connexion, empreinte du mot de passe, pseudo, avatar, filière, statut et dernière activité. |
| `jeux` | Catalogue, description, barème, phase, nombre d’essais autorisé et chemin PHP. Les cinq chemins Agro commencent par `agro/`. |
| `scores_jeux` | Score, bonnes réponses, durée et date d’enregistrement; relie le joueur au jeu. |
| `securite_tentatives` | Compteurs utilisés pour limiter les essais sensibles. |
| `demandes_mot_de_passe` | Demandes de réinitialisation et liens à usage unique. |

Le pseudo est facultatif et unique. L’e-mail reste l’identifiant de connexion; modifier le pseudo dans `profil.php` ne change pas le compte. Les mots de passe sont stockés sous forme d’empreintes `password_hash()`.

### Jeux Agro reliés au catalogue

| Clé | Nom dans `jeux` | Cours | Chemin PHP | Étapes et temps |
|---|---|---|---|---|
| `quiz` | Quiz Terre vivante | Géodynamique interne | `agro/quiz.php` | 10 questions × 10 s |
| `memory` | Memory du bureau | Informatique générale et bureautique | `agro/memory.php` | 10 paires × 10 s |
| `cycle` | Cell Lab | Biologie cellulaire | `agro/cycle.php` | 10 séquences × 10 s |
| `parcelle` | Atlas tectonique | Géodynamique interne | `agro/parcelle.php` | 10 questions × 10 s |
| `fouille` | Enquête documentaire | Méthodologie de la recherche documentaire | `agro/fouille.php` | 10 missions × 10 s |

Les pages de jeu sont réservées aux comptes connectés. L’API de score récupère le joueur depuis la session; le navigateur ne transmet pas d’identifiant étudiant. À son démarrage, une tentative est réservée dans `scores_jeux`. La clé unique et le déclencheur `trg_scores_tentatives` empêchent de recommencer un jeu déjà réservé ou joué.

Le contenu des cinq nouveaux jeux est centralisé dans `agro/cours-games.js`; leurs métadonnées, noms et chemins sont centralisés dans `includes/jeux.php`. Les tables spécialisées `quiz_*` et `cc_*` présentes dans le modèle du ZIP restent disponibles pour compatibilité, mais ces tables historiques ne servent pas aux cinq défis Agro.

## Classements

| Vue | Usage |
|---|---|
| `tableau_score` | Classement général du modèle source, conservé avec ses épreuves historiques. |
| `tableau_score_agro` | Classement de l’application adaptée; agrège uniquement les lignes `jeux.chemin LIKE 'agro/%'`. |
| `top_10_finalistes` | Vue de qualification conservée du modèle source. |
| `tableau_score_finale` | Scores des jeux de phase « Finale », conservés du modèle source. |
| `cc_classement` | Classement de l’ancienne épreuve Code Challenge. |

Le dashboard, la page de jeux et le classement affichent uniquement les cinq jeux Agro. Les totaux sont calculés à partir de `tableau_score_agro` et des scores dont le chemin est Agro.

## Requêtes utiles

```sql
-- Vérifier le catalogue Agro
SELECT nom_jeu, points_max, tentatives_max, chemin
FROM jeux
WHERE chemin LIKE 'agro/%'
ORDER BY id_jeu;

-- Classement utilisé par l’application adaptée
SELECT candidat, filiere, total_points, jeux_joues
FROM tableau_score_agro
ORDER BY total_points DESC, jeux_joues DESC, candidat;

-- Scores d’un étudiant pour les cinq jeux
SELECT j.nom_jeu, s.points_obtenus, s.date_enregistrement
FROM scores_jeux s
JOIN jeux j ON j.id_jeu = s.id_jeu
WHERE s.id_etudiant = 1 AND j.chemin LIKE 'agro/%'
ORDER BY j.id_jeu;

-- Retirer les comptes fictifs de démonstration
DELETE FROM etudiants WHERE email LIKE '%.demo@uiya.test';
```

## Démonstration

Le schéma installe 13 joueurs fictifs et des scores lorsque la base ne contient pas encore de compte réel. Le mot de passe commun est `demo12345`; l’exemple de compte est `awa.demo@uiya.test`. Supprime ces comptes avant d’ouvrir la plateforme à de vrais joueurs. Les contraintes de suppression en cascade enlèvent leurs scores liés.

