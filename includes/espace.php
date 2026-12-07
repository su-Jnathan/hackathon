<?php
/**
 * includes/espace.php — un espace par filière : /igl/…, /agro/…, /mine/…
 *
 * Les trois espaces servent LES MÊMES fichiers PHP (une règle du .htaccess
 * retire le préfixe). La filière affichée se lit donc dans l'adresse, et
 * les liens relatifs des pages (« dashboard », « jeux.php »…) restent
 * d'eux-mêmes dans le bon espace.
 *
 * Règles appliquées par espace_exiger() :
 *   - un étudiant connecté est toujours ramené dans l'espace de SA filière
 *     (/igl/dashboard tapé par un étudiant MINE → /mine/dashboard) ;
 *   - un visiteur sans espace (adresse sans préfixe) revient à l'écran de
 *     choix de filière.
 */

declare(strict_types=1);

/** Cookie qui retient la dernière filière choisie (« Continuer en … »). */
const ESPACE_COOKIE = 'hackathon_filiere';

/**
 * Adresse de la racine du site, vue du navigateur : « /hackathon/ » sous
 * WAMP, « / » si le site est servi à la racine du domaine.
 */
function site_racine(): string
{
    static $racine = null;
    if ($racine !== null) {
        return $racine;
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $nom = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $projet = str_replace('\\', '/', dirname(__DIR__));
    $relatif = (string) substr($script, strlen($projet));   // « /dashboard.php »

    if ($relatif !== '' && strcasecmp(substr($nom, -strlen($relatif)), $relatif) === 0) {
        $racine = substr($nom, 0, -strlen($relatif)) . '/';
    } else {
        $racine = rtrim(dirname($nom), '/') . '/';
    }

    return $racine;
}

/** Chemin demandé, relatif à la racine du site (« igl/dashboard », « dashboard.php »…). */
function espace_chemin(): string
{
    $chemin = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
    $racine = site_racine();

    return strncmp($chemin, $racine, strlen($racine)) === 0
        ? substr($chemin, strlen($racine))
        : ltrim($chemin, '/');
}

/** Filière de l'espace affiché, d'après le préfixe de l'adresse ; null hors espace. */
function filiere_courante(): ?string
{
    $premier = explode('/', espace_chemin())[0];

    return filiere_valide($premier) ? $premier : null;
}

/** Adresse d'une page dans l'espace d'une filière : espace_url('agro', 'connexion'). */
function espace_url(string $filiere, string $page = ''): string
{
    return site_racine() . $filiere . '/' . ltrim($page, '/');
}

/** Page actuelle sans le préfixe de filière, requête comprise (« dashboard?vue=tous »). */
function espace_page(): string
{
    $reste = (string) preg_replace('#^[a-z]+(/|$)#', '', espace_chemin(), 1);
    if (filiere_courante() === null) {
        $reste = espace_chemin();
    }
    $requete = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);

    return $reste . ($requete !== '' ? '?' . $requete : '');
}

/** Retient la filière pour la prochaine visite de l'écran de choix. */
function espace_memoriser(string $filiere): void
{
    if (headers_sent() || ($_COOKIE[ESPACE_COOKIE] ?? '') === $filiere) {
        return;
    }
    setcookie(ESPACE_COOKIE, $filiere, [
        'expires' => time() + 365 * 86400,
        'path' => '/',
        'secure' => securite_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Oublie la filière retenue (« Changer de filière »). */
function espace_oublier(): void
{
    if (!headers_sent()) {
        setcookie(ESPACE_COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax']);
    }
}

/** Dernière filière choisie sur cet appareil, ou null. */
function espace_memorisee(): ?string
{
    $filiere = $_COOKIE[ESPACE_COOKIE] ?? null;

    return filiere_valide($filiere) ? $filiere : null;
}

/**
 * Garde chaque visiteur dans le bon espace (voir l'en-tête du fichier).
 * Appelée par les gabarits (layout.php, app.php) et par auth_exiger().
 */
function espace_exiger(): void
{
    static $fait = false;
    if ($fait || PHP_SAPI === 'cli') {
        return;
    }
    $fait = true;

    $ici = filiere_courante();
    $etudiant = auth_etudiant();
    $voulue = $etudiant !== null ? (string) $etudiant['filiere'] : $ici;

    if ($voulue === null || !filiere_valide($voulue)) {
        header('Location: ' . site_racine());
        exit;
    }
    if ($voulue !== $ici) {
        header('Location: ' . espace_url($voulue, espace_page()));
        exit;
    }

    espace_memoriser($voulue);
}
