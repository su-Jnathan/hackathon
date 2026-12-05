<?php
/**
 * includes/avatar.php — réception et traitement des photos de profil.
 *
 * Principe de sécurité : le fichier envoyé n'est JAMAIS recopié tel quel.
 * Il est décodé puis ré-encodé par GD, ce qui garantit que le fichier servi
 * est bien une image (et supprime tout contenu caché dans l'original).
 * Le nom du fichier est tiré au sort : rien ne vient du navigateur.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const AVATAR_DOSSIER   = 'assets/avatars';
const AVATAR_TAILLE    = 256;            // côté de l'image finale, en pixels
const AVATAR_POIDS_MAX = 2 * 1024 * 1024; // 2 Mo

/** Erreur d'envoi traduite pour le joueur. */
class AvatarException extends RuntimeException
{
}

/** Message lisible pour chaque code d'erreur PHP d'upload. */
function avatar_message_erreur(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La photo dépasse 2 Mo.',
        UPLOAD_ERR_PARTIAL => 'L’envoi de la photo a été interrompu.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Le serveur n’a pas pu écrire la photo.',
        UPLOAD_ERR_EXTENSION => 'Envoi bloqué par la configuration du serveur.',
        default => 'La photo n’a pas pu être envoyée.',
    };
}

/**
 * Valide, redimensionne et enregistre la photo envoyée.
 *
 * @param array $fichier Entrée de $_FILES
 * @return string Chemin du fichier, relatif à la racine du site
 * @throws AvatarException si l'image est refusée
 */
function avatar_enregistrer(array $fichier): string
{
    $code = (int) ($fichier['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($code !== UPLOAD_ERR_OK) {
        throw new AvatarException(avatar_message_erreur($code));
    }

    $source = (string) ($fichier['tmp_name'] ?? '');
    if ($source === '' || !is_uploaded_file($source)) {
        throw new AvatarException('Fichier invalide.');
    }

    if ((int) ($fichier['size'] ?? 0) > AVATAR_POIDS_MAX) {
        throw new AvatarException('La photo dépasse 2 Mo.');
    }

    if (!extension_loaded('gd')) {
        throw new AvatarException('Le serveur ne sait pas traiter les images (extension GD absente).');
    }

    // Le type est déduit du contenu, jamais de l'extension ni du navigateur.
    $info = @getimagesize($source);
    if ($info === false) {
        throw new AvatarException('Ce fichier n’est pas une image.');
    }

    [$largeur, $hauteur, $type] = $info;
    if ($largeur < 32 || $hauteur < 32) {
        throw new AvatarException('Image trop petite : 32 pixels minimum.');
    }
    if ($largeur > 4000 || $hauteur > 4000) {
        throw new AvatarException('Image trop grande : 4000 pixels maximum.');
    }

    $image = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
        IMAGETYPE_PNG  => @imagecreatefrompng($source),
        IMAGETYPE_WEBP => @imagecreatefromwebp($source),
        default => throw new AvatarException('Formats acceptés : JPEG, PNG ou WebP.'),
    };

    if (!$image) {
        throw new AvatarException('Image illisible.');
    }

    // Recadrage carré centré, puis réduction à la taille d'affichage.
    $cote = min($largeur, $hauteur);
    $x = (int) (($largeur - $cote) / 2);
    $y = (int) (($hauteur - $cote) / 2);

    $carre = imagecreatetruecolor(AVATAR_TAILLE, AVATAR_TAILLE);
    if (!$carre) {
        imagedestroy($image);
        throw new AvatarException('Le serveur n’a pas pu traiter l’image.');
    }

    // Fond blanc : une transparence PNG deviendrait noire en JPEG.
    $blanc = imagecolorallocate($carre, 255, 255, 255);
    imagefilledrectangle($carre, 0, 0, AVATAR_TAILLE, AVATAR_TAILLE, $blanc);
    imagecopyresampled($carre, $image, 0, 0, $x, $y, AVATAR_TAILLE, AVATAR_TAILLE, $cote, $cote);
    imagedestroy($image);

    $dossier = dirname(__DIR__) . '/' . AVATAR_DOSSIER;
    if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
        imagedestroy($carre);
        throw new AvatarException('Dossier des photos introuvable sur le serveur.');
    }

    $nom = bin2hex(random_bytes(8)) . '.jpg';
    $ecrit = imagejpeg($carre, $dossier . '/' . $nom, 86);
    imagedestroy($carre);

    if (!$ecrit) {
        throw new AvatarException('La photo n’a pas pu être enregistrée.');
    }

    return AVATAR_DOSSIER . '/' . $nom;
}

/**
 * Supprime une photo du disque.
 * Ne touche qu'aux fichiers du dossier des avatars : un chemin venu d'ailleurs
 * est ignoré, même si la base contenait une valeur inattendue.
 */
function avatar_supprimer(?string $chemin): void
{
    $chemin = trim((string) $chemin);
    if ($chemin === '' || !str_starts_with($chemin, AVATAR_DOSSIER . '/')) {
        return;
    }

    $nom = basename($chemin);
    if ($nom === '' || !preg_match('/^[a-f0-9]{16}\.jpg$/D', $nom)) {
        return;
    }

    $fichier = dirname(__DIR__) . '/' . AVATAR_DOSSIER . '/' . $nom;
    if (is_file($fichier)) {
        @unlink($fichier);
    }
}
