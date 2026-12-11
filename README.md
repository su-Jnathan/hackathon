# Hackathon UIYA — Plateforme de compétition

Plateforme web de la compétition de mini-jeux du **Hackathon UIYA, Licence 1**.
Chaque étudiant crée un compte, joue aux cinq épreuves (une seule tentative par jeu)
et marque des points. Les points s'additionnent dans un classement général : les
**10 premiers** sont qualifiés pour la finale.

Site vitrine, comptes étudiants, épreuves et classement vivent dans un seul projet,
sur une seule base de données.

---

## Installation (WAMP / MAMP / XAMPP)

1. **Placer le projet** dans le dossier web, par exemple `C:\wamp\www\hackathon`.

2. **Importer la base** — un seul fichier à exécuter :

   ```bash
   mysql -u root < db/schema.sql
   ```

   ou, dans phpMyAdmin : onglet **Importer** → `db/schema.sql`.

   Le script crée la base `hackathon_uiya_l1`, les tables, les vues, les cinq jeux
   et les 25 questions. Il est **idempotent et non destructif** : on peut le rejouer
   sans perdre une seule ligne.

3. **Vérifier les identifiants MySQL** dans [`includes/db.php`](includes/db.php)
   (par défaut `root`, sans mot de passe). Pour un compte dédié, copier
   `includes/config.local.exemple.php` en `includes/config.local.php` (voir la section 8 de `db/schema.sql`) :
   tout le projet passe par lui.

4. **Ouvrir** `http://localhost/hackathon/`.

> Besoin de PHP 8.0 ou plus, avec l'extension `pdo_mysql`.

---

## Structure

```
hackathon/
├─ index.php              Porte d'entrée : « / » → intro + choix ; « /agro/ » → accueil AGRO
├─ accueil/               Pages d'accueil (servies par index.php, jamais en direct)
│  ├─ choix.php           Vidéo d'intro, puis « Choisis ta filière »
│  ├─ igl.php             Accueil IGL (l'ancien index.php)
│  ├─ agro.php            Accueil AGRO (page de Samir)
│  └─ mine.php            Accueil MINE (page Géomine)
├─ changer-filiere.php    Retour au choix de filière (déconnecte)
├─ inscription.php        Création d'un compte étudiant
├─ connexion.php          Ouverture de session
├─ deconnexion.php
├─ mot-de-passe-oublie.php  Demande de réinitialisation (transmise à l'admin)
├─ reinitialisation.php     Nouveau mot de passe, avec un lien à usage unique
├─ admin-demandes.php       Demandes à approuver ou refuser (administrateurs)
├─ dashboard.php          ★ Tableau de bord du joueur, page d'arrivée après connexion
├─ classement-direct.php  ★ Classement en direct (scores de tous les joueurs)
├─ profil.php             ★ Pseudo, filière et photo de profil
├─ parametres.php         ★ Mot de passe et informations du compte
├─ jeux.php               Liste des épreuves + état de participation
├─ classement.php         Classement sobre de la filière (connecté)
│
├─ includes/              Socle commun
│  ├─ app.php             ★ Gabarit de l'espace joueur (barre latérale commune)
│  ├─ illustrations.php   ★ Fiches des jeux + illustrations SVG
│  ├─ db.php              Connexion PDO unique + libellés des jeux
│  ├─ auth.php            Session, comptes, présence, jeton anti-CSRF
│  ├─ espace.php          ★ Espaces /igl/ /agro/ /mine/ : filière de l'adresse, redirections
│  ├─ classement.php      Données et rendu du classement (source unique)
│  ├─ demandes.php        Demandes « mot de passe oublié » et liens
│  ├─ avatar.php          Réception et ré-encodage des photos de profil
│  └─ layout.php          En-tête et pied de page des pages PHP
│
├─ api/
│  ├─ admin.php               Supervision au format JSON (administrateurs)
│  └─ classement.php          Classement au format JSON (temps réel)
│
├─ db/
│  ├─ schema.sql          Script UNIQUE : structure et jeux
│  └─ MODELE.md           Modèle de données et requêtes utiles
│
├─ css/                   Habillage commun (style.css, dashboard.css, tableau.css…)
│  ├─ choix.css           Écran « Choisis ta filière »
│  └─ filieres/           agro.css, mine.css : couleurs des accueils ; app.css : espace joueur
├─ js/                    Scripts (js/mine/init.js : accueil Mine sans vidéo)
├─ assets/               phoenix.webp et video2.mp4 (IGL et intro), agro/sprout.svg, mine/crystal.svg,
│                          avatars/ (photos envoyées)
├─ tests/                 mot_de_passe.php (64 tests) et routeur.php (règles du .htaccess pour php -S)
│
└─ jeux/                 Un dossier par filière (voir « Filières » ci-dessous)
   ├─ jeux_IGL/           Génie logiciel
   │  ├─ vrai-ou-faux/       Quiz 15 questions · API serveur dédiée
   │  ├─ code-challenge/     Pseudocode à trous · API serveur dédiée
   │  ├─ qcm-ultime/         QCM 10 questions × 7 s
   │  ├─ chasseur-bugs-c/    Erreurs de compilation en C
   │  └─ reseau-linux/       Quiz Réseau & Linux, 10 questions × 15 s
   ├─ jeu_AGRO/           Agro : quiz, memory, cycle, parcelle, fouille (.php)
   │                         moteur agro.js · scores via enregistrer_score.php
   └─ jeu_MINE/           Mine & Géologie : quiz, memory, mohs, grisou, fouille (.php)
                             moteur mine.js · scores via php/
```

---

## Filières : un espace par filière

Trois filières concourent séparément, chacune dans son espace : **IGL** (Ingénierie du Génie
Logiciel), **AGRO** (Agronomie) et **MINE** (Mines et Géologie).

```
/                    vidéo d'intro → « Choisis ta filière » (Continuer en … / Changer de filière)
/agro/               accueil AGRO
/agro/inscription    /agro/connexion    /agro/dashboard    /agro/jeux    /agro/classement
```

Les trois espaces servent **les mêmes fichiers PHP** : le `.htaccess` retire le préfixe
(`/agro/dashboard` → `dashboard.php`) et `includes/espace.php` lit la filière dans l'adresse.
Les liens relatifs des pages restent donc d'eux-mêmes dans le bon espace. Le thème suit la
filière : attribut `data-filiere` sur `<body>`, `css/filieres/<filière>.css` pour les pages du site,
`css/filieres/app.css` pour l'espace joueur.

| Règle | Où |
|---|---|
| Compte enregistré avec `filiere = 'agro'` quand on s'inscrit dans `/agro/` | `inscription.php` |
| Connexion refusée hors de sa filière : « Ce compte appartient à la filière X. » + bouton (dit seulement après le bon mot de passe) | `connexion.php` |
| Étudiant MINE qui tape `/igl/dashboard` → `/mine/dashboard` ; visiteur sur un dashboard → connexion de la filière ; adresse sans espace → écran de choix | `espace_exiger()` |
| Jeux, scores, classements (pages, API, Top 5 de l'accueil) : ceux de la filière seulement | `jeux.filiere`, `classement_donnees()` |
| Jeu d'une autre filière : page renvoyée au dashboard, API refusée (403), score refusé par la base (trigger) | `auth_filiere_autorisee()` |
| « Changer de filière » (pied de page, barre latérale) : déconnecte et revient au choix | `changer-filiere.php` |
| Administration : toutes les filières, une à la fois (`admin.php?filiere=agro`) | `admin.php` |

Le serveur intégré de PHP ne lit pas le `.htaccess` : pour tester sans Apache,
`php -S 127.0.0.1:8000 -t . tests/routeur.php`.

### Ajouter une filière (ex. « info »)

1. `includes/db.php` : une entrée dans `FILIERES` (nom court, nom complet, accroche, icône, thème)
   et son dossier de jeux dans `FILIERES_DOSSIERS`.
2. `accueil/info.php` : sa page d'accueil ; `assets/info/` : ses images.
3. `css/filieres/info.css` (couleurs des pages du site) et un bloc `body[data-filiere="info"]`
   dans `css/filieres/app.css` (couleurs de l'espace joueur).
4. `jeux/jeu_INFO/` : ses jeux, inscrits dans `db/schema.sql` avec `filiere = 'info'`.
5. Ajouter `info` aux règles du `.htaccess` (`igl|agro|mine|info`) et de `tests/routeur.php`.

L'écran de choix, les classements, le cloisonnement et l'administration suivent tout seuls.

---

## Le parcours du joueur

```
/<filière>/ ┬─ « Inscription » ─→ inscription.php ─┐
            └─ « Connexion »   ─→ connexion.php   ─┴─→ dashboard.php
                                                          │
          barre latérale du dashboard ────────────────────┤
                                                          ├─→ jeux.php             (les 5 épreuves)
                                                          ├─→ classement-direct.php (scores en direct)
                                                          ├─→ profil.php           (pseudo, photo)
                                                          ├─→ parametres.php       (mot de passe)
                                                          └─→ deconnexion.php
```

Un visiteur qui n'est pas connecté et qui ouvre une page de jeu, le dashboard ou
les paramètres est renvoyé vers `connexion.php`, puis ramené automatiquement là où
il voulait aller.

**Quitter une épreuve ramène au dashboard**, jamais au site vitrine : les cinq
jeux renvoient vers `dashboard.php`, `jeux.php` ou `classement-direct.php` — le
joueur ne sort pas de son espace en cours de compétition.

## L'espace joueur : une seule barre latérale

Une fois connecté, le joueur reste dans la même interface : la **barre latérale
« IGL PLAY » est identique sur les cinq pages** (dashboard, jeux, classement,
profil, paramètres), avec l'entrée courante mise en évidence et la carte du
joueur en bas.

Le menu liste **Jeux, Classement et Profil**, puis Paramètres, Aide et
Déconnexion. Le tableau de bord n'y figure pas : c'est la page d'arrivée après
connexion, et **le logo « IGL PLAY » y ramène** depuis n'importe quelle page.

Elle est définie une seule fois, dans [`includes/app.php`](includes/app.php) :

```php
require __DIR__ . '/includes/app.php';
$etudiant = auth_exiger();

app_entete('Mes jeux', 'jeux');   // <head>, barre latérale, colonne centrale
app_titre('Les', 'épreuves', 'Sous-titre de la page.');
// … contenu …
app_fin_centre();
app_pied();                       // scripts et fermeture
```

Le second argument de `app_entete()` est la clé du menu à surligner
(`dashboard`, `jeux`, `classement`, `profil`, `parametres`). Ajouter une page à
l'espace joueur se résume à ces quatre appels : la navigation suit toute seule.

L'habillage vient de [`css/dashboard.css`](css/dashboard.css) (grille, barre
latérale, cartes) et de [`css/app-pages.css`](css/app-pages.css) (titres,
panneaux, formulaires des pages intérieures).

> **Feuilles de style et cache.** Tous les `<link>` et `<script>` internes
> passent par `asset()` ([`includes/db.php`](includes/db.php)), qui ajoute la
> date de modification du fichier à son adresse : `css/dashboard.css?v=1795…`.
> Le navigateur recharge donc automatiquement un fichier modifié, sans avoir à
> vider le cache. Les pages de l'espace joueur renvoient en plus un en-tête
> `Cache-Control: no-cache`, car elles affichent des données de session. Les pages publiques — accueil,
connexion, inscription, classement public — gardent le gabarit historique
[`includes/layout.php`](includes/layout.php) et la charte DevSquad.

## Le tableau de bord du joueur

Après connexion, le joueur arrive sur **`dashboard.php`** : l'interface « IGL PLAY »,
noire et orange — barre de navigation à gauche, bannière et jeux au centre.

Tout y vient de la base :

- la **bannière** fait défiler les cinq épreuves (changement toutes les 5 secondes,
  clic sur les indicateurs ou flèches du clavier). Une épreuve déjà jouée affiche le
  score obtenu à la place du bouton « Jouer maintenant » ;
- les **cartes** reprennent les jeux de la table `jeux`, avec leur catégorie, leur
  difficulté et l'état « Jouer » ou « Joué · 7/10 » pour le joueur connecté ;
- la **barre du haut** rappelle le rang et le total du joueur ; la recherche filtre
  les cartes.

Qui est en ligne et les derniers scores se consultent sur la page **Classement**.

Les illustrations des jeux sont des SVG dessinés à la main, rassemblés dans
[`includes/illustrations.php`](includes/illustrations.php) : aucune image à héberger.
Habillage dans [`css/dashboard.css`](css/dashboard.css), carrousel et recherche dans
[`js/dashboard.js`](js/dashboard.js).

## Le classement en direct

**`classement-direct.php`** affiche le classement
façon scoreboard esport, une ligne par joueur, une colonne par épreuve, le total
à droite, et un trait rouge à la limite du top 10.

- **Temps réel.** La page se met à jour toute seule, sans rechargement : elle
  interroge `api/classement.php` toutes les 5 secondes. Le rafraîchissement se
  met en pause quand l'onglet passe en arrière-plan et reprend au retour ; si le
  serveur ne répond plus, le rythme ralentit et la pastille verte passe au rouge.
- **Un seul gabarit.** Les lignes sont rendues par le serveur
  (`classement_lignes_html()` dans `includes/classement.php`) : la page et l'API
  renvoient exactement le même HTML, il n'y a donc rien à maintenir en double.
- **Qui est en ligne.** Chaque requête d'un joueur met à jour
  `etudiants.derniere_activite`. Au-delà de **5 minutes** sans activité, il n'est
  plus compté comme connecté. Le filtre « En ligne / Tous » bascule entre les deux
  listes sans nouvel appel réseau.
- **Repères visuels.** Or, argent et bronze sur les trois premiers rangs, ligne
  orange pour le joueur connecté, lignes rouges sous la barre de qualification,
  point vert pour les joueurs connectés.

Réglages : l'intervalle est l'attribut `data-intervalle` de `classement-direct.php`,
le délai de présence la constante `AUTH_PRESENCE_MINUTES` (`includes/auth.php`),
et le nombre de qualifiés `CLASSEMENT_FINALISTES` (`includes/classement.php`).

## Le profil du joueur

Sur **`profil.php`**, chaque joueur choisit son **pseudo** (3 à 20 caractères,
unique) et sa **photo de profil**. Le pseudo remplace « prénoms nom » partout :
tableau de bord, classement, accueil. Sans photo, ses initiales s'affichent sur
un fond coloré tiré de son identifiant.

Les photos sont **décodées puis ré-encodées par GD** en JPEG 256 × 256 recadré au
carré : le fichier servi est donc forcément une image, et rien de ce qu'envoie le
navigateur (nom, extension, type déclaré) n'est repris. Limite : 2 Mo, formats
JPEG, PNG ou WebP. Les fichiers arrivent dans `assets/avatars/` sous un nom tiré
au sort, et l'ancienne photo est supprimée à chaque remplacement.

> L'extension PHP **GD** est nécessaire pour les photos. Sans elle, tout le reste
> fonctionne et l'envoi affiche un message clair.

## Les cinq épreuves

| Épreuve | Principe | Barème | Conception |
|---|---|---|---|
| **Vrai ou Faux** | 15 affirmations, 10 s chacune, chrono et correction côté serveur | 10 pts | Othniel |
| **Code Challenge** | 10 algorithmes à trous en pseudocode, 30 s par question, sorties de page surveillées | 10 pts | Paul |
| **QCM Ultime** | 10 questions, 7 s chacune, sans retour en arrière | 10 pts | Samir |
| **Chasseur de bugs C** | Trouver l'erreur de compilation dans 10 bouts de code C, 3 vies | 10 pts | Jean Lahoban |
| **Quiz Réseau & Linux** | Commandes Linux, ports, Windows et Linux : 10 questions, 15 s chacune, 2 pts par bonne réponse | 20 pts | — |

Les épreuves ne sont pas écrites en dur dans les pages : elles viennent de la table
`jeux` (nom, description, barème, dossier). Ajouter une épreuve = ajouter une ligne.

---

## Règles appliquées par le code

- **Une seule tentative par jeu.** Garantie à trois niveaux : contrainte
  `uq_etudiant_jeu` sur `scores_jeux`, déclencheur `trg_scores_tentatives`
  (colonne `jeux.tentatives_max`), et vérification dans chaque jeu avant de lancer
  une partie.
- **Le candidat vient toujours de la session.** Aucun jeu n'envoie d'`id_etudiant`
  depuis le navigateur : impossible de marquer des points au nom d'un autre.
- **Les bonnes réponses ne quittent jamais le serveur** avant la validation :
  le HTML et le JavaScript ne les contiennent pas.
- **Les chronos sont mesurés côté serveur**, avec une tolérance réseau.
- **Mots de passe hachés** (`password_hash`), requêtes préparées, jeton anti-CSRF
  sur les formulaires, sorties échappées.

---

## À régler avant le jour J

| Réglage | Fichier | Valeur actuelle |
|---|---|---|
| Date du compte à rebours | [`js/main.js`](js/main.js) (`EVENT_DATE`) | 21 novembre 2026, 09:30 |
| Fenêtre d'ouverture de Code Challenge | table `cc_config` (voir `db/schema.sql`) | 01/11/2026 → 31/12/2026 (large, pour les tests) |
| Nombre de qualifiés pour la finale | [`includes/classement.php`](includes/classement.php) (`CLASSEMENT_FINALISTES`) | 10 |
| Rythme du temps réel | [`classement-direct.php`](classement-direct.php) (`data-intervalle`) | 5 000 ms |
| Délai avant « hors ligne » | [`includes/auth.php`](includes/auth.php) (`AUTH_PRESENCE_MINUTES`) | 5 minutes |
| Identifiants MySQL | `includes/config.local.php` (non versionné) | `root`, sans mot de passe |

Pour resserrer la fenêtre de Code Challenge :

```sql
UPDATE cc_config SET ouverture = '2026-11-21 09:30:00', fermeture = '2026-11-21 10:30:00' WHERE id = 1;
```

> Les heures de la base sont en **UTC**, soit l'heure de la Côte d'Ivoire.

---

## Mise en ligne

**Ce qu'on envoie sur le serveur** : l'archive produite par Git, sans les tests ni la
documentation (liste dans `.gitattributes`) :

```bash
git archive --format=zip -o hackathon.zip HEAD
```

Ne partent pas non plus : `includes/config.local.php` (identifiants de votre machine),
`assets/avatars/*` (photos de test) et `.vscode/` (ignorés par Git).

**Sur le serveur :**

1. Apache avec `AllowOverride All` (le `.htaccess` route `/igl/`, `/agro/`, `/mine/` et
   protège `db/`, `includes/`, les banques de questions) et PHP 8 avec PDO MySQL et GD.
2. Importer `db/schema.sql`, puis créer le compte MySQL à droits minimaux (section 7 du script).
3. Copier `includes/config.local.exemple.php` en `includes/config.local.php` et y mettre
   l'hôte, la base, ce compte MySQL et l'adresse publique du site (`url`, utilisée pour les
   liens « mot de passe oublié »).
4. Activer HTTPS.
5. Créer le premier administrateur : s'inscrire, puis
   `UPDATE etudiants SET role = 'admin' WHERE email = '…';`
6. Régler la fenêtre d'ouverture de Code Challenge (table `cc_config`, voir plus haut) :
   elle est large par défaut, pour les tests.
7. Faire une sauvegarde de la base et vérifier qu'elle se restaure.

## Dépannage

| Symptôme | Cause probable |
|---|---|
| « La base de données n'est pas accessible » | MySQL arrêté, ou identifiants à corriger dans `includes/db.php` |
| « Jeu introuvable dans la table jeux » | `db/schema.sql` pas encore importé |
| Un jeu renvoie sans cesse à la connexion | Cookies de session bloqués par le navigateur |
| « L'épreuve n'est pas encore ouverte » | Fenêtre `cc_config` fermée (Code Challenge) |

---

## Équipe

Projet collectif des étudiants de Licence 1 — Université Internationale de Yamoussoukro,
édition 2026. Site et quiz : Othniel · Code Challenge : Paul · QCM Ultime : Samir ·
Chasseur de bugs : Jean Lahoban.


le dashboard n'est apas une page

## Mot de passe oublié

1. Le joueur clique sur « J'ai oublié mon mot de passe » et donne son e-mail ou son pseudo.
2. L'administrateur voit un badge dans le menu. Il vérifie l'identité de la personne, puis approuve ou refuse.
3. S'il approuve, un lien s'affiche **une seule fois** : il le transmet au joueur (usage unique, 30 minutes).
4. Le joueur choisit son nouveau mot de passe ; ses autres sessions se ferment.

Base déjà installée : rejouer `db/schema.sql` (aucune donnée n'est supprimée).
Si l'administrateur ouvre le site par `localhost`, renseigner `url` dans `includes/config.local.php`.
Un administrateur ne peut pas approuver sa propre demande : prévoir au moins deux comptes administrateurs.

| Réglage | Fichier |
|---|---|
| `PASSWORD_MIN_LENGTH` (8), `PASSWORD_MOTIF` (lettre, chiffre, caractère spécial) | `includes/securite.php` |
| `LIEN_MINUTES` (30), `DEMANDES_MAX_PAR_IP` (10 par heure) | `includes/demandes.php` |

Tests (base jetable, sans toucher aux données) : `php tests/mot_de_passe.php`.

## Sécurité

- `includes/securite.php` : en-têtes HTTP, origine des requêtes, limitation des essais, règles de mot de passe.
- `includes/epreuve.php` : corrige les quiz côté serveur ; le navigateur n'envoie jamais de score.
- `.htaccess` : bloque `.git`, `db/`, `includes/` et les banques de questions (Apache, `AllowOverride All`).
- Avant la mise en ligne : HTTPS, compte MySQL dédié, sauvegarde testée (voir « Mise en ligne »).
