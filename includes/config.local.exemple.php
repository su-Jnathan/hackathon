<?php
/**
 * Identifiants MySQL de CETTE installation.
 * Copier ce fichier sous le nom config.local.php (ignoré par Git) et l'adapter.
 * Le compte conseillé se crée avec la section 8 de db/schema.sql.
 */

declare(strict_types=1);

return [
    'hote'         => '127.0.0.1',
    'port'         => 3306,
    'base'         => 'hackathon_uiya_l1',
    'utilisateur'  => 'hackathon_app',
    'mot_de_passe' => 'A_REMPLACER',

    // Adresse du site vue par les joueurs (liens de réinitialisation).
    // À renseigner si l'administrateur ouvre le site par « localhost ».
    // 'url' => 'http://192.168.1.10/hackathon',
];
