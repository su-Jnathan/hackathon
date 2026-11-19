<?php
/**
 * config.php — réglages et outils communs du jeu « Code Challenge Evolution ».
 * À adapter : identifiants de la base, clé de session de la plateforme, MODE_DEV.
 * Conseil : en production, placer ce fichier hors du dossier public du site.
 */

// --- Base de données (à adapter) ---
const DB_HOTE         = '127.0.0.1';
const DB_PORT         = 3306;
const DB_NOM          = 'uiya_hackaton';
const DB_UTILISATEUR  = 'root';
const DB_MOT_DE_PASSE = '';

// --- Règles du jeu ---
const NOM_JEU         = 'code_challenge'; // nom exact du jeu dans la table jeux
const NB_QUESTIONS    = 10;
const SORTIES_MAX     = 3;     // 3e sortie de page = fin de l'épreuve
const TOLERANCE_S     = 1.0;   // marge (secondes) pour le délai réseau
const RETOUR_IMMEDIAT = false; // true : le serveur dit juste/faux après chaque réponse

// --- Plateforme ---
const CLE_SESSION     = 'id_etudiant'; // clé de session posée par la page de connexion de l'équipe
const URL_CONNEXION   = 'index.html';  // où renvoyer un visiteur non connecté
const MODE_DEV        = true;          // true : test avec code_challenge.php?etudiant=ID, sans fenêtre horaire. METTRE false LE JOUR J

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

/** Connexion PDO unique (créée au premier appel). */
function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOTE . ';port=' . DB_PORT . ';dbname=' . DB_NOM . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_UTILISATEUR, DB_MOT_DE_PASSE, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");                              // même fuseau que la base
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED'); // moins de verrous : évite les interblocages
    }
    return $pdo;
}

/** Envoie une réponse JSON et arrête le script. */
function repondre_json(array $donnees, int $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Étudiant connecté (ligne de la table etudiants) ou null. */
function etudiant_connecte()
{
    if (MODE_DEV && isset($_GET['etudiant'])) {
        $_SESSION[CLE_SESSION] = (int)$_GET['etudiant']; // simulation de connexion pour les tests
    }
    if (empty($_SESSION[CLE_SESSION])) {
        return null;
    }
    $req = pdo()->prepare('SELECT id_etudiant, nom, prenoms FROM etudiants WHERE id_etudiant = ?');
    $req->execute([(int)$_SESSION[CLE_SESSION]]);
    return $req->fetch() ?: null;
}

/** Comme etudiant_connecte(), mais répond 401 si personne n'est connecté. */
function exiger_etudiant(): array
{
    $e = etudiant_connecte();
    if (!$e) {
        repondre_json(['erreur' => 'Vous devez être connecté'], 401);
    }
    return $e;
}

/** Normalise une saisie pour la comparer : minuscules, sans espaces. */
function normaliser(string $texte): string
{
    return strtolower((string)preg_replace('/\s+/u', '', $texte)); // sans extension mbstring : les réponses attendues sont en ASCII
}

/**
 * Exécute une action ; si MySQL annule la transaction pour interblocage (1213) ou attente trop longue (1205),
 * on réessaie (3 essais). Rien n'a été enregistré avant l'erreur, donc le réessai est sans risque.
 */
function avec_reprise(callable $action, ...$arguments)
{
    for ($essai = 1; ; $essai++) {
        try {
            return $action(...$arguments);
        } catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            if (!in_array($code, [1213, 1205], true) || $essai >= 3) {
                throw $e;
            }
            if (pdo()->inTransaction()) {
                pdo()->rollBack();
            }
            usleep(random_int(20000, 120000)); // petite pause aléatoire avant de réessayer
        }
    }
}
