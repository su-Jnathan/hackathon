<?php
/**
 * tests/routeur.php — reproduit les règles du .htaccess pour le serveur
 * intégré de PHP, qui ne lit pas le .htaccess :
 *
 *     php -S 127.0.0.1:8000 -t . tests/routeur.php
 *
 * /igl/dashboard → dashboard.php, /agro/jeux/jeu_AGRO/quiz.php → le jeu, etc.
 * L'adresse demandée (REQUEST_URI) reste intacte : c'est elle qui donne la filière.
 */

declare(strict_types=1);

$racine = dirname(__DIR__);
$chemin = rawurldecode((string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Mêmes dossiers interdits que le .htaccess.
if (preg_match('#^/(db|includes|tests|accueil)(/|$)|/\.#i', $chemin)) {
    http_response_code(403);
    exit;
}

if (!preg_match('#^/(igl|agro|mine)(/.*)?$#', $chemin, $m)) {
    return false; // hors espace : le serveur sert le fichier normalement
}

$reste = ltrim($m[2] ?? '', '/');
$pages = ['inscription', 'connexion', 'deconnexion', 'dashboard', 'jeux', 'profil', 'parametres',
          'admin', 'changer-filiere', 'mot-de-passe-oublie'];
$reste = rtrim($reste, '/') === 'classement' ? 'classement-direct.php' : $reste;
if (in_array(rtrim($reste, '/'), $pages, true)) {
    $reste = rtrim($reste, '/') . '.php';
}
if ($reste === '' || substr($reste, -1) === '/') {
    $reste .= 'index.php';
}

// Après retrait du préfixe, mêmes interdictions que le .htaccess (dossiers et fichiers).
if (preg_match('#^(db|includes|tests|accueil)(/|$)#i', $reste)
    || preg_match('#(^|/)(questions|config|config\.local)\.php$|\.(sql|md|log|bak|ini|env)$#i', $reste)) {
    http_response_code(403);
    exit;
}

$fichier = $racine . '/' . $reste;
if (!is_file($fichier) && is_file($fichier . '/index.php')) {
    $reste .= '/index.php';
    $fichier .= '/index.php';
}
if (!is_file($fichier)) {
    http_response_code(404);
    require $racine . '/404.php';
    exit;
}

if (substr($fichier, -4) !== '.php') {
    $types = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'webp' => 'image/webp',
              'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'mp4' => 'video/mp4', 'mp3' => 'audio/mpeg'];
    header('Content-Type: ' . ($types[strtolower(pathinfo($fichier, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
    readfile($fichier);
    exit;
}

// Le script voit les mêmes variables que sous Apache.
$_SERVER['SCRIPT_FILENAME'] = $fichier;
$_SERVER['SCRIPT_NAME'] = '/' . $reste;
$_SERVER['PHP_SELF'] = '/' . $reste;
chdir(dirname($fichier));
require $fichier;
