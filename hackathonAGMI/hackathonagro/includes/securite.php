<?php
/**
 * includes/securite.php — protections communes à toutes les pages et API.
 *
 * Chargé par includes/db.php, donc par tout le projet :
 *   - erreurs PHP dans les journaux, jamais à l'écran ;
 *   - en-têtes HTTP (CSP, anti-cadre, HSTS en HTTPS…) ;
 *   - contrôle de l'origine des requêtes POST vers les API ;
 *   - limitation des tentatives (table `securite_tentatives`) ;
 *   - règles des mots de passe.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

/** Longueur minimale d'un mot de passe : seul réglage, repris par toutes les pages. */
const PASSWORD_MIN_LENGTH = 8;

/** Composition exigée : une lettre, un chiffre et un caractère spécial. */
const PASSWORD_MOTIF = '(?=.*\p{L})(?=.*[0-9])(?=.*[\p{P}\p{S}]).*';
const PASSWORD_COMPOSITION = 'Au moins une lettre, un chiffre et un caractère spécial (ex. ! ? @ #).';
const PASSWORD_AIDE = PASSWORD_MIN_LENGTH . ' caractères minimum, dont une lettre, un chiffre et un caractère spécial.';

const MDP_OCTETS_MAX = 72; // bcrypt ignore tout ce qui dépasse

/** Mots de passe trop répandus (comparés en minuscules). */
const MDP_INTERDITS = [
    '12345678', '123456789', '1234567890', '87654321', '11111111', '00000000', '12341234',
    'password', 'password1', 'password123', 'motdepasse', 'motdepasse1', 'motdepasse123',
    'azertyuiop', 'azerty123', 'azerty1234', 'qwertyuiop', 'qwerty123', 'qwerty1234',
    'admin123', 'admin1234', 'administrateur', 'hackathon', 'hackathon2026', 'uiya2026',
    'iloveyou', 'bonjour123', 'demo12345', 'licence1', 'football', 'abcd1234', 'abc12345',
    'aaaaaaaa', 'soleil123', 'doudou123', 'princesse', 'chocolat',
];

/** Le site est-il servi en HTTPS ? */
function securite_https(): bool
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

    return $https !== '' && $https !== 'off';
}

/** En-têtes de sécurité. Une page peut ensuite durcir sa propre CSP. */
function securite_entetes(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; script-src 'self'; " .
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; " .
        "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; " .
        "img-src 'self' data: blob:; media-src 'self'; connect-src 'self'; " .
        "object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'"
    );

    if (securite_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

securite_entetes();

/**
 * La requête vient-elle bien de ce site ?
 * Complète le cookie SameSite pour les API JSON, qui n'ont pas de jeton CSRF.
 */
function securite_meme_origine(): bool
{
    $site = (string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
    if ($site !== '' && $site !== 'same-origin') {
        return false;
    }

    $origine = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origine !== '') {
        $hote = (string) parse_url($origine, PHP_URL_HOST);
        $port = parse_url($origine, PHP_URL_PORT);
        $attendu = $hote . ($port ? ':' . $port : '');

        return $hote !== '' && strcasecmp($attendu, (string) ($_SERVER['HTTP_HOST'] ?? '')) === 0;
    }

    // Vieux navigateur : un formulaire d'un autre site ne peut pas envoyer ce type.
    return $site === 'same-origin'
        || str_starts_with(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json');
}

/** Trace un événement de sécurité, sans donnée secrète ni saut de ligne. */
function securite_journal(string $evenement, array $details = []): void
{
    $details['ip'] = securite_ip();
    error_log('[securite] ' . $evenement . ' ' . json_encode($details, JSON_UNESCAPED_UNICODE));
}

/** Adresse du client. Les en-têtes X-Forwarded-For sont falsifiables : ignorés. */
function securite_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');
}

function limite_cle(string $action, string $sujet): string
{
    return hash('sha256', $action . '|' . mb_strtolower($sujet));
}

/**
 * Consomme une tentative. Renvoie false si le quota est déjà atteint.
 * Une base indisponible lève une PDOException : l'accès reste refusé.
 */
function limite_consommer(string $action, string $sujet, int $max, int $minutes): bool
{
    $pdo = db();
    $cle = limite_cle($action, $sujet);

    if (random_int(1, 100) === 1) {
        $pdo->exec('DELETE FROM securite_tentatives WHERE date_tentative < UTC_TIMESTAMP() - INTERVAL 1 DAY');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM securite_tentatives WHERE cle = ? AND date_tentative > ?');
    $stmt->execute([$cle, gmdate('Y-m-d H:i:s', time() - $minutes * 60)]);
    if ((int) $stmt->fetchColumn() >= $max) {
        securite_journal('limite atteinte', ['action' => $action]);

        return false;
    }

    $pdo->prepare('INSERT INTO securite_tentatives (cle, date_tentative) VALUES (?, UTC_TIMESTAMP())')->execute([$cle]);

    return true;
}

/** Rend une tentative (une seule) ou toutes celles du sujet. */
function limite_rendre(string $action, string $sujet, bool $toutes = true): void
{
    db()->prepare(
        'DELETE FROM securite_tentatives WHERE cle = ? ORDER BY id DESC' . ($toutes ? '' : ' LIMIT 1')
    )->execute([limite_cle($action, $sujet)]);
}

/**
 * Raison de refuser un nouveau mot de passe, ou '' s'il convient.
 *
 * @param string[] $personnel Valeurs à ne pas réutiliser (e-mail, nom…)
 */
function mdp_refus(string $mdp, array $personnel = []): string
{
    if (mb_strlen($mdp) < PASSWORD_MIN_LENGTH) {
        return 'Le mot de passe doit contenir au moins ' . PASSWORD_MIN_LENGTH . ' caractères.';
    }
    if (strlen($mdp) > MDP_OCTETS_MAX || str_contains($mdp, "\0")) {
        return 'Le mot de passe ne peut pas dépasser ' . MDP_OCTETS_MAX . ' caractères.';
    }

    if (preg_match('/^' . PASSWORD_MOTIF . '$/usD', $mdp) !== 1) {
        return PASSWORD_COMPOSITION;
    }

    $bas = mb_strtolower($mdp);
    if (in_array($bas, MDP_INTERDITS, true)) {
        return 'Ce mot de passe est trop courant. Choisissez-en un autre.';
    }
    foreach ($personnel as $valeur) {
        if ($valeur !== '' && $bas === mb_strtolower($valeur)) {
            return 'Le mot de passe ne doit pas reprendre votre nom ou votre e-mail.';
        }
    }

    return '';
}
