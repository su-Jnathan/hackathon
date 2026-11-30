<?php
/**
 * includes/formulaire.php — erreurs par champ, messages flash, envoi unique.
 * Chargé par includes/auth.php.
 */

declare(strict_types=1);

const EMAIL_MAX = 100; // taille de la colonne etudiants.email
const NOM_MAX = 50;
const PRENOMS_MAX = 100;

/** Motifs repris par les attributs « pattern » : même règle côté navigateur. */
const NOM_MOTIF = "\\p{L}[\\p{L}\\p{M} '’\\-]*";
const EMAIL_MOTIF = '[^@\s]+@[^@\s]+\.[^@\s]+';

/** Texte saisi, sans espaces autour. Un tableau ou un texte illisible devient ''. */
function champ_texte($valeur): string
{
    return is_string($valeur) && mb_check_encoding($valeur, 'UTF-8')
        ? (string) preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $valeur)
        : '';
}

/** Mot de passe saisi, tel quel : ses espaces comptent. */
function champ_mdp($valeur): string
{
    return is_string($valeur) ? $valeur : '';
}

/** Valeur vide ou composée uniquement d'espaces ? */
function champ_vide(string $valeur): bool
{
    return trim($valeur) === '' || preg_match('/^[\s\p{Z}]+$/u', $valeur) === 1;
}

/** Raison de refuser un nom ou des prénoms, ou ''. */
function nom_refus(string $nom, int $max): string
{
    if ($nom === '') {
        return 'Ce champ est obligatoire.';
    }
    if (mb_strlen($nom) > $max) {
        return $max . ' caractères maximum.';
    }

    return preg_match('/^' . NOM_MOTIF . '$/uD', $nom) === 1
        ? ''
        : 'Lettres, espaces, tirets et apostrophes uniquement.';
}

/** Raison de refuser une adresse e-mail, ou ''. */
function email_refus(string $email): string
{
    if ($email === '') {
        return 'Ce champ est obligatoire.';
    }
    if (mb_strlen($email) > EMAIL_MAX) {
        return EMAIL_MAX . ' caractères maximum.';
    }

    return filter_var($email, FILTER_VALIDATE_EMAIL) ? '' : 'Cette adresse e-mail n’est pas valide.';
}

/**
 * Erreurs d'un nouveau mot de passe et de sa confirmation, par champ.
 *
 * @param string   $champ     Nom du champ mot de passe
 * @param string[] $personnel Valeurs à ne pas réutiliser (nom, e-mail…)
 */
function mdp_erreurs(string $mdp, string $confirmation, string $champ, array $personnel): array
{
    $erreurs = [];
    $refus = champ_vide($mdp) ? 'Ce champ est obligatoire.' : mdp_refus($mdp, $personnel);
    if ($refus !== '') {
        $erreurs[$champ] = $refus;
    }
    if (champ_vide($confirmation)) {
        $erreurs['confirmation'] = 'Ce champ est obligatoire.';
    } elseif ($mdp !== $confirmation) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    return $erreurs;
}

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
