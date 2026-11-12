### Base de Données - Compétition de Jeux L1 (UIYA)

Base de données relationnelle conçue pour gérer la compétition individuelle de jeux éducatifs destinée aux étudiants de Licence 1 de l'Université Internationale de Yamoussoukro (UIYA).

## 📋 Fonctionnement de la compétition

Phase de Qualifications : Chaque étudiant de L1 participe individuellement aux jeux conçus par les organisateurs et accumule des points par jeu.

Tableau de score (Leaderboard) : Les points obtenus sur chaque jeu sont additionnés en temps réel.

Sélection du Top 10 : Seuls les 10 premiers étudiants du classement général sont retenus pour disputer l'étape finale.

🗄️ Schéma de la Base de Données
La base de données hackathon_uiya_l1 repose sur 3 tables simples :

+------------------+       +--------------------+       +------------------+
|    etudiants     |       |    scores_jeux     |       |       jeux       |
+------------------+       +--------------------+       +------------------+
| PK id_etudiant   |<------| FK id_etudiant     |   +-->| PK id_jeu        |
|    matricule     |       | FK id_jeu          |---+   |    nom_jeu       |
|    nom           |       |    points_obtenus  |       |    points_max    |
|    prenoms       |       +--------------------+       |    phase         |
|    filiere       |                                    +------------------+
|    qualifie_finale|
+------------------+


## 📊 Vues SQL (Tableaux de Score)
Trois vues sont disponibles pour faciliter l'affichage dans votre application :

tableau_score : Classement général des qualifications (Rang, id_etudiant, matricule, Candidat, filiere, Total_Points, Statut : 'QUALIFIÉ' ou 'NON RETENU').

top_10_finalistes : Extrait uniquement les 10 premiers candidats qualifiés pour la finale.

tableau_score_finale : Classement final basé uniquement sur les jeux de la phase 'Finale'.

## 🚀 Installation et Utilisation
1. Importer la base de données
Exécutez le fichier SQL dans votre terminal MySQL/MariaDB ou via phpMyAdmin :

mysql -u root -p < hackathon_uiya_l1.sql

2. Requêtes utiles pour l'application
Enregistrer le score d'un étudiant sur un jeu :

INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus)
VALUES (1, 2, 130);

Afficher le tableau de score général :

SELECT * FROM tableau_score;

Récupérer la liste des 10 finalistes :

SELECT * FROM top_10_finalistes;

Afficher le classement de l'étape finale :

SELECT * FROM tableau_score_finale;
