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
// HACKATHON_BASE : variable d'environnement facultative, pour viser une autre base (tests).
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
    // Agro
    'Quiz Terre vivante'                  => ['Quiz Terre vivante', 'TERRE'],
    'Memory du bureau'                    => ['Memory du bureau', 'BUREAU'],
    'Cell Lab'                            => ['Cell Lab', 'CELL'],
    'Atlas tectonique'                    => ['Atlas tectonique', 'ATLAS'],
    'Enquête documentaire'                => ['Enquête documentaire', 'DOC'],
    // Mine
    'Quiz Géologie'                       => ['Quiz Géologie', 'GÉO'],
    'Memory Minéraux'                     => ['Memory Minéraux', 'MINÉR'],
    'Échelle de Mohs'                     => ['Échelle de Mohs', 'MOHS'],
    'Galerie Grisou'                      => ['Galerie Grisou', 'GRISOU'],
    'Fouille au filon'                    => ['Fouille au filon', 'FILON'],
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
 * Filières de la compétition. Le code (clé) est celui enregistré en base
 * (etudiants.filiere, jeux.filiere) ET celui de l'adresse (/agro/…).
 *
 * Ajouter une filière (ex. « info ») :
 *   1. une entrée ici, et son dossier de jeux dans FILIERES_DOSSIERS ;
 *   2. sa page d'accueil accueil/info.php et ses images dans assets/info/ ;
 *   3. css/filieres/info.css et un bloc body[data-filiere="info"] dans css/filieres/app.css ;
 *   4. ses jeux dans jeux/jeu_INFO/, inscrits dans db/schema.sql avec filiere = 'info' ;
 *   5. son code dans les règles du .htaccess (igl|agro|mine|info).
 *
 * Champs : court (nom affiché), nom (complet), accroche (une phrase),
 * description (2-3 lignes, écran de choix), icone (emblème), photo et accent
 * (photo et couleur de la carte sur l'écran de choix ; tant que la photo
 * manque, l'emblème s'affiche à sa place),
 * theme (CSS des pages du site), couleur (barre du navigateur mobile).
 */
const FILIERES = [
    'igl' => [
        'court' => 'IGL',
        'nom' => 'Ingénierie du Génie Logiciel',
        'accroche' => 'Code, affronte et vise le sommet.',
        'description' => 'Algorithmes, code C, réseau et Linux : prouve ta logique, seul face au chrono.',
        'photo' => 'assets/choix/igl.jpg',      // photo de l'écran de choix (voir accueil/choix.php)
        'accent' => '#3B82F6',              // bleu électrique : couleur de la carte (écran de choix)
        'icone' => 'assets/phoenix.webp',
        'theme' => '',                       // couleurs de base de css/style.css
        'couleur' => '#1d1612',              // barre du navigateur mobile
    ],
    'agro' => [
        'court' => 'AGRO',
        'nom' => 'Agronomie',
        'accroche' => 'Cultive tes savoirs, récolte la victoire.',
        'description' => 'Géodynamique, biologie, bureautique : sème tes savoirs, récolte tes points.',
        'photo' => 'assets/choix/agro.jpg',
        'accent' => '#8CC63F',              // vert citron : couleur de la carte (écran de choix)
        'icone' => 'assets/agro/sprout.svg',
        'theme' => 'css/filieres/agro.css',
        'couleur' => '#07120a',
    ],
    'mine' => [
        'court' => 'MINE',
        'nom' => 'Mines et Géologie',
        'accroche' => 'Creuse plus profond, grimpe plus haut.',
        'description' => 'Roches, minéraux et grisou : descends au fond, remonte en tête.',
        'photo' => 'assets/choix/mine.jpg',
        'accent' => '#F59E0B',              // orange ambré : couleur de la carte (écran de choix)
        'icone' => 'assets/mine/crystal.svg',
        'theme' => 'css/filieres/mine.css',
        'couleur' => '#140e09',
    ],
];

/** Dossier des jeux de chaque filière, sous jeux/. */
const FILIERES_DOSSIERS = [
    'jeux_IGL' => 'igl',
    'jeu_AGRO' => 'agro',
    'jeu_MINE' => 'mine',
];

/** Le code est-il celui d'une filière existante ? */
function filiere_valide($code): bool
{
    return is_string($code) && isset(FILIERES[$code]);
}

/** Nom d'une filière : court (« AGRO ») ou complet (« Agronomie »). */
function filiere_nom(string $code, bool $complet = false): string
{
    return FILIERES[$code][$complet ? 'nom' : 'court'] ?? $code;
}

/** Une donnée de FILIERES : filiere_info('agro', 'icone'). */
function filiere_info(string $code, string $cle): string
{
    return (string) (FILIERES[$code][$cle] ?? '');
}

/**
 * Filière du jeu en cours, d'après le dossier du script appelé
 * (jeux/jeu_AGRO/quiz.php → agro). Null hors du dossier jeux/.
 * Un script de jeux/ rangé hors d'un dossier de filière n'appartient à
 * personne : il est refusé à tous.
 */
function filiere_du_script(): ?string
{
    $script = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
    $script = str_replace('\\', '/', realpath($script) ?: $script);
    $racine = str_replace('\\', '/', dirname(__DIR__)) . '/jeux/';

    if (strncasecmp($script, $racine, strlen($racine)) !== 0) {
        return null;
    }

    $dossier = explode('/', substr($script, strlen($racine)))[0];

    return FILIERES_DOSSIERS[$dossier] ?? 'aucune';
}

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
