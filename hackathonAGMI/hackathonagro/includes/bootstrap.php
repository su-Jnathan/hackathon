<?php
declare(strict_types=1);

$dbHost = getenv('DB_HOST');
$dbName = getenv('DB_NAME');
$dbPort = getenv('DB_PORT');
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASS');

define('DB_HOST', $dbHost !== false && $dbHost !== '' ? $dbHost : '127.0.0.1');
define('DB_NAME', $dbName !== false && $dbName !== '' ? $dbName : 'hackathon_uiya_l1');
define('DB_PORT', $dbPort !== false && $dbPort !== '' ? $dbPort : '3306');
define('DB_USER', $dbUser !== false && $dbUser !== '' ? $dbUser : 'root');
define('DB_PASS', $dbPass !== false ? $dbPass : '');

const JEUX_AGRO = [
    'quiz' => [
        'nom' => 'Quiz Géodynamique',
        'matiere' => 'Géodynamique interne',
        'points_max' => 10,
        'duree_secondes' => 300,
        'chemin' => 'agro/quiz.html',
        'description' => 'Questions sur la structure du globe, les plaques, les séismes et le volcanisme.',
    ],
    'memory' => [
        'nom' => 'Memory Informatique',
        'matiere' => 'Informatique générale et bureautique',
        'points_max' => 10,
        'duree_secondes' => 180,
        'chemin' => 'agro/memory.html',
        'description' => 'Associe les composants, les périphériques et les outils bureautiques à leur rôle.',
    ],
    'cycle' => [
        'nom' => 'Protocole de labo',
        'matiere' => 'Biologie cellulaire',
        'points_max' => 10,
        'duree_secondes' => 240,
        'chemin' => 'agro/cycle.html',
        'description' => 'Remets dans l’ordre des étapes de préparation, de centrifugation et de division cellulaire.',
    ],
    'parcelle' => [
        'nom' => 'Zone sismique',
        'matiere' => 'Géodynamique interne',
        'points_max' => 10,
        'duree_secondes' => 180,
        'chemin' => 'agro/parcelle.html',
        'description' => 'Dégage les cases sans toucher aux épicentres cachés.',
    ],
    'fouille' => [
        'nom' => 'Chasse aux sources',
        'matiere' => 'Méthodologie de la recherche documentaire',
        'points_max' => 10,
        'duree_secondes' => 240,
        'chemin' => 'agro/fouille.html',
        'description' => 'Retrouve des types de documents utiles à une recherche.',
    ],
];

function app_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('devsquad_session');
    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function app_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function app_escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_csrf_token(): string
{
    app_start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function app_csrf_is_valid(mixed $token): bool
{
    app_start_session();
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

function app_csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . app_escape(app_csrf_token()) . '">';
}

function app_flash(string $key, ?string $message = null): ?string
{
    app_start_session();
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function app_redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function app_require_login(): int
{
    app_start_session();
    $id = filter_var($_SESSION['id_etudiant'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        app_flash('info', 'Connecte-toi pour accéder à ton espace participant.');
        app_redirect('connexion.php');
    }
    return (int) $id;
}
