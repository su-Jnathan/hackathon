<?php
/**
 * includes/db.php — point d'entrée UNIQUE vers la base de données.
 *
 * Tous les jeux et toutes les pages passent par ici : les identifiants
 * MySQL ne sont donc écrits qu'à un seul endroit du projet.
 *
 * Sans réglage : root sans mot de passe, comme WAMP à l'installation.
 * Pour un vrai compte, copier config.local.exemple.php en config.local.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/securite.php';

$reglages = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
define('DB_HOST', (string) ($reglages['hote'] ?? '127.0.0.1'));
define('DB_PORT', (int) ($reglages['port'] ?? 3306));
// HACKATHON_BASE : base jetable des tests (tests/mot_de_passe.php).
define('DB_NAME', (string) (getenv('HACKATHON_BASE') ?: ($reglages['base'] ?? 'hackathon_uiya_l1')));
define('DB_USER', (string) ($reglages['utilisateur'] ?? 'root'));
define('DB_PASS', (string) ($reglages['mot_de_passe'] ?? ''));
// Adresse publique du site, pour les liens transmis ('' = celle de la requête).
define('SITE_URL', (string) ($reglages['url'] ?? ''));
unset($reglages);
const DB_CHARSET = 'utf8mb4';

/**
 * Connexion PDO partagée (ouverte au premier appel seulement).
 *
 * - erreurs en exceptions : aucune erreur silencieuse ;
 * - requêtes réellement préparées : pas d'injection SQL possible ;
 * - fuseau UTC côté MySQL, pour que NOW() et les chronos PHP concordent.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    $pdo->exec("SET time_zone = '+00:00'");
    $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');

    return $pdo;
}

/**
 * Échappe une valeur avant de l'écrire dans du HTML.
 * À utiliser pour TOUT ce qui vient de la base ou d'un formulaire.
 */
if (!function_exists('e')) {
    function e($valeur): string
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Adresse d'un fichier statique, suivie de sa date de modification.
 *
 *     <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
 *     → css/dashboard.css?v=1764000000
 *
 * Le navigateur garde le fichier en cache tant qu'il ne change pas, et le
 * recharge automatiquement dès qu'on le modifie : plus besoin de vider le
 * cache à la main après chaque retouche de style.
 */
function asset(string $chemin): string
{
    $candidats = [
        // Fichier commun, appelé depuis la racine ou en relatif (../../css/…)
        dirname(__DIR__) . '/' . ltrim(str_replace('../', '', $chemin), '/'),
    ];

    // Fichier propre au dossier de la page appelante (un jeu, par exemple)
    if (!empty($_SERVER['SCRIPT_FILENAME'])) {
        $candidats[] = dirname((string) $_SERVER['SCRIPT_FILENAME']) . '/' . ltrim($chemin, '/');
    }

    foreach ($candidats as $fichier) {
        if (is_file($fichier)) {
            return $chemin . '?v=' . filemtime($fichier);
        }
    }

    return $chemin;
}

/**
 * Libellés d'affichage des jeux : nom exact en base => [nom lisible, abrégé].
 * La table `jeux` garde le nom technique attendu par chaque jeu ; l'interface,
 * elle, affiche un intitulé propre et une colonne courte dans le classement.
 */
const JEUX_LIBELLES = [
    'Vrai ou Faux — Culture informatique' => ['Vrai ou Faux', 'V/F'],
    'code_challenge'                      => ['Code Challenge', 'CODE'],
    'QCM Ultime'                          => ['QCM Ultime', 'QCM'],
    'Chasseur de bugs C'                  => ['Chasseur de bugs', 'BUGS'],
    'Quiz Réseau & Linux'                 => ['Quiz Réseau & Linux', 'R&L'],
    'Quiz Terre vivante'                  => ['Quiz Terre vivante', 'TERRE'],
    'Memory du bureau'                    => ['Memory du bureau', 'MEMO'],
    'Cell Lab'                            => ['Cell Lab', 'CELL'],
    'Atlas tectonique'                    => ['Atlas tectonique', 'ATLAS'],
    'Enquête documentaire'                => ['Enquête documentaire', 'DOC'],
];

/** Nom lisible d'un jeu (sinon son nom en base). */
function jeu_libelle(string $nomJeu): string
{
    return JEUX_LIBELLES[$nomJeu][0] ?? $nomJeu;
}

/** Abrégé d'un jeu, pour les colonnes étroites du classement. */
function jeu_abrege(string $nomJeu): string
{
    return JEUX_LIBELLES[$nomJeu][1] ?? mb_strtoupper(mb_substr($nomJeu, 0, 4));
}

/**
 * Filière unique de la compétition : attribuée d'office à chaque inscrit,
 * le joueur n'a rien à choisir.
 */
const FILIERE = 'Génie Informatique';

/**
 * Identifiant d'un jeu à partir de son nom exact dans la table `jeux`.
 * Renvoie null si le script db/schema.sql n'a pas été importé.
 */
function jeu_par_nom(string $nomJeu): ?array
{
    $stmt = db()->prepare(
        'SELECT id_jeu, nom_jeu, description, concepteur, points_max, phase, tentatives_max, chemin
         FROM jeux WHERE nom_jeu = ? LIMIT 1'
    );
    $stmt->execute([$nomJeu]);
    $jeu = $stmt->fetch();

    return $jeu ?: null;
}
