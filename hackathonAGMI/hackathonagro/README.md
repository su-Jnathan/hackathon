# DevSquad Hackathon Agro — Jeux pédagogiques

Application PHP de mini-jeux solo pour les étudiants de Licence 1. Le projet reprend l’organisation générale, l’interface « DevSquad Hackathon Agro » et le socle de base de données du ZIP de référence, adaptés aux cours et aux cinq jeux Agro.

La charte Agro est conservée sur l’ensemble du site : logo `assets/sprout.svg`, vert feuillage, brun terre et jaune blé.

## Lancer le projet sous WAMP

1. Copie le dossier `Hackathonagro` dans `C:\wamp64\www\Hackathonagro`.
2. Lance **Apache** et **MySQL** depuis WampServer.
3. Ouvre phpMyAdmin (`http://localhost/phpmyadmin`), puis importe `db/schema.sql`. Le script crée la base `hackathon_uiya_l1`, les tables, les vues et le catalogue de jeux.
4. Vérifie les identifiants dans [`includes/db.php`](includes/db.php). Par défaut, l’application utilise `root` sans mot de passe, comme sur une installation WAMP locale classique. Si ton MySQL a un autre mot de passe, copie `includes/config.local.exemple.php` en `includes/config.local.php`, puis renseigne les valeurs locales.
5. Ouvre **http://localhost/Hackathonagro/**.

PHP 8.0 ou plus est requis, avec `pdo_mysql` et `mbstring`. `GD` est nécessaire seulement pour traiter les photos de profil. L’import SQL suppose les permissions locales permettant de créer la base et les vues.

## Pages principales

- `index.php` : accueil public.
- `inscription.php` : création du compte avec nom, prénoms, e-mail et mot de passe.
- `connexion.php` / `deconnexion.php` : connexion par e-mail et mot de passe, puis fermeture de session.
- `mot-de-passe-oublie.php` / `reinitialisation.php` : demande de réinitialisation du mot de passe.
- `admin.php` / `admin-demandes.php` : gestion et modération des demandes administrateur.
- `dashboard.php` : tableau de bord « DevSquad Hackathon Agro » repris du modèle, avec état des jeux, rang et scores.
- `jeux.php`, `classement-direct.php`, `profil.php`, `parametres.php` : jeux, classement actualisé, changement de pseudo/photo et réglages du compte.
- `agro/*.php` : pages PHP protégées des cinq jeux solo.

Les pages et les sessions sont gérées en PHP. Les styles et interactions restent dans `css/`, `js/` et `agro/`.

## Les cinq jeux

| Jeu | Cours utilisé | Contenu | Durée |
|---|---|---|---|
| **Quiz Terre vivante** | Géodynamique interne | Questions sur les couches terrestres, séismes, volcanisme et roches | 10 questions × 10 s |
| **Memory du bureau** | Informatique générale et bureautique | Associations sur le matériel, Word et Excel | 10 paires × 10 s |
| **Cell Lab** | Biologie cellulaire | Cycle cellulaire, mitose, méiose et préparation microscopique | 10 séquences × 10 s |
| **Atlas tectonique** | Géodynamique interne | Identification de limites et mouvements des plaques | 10 questions × 10 s |
| **Enquête documentaire** | Méthodologie de la recherche documentaire | Catalogues, opérateurs, mots-clés et fiabilité des sources | 10 missions × 10 s |

Les jeux sont individuels. Le catalogue partagé est défini dans `includes/jeux.php`; le contenu jouable est dans `agro/cours-games.js`. Chaque joueur n’a qu’une tentative par jeu : une tentative commencée est réservée et l’état est enregistré dans `scores_jeux`.

## Organisation utile

```text
Hackathonagro/
├── index.php, connexion.php, inscription.php, dashboard.php, ...
├── agro/                     Pages PHP et moteur des cinq jeux
├── api/                      API de score et de classement
├── includes/                 Connexion PDO, sessions, sécurité, gabarits
├── db/schema.sql             Schéma de référence adapté + données de démo
├── db/MODELE.md              Description des tables, vues et relations
├── css/                      Styles du site et du dashboard
└── js/                       Interactions des pages PHP
```

## Base de données

Le schéma conserve le socle du ZIP : comptes, sécurité, demandes de réinitialisation, catalogue, scores et vues de classement. Il ajoute les cinq entrées Agro dans `jeux` et la vue `tableau_score_agro`, utilisée pour que le classement DevSquad Hackathon Agro ne mélange pas les scores des anciennes épreuves du modèle. Les tables historiques sont conservées pour rester compatibles avec le schéma de référence.

Le script est réexécutable sans supprimer les tables ou les scores existants. Il utilise `INSERT IGNORE` ou une mise à jour du catalogue pour les données prévues à l’installation.

Le schéma fournit aussi des comptes de démonstration avec le mot de passe commun `demo12345` (exemple : `awa.demo@uiya.test`) lorsqu’aucun vrai compte n’existe encore. Avant une vraie utilisation, supprime-les :

```sql
DELETE FROM etudiants WHERE email LIKE '%.demo@uiya.test';
```

Pour remplacer le pseudo : connecte-toi, ouvre **Profil**, puis modifie le champ pseudo. Les scores et le compte restent liés à l’e-mail de connexion.

## Résolution rapide des problèmes

- **Page PHP téléchargée ou code affiché** : utilise `http://localhost/...` avec Apache WAMP, pas une ouverture directe du fichier.
- **Erreur de connexion MySQL** : vérifie que MySQL est lancé et que les identifiants dans `includes/db.php` ou `includes/config.local.php` sont corrects.
- **Jeux absents du dashboard** : importe `db/schema.sql` dans la base `hackathon_uiya_l1`.
- **Page de jeu bloquée** : connecte-toi d’abord et vérifie que la base MySQL est active.
- **Impossible d’envoyer une photo** : active l’extension PHP GD, ou utilise le site sans photo.

