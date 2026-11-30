<?php
/**
 * includes/formulaire.php — erreurs par champ, messages flash, envoi unique.
 * Chargé par includes/auth.php.
 */

declare(strict_types=1);

/** Attributs d'un champ en erreur (aria-invalid, aria-describedby). */
function champ_attributs(array $erreurs, string $champ, string $aide = ''): string
{
    $decrit = array_filter([$aide, isset($erreurs[$champ]) ? $champ . '-erreur' : '']);

    return (isset($erreurs[$champ]) ? ' aria-invalid="true"' : '')
        . ($decrit !== [] ? ' aria-describedby="' . e(implode(' ', $decrit)) . '"' : '');
}

/** Message d'erreur affiché sous le champ. */
function champ_erreur(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ])
        ? '<span class="ux-erreur" id="' . e($champ) . '-erreur">' . e($erreurs[$champ]) . '</span>'
        : '';
}

/** Message affiché une seule fois, après une redirection. */
function flash_poser(string $type, string $message): void
{
    auth_session();
    $_SESSION['flash'] = [$type, $message];
}

/** @return array{0: string, 1: string} Type et message, vides s'il n'y en a pas. */
function flash_prendre(): array
{
    auth_session();
    $flash = $_SESSION['flash'] ?? ['', ''];
    unset($_SESSION['flash']);

    return $flash;
}

/** Jeton d'envoi à usage unique, à placer dans le formulaire. */
function envoi_creer(): string
{
    auth_session();
    $jeton = bin2hex(random_bytes(16));
    $_SESSION['envois'][$jeton] = false;
    $_SESSION['envois'] = array_slice($_SESSION['envois'], -20, null, true);

    return $jeton;
}

/** « nouveau » (à traiter), « deja » (double envoi) ou « inconnu » (expiré). */
function envoi_consommer($jeton): string
{
    auth_session();
    if (!is_string($jeton) || !isset($_SESSION['envois'][$jeton])) {
        return 'inconnu';
    }
    if ($_SESSION['envois'][$jeton]) {
        return 'deja';
    }
    $_SESSION['envois'][$jeton] = true;

    return 'nouveau';
}

/** Redirection après un POST réussi (Post/Redirect/Get). */
function rediriger(string $page): void
{
    header('Location: ' . $page, true, 303);
    exit;
}
