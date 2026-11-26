<?php
/**
 * profil.php — pseudo, filière et photo de profil du joueur.
 *
 * Le pseudo est le nom affiché partout : classement, tableau de bord, jeux.
 * S'il n'est pas renseigné, c'est « prénoms nom » qui s'affiche.
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/avatar.php';
require __DIR__ . '/includes/classement.php';

$etudiant = auth_exiger();
$moi = (int) $etudiant['id_etudiant'];

const PSEUDO_MIN = 3;
const PSEUDO_MAX = 20;

$erreur = '';
$succes = '';
$pseudo = (string) ($etudiant['pseudo'] ?? '');
$filiere = (string) $etudiant['filiere'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo  = trim((string) ($_POST['pseudo'] ?? ''));
    $filiere = (string) ($_POST['filiere'] ?? '');
    $retirer = isset($_POST['retirer_photo']);
    $envoi   = $_FILES['photo'] ?? null;
    $aEnvoye = is_array($envoi) && (int) ($envoi['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
    } elseif ($pseudo !== '' && mb_strlen($pseudo) < PSEUDO_MIN) {
        $erreur = 'Le pseudo doit contenir au moins ' . PSEUDO_MIN . ' caractères.';
    } elseif (mb_strlen($pseudo) > PSEUDO_MAX) {
        $erreur = 'Le pseudo ne peut pas dépasser ' . PSEUDO_MAX . ' caractères.';
    } elseif ($pseudo !== '' && !preg_match('/^[\p{L}\p{N} ._-]+$/u', $pseudo)) {
        $erreur = 'Le pseudo accepte lettres, chiffres, espaces, points, tirets et underscores.';
    } elseif (!in_array($filiere, FILIERES, true)) {
        $erreur = 'Choisissez votre filière dans la liste.';
    } else {
        $nouvellePhoto = null;

        if ($aEnvoye) {
            try {
                $nouvellePhoto = avatar_enregistrer($envoi);
            } catch (AvatarException $e) {
                $erreur = $e->getMessage();
            }
        }

        if ($erreur === '') {
            // Valeur finale de la colonne `avatar` :
            //   nouvelle photo > demande de retrait > photo actuelle.
            $avatar = $etudiant['avatar'];
            if ($nouvellePhoto !== null) {
                $avatar = $nouvellePhoto;
            } elseif ($retirer) {
                $avatar = null;
            }

            try {
                $stmt = db()->prepare(
                    'UPDATE etudiants SET pseudo = :pseudo, filiere = :filiere, avatar = :avatar
                     WHERE id_etudiant = :id'
                );
                $stmt->execute([
                    ':pseudo'  => $pseudo === '' ? null : $pseudo,
                    ':filiere' => $filiere,
                    ':avatar'  => $avatar,
                    ':id'      => $moi,
                ]);

                // L'ancienne photo ne sert plus : on libère le disque.
                if ($avatar !== $etudiant['avatar']) {
                    avatar_supprimer($etudiant['avatar']);
                }

                $etudiant['pseudo'] = $pseudo === '' ? null : $pseudo;
                $etudiant['filiere'] = $filiere;
                $etudiant['avatar'] = $avatar;
                $succes = 'Profil enregistré.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $erreur = 'Ce pseudo est déjà pris par un autre joueur.';
                } else {
                    error_log('[profil] ' . $e->getMessage());
                    $erreur = 'Le profil n’a pas pu être enregistré.';
                }

                if ($nouvellePhoto !== null) {
                    avatar_supprimer($nouvellePhoto); // rien en base : on nettoie
                }
            }
        } elseif ($nouvellePhoto !== null) {
            avatar_supprimer($nouvellePhoto);
        }
    }
}

$photo = profil_avatar($etudiant);

/* Chiffres affichés sur la carte : rang, points, épreuves jouées. */
$monRang = 0;
$mesPoints = 0;
$mesJeux = 0;
$nbJeux = 0;
$qualifie = false;

try {
    $classement = classement_donnees($moi);
    $nbJeux = count($classement['jeux']);
    foreach ($classement['joueurs'] as $joueur) {
        if ($joueur['moi']) {
            $monRang = $joueur['rang'];
            $mesPoints = $joueur['total'];
            $mesJeux = $joueur['jeux_joues'];
            $qualifie = $joueur['qualifie'];
            break;
        }
    }
} catch (PDOException $e) {
    error_log('[profil] classement : ' . $e->getMessage());
}

/** Identifiant affiché façon réseau social : @pseudo, sans accent ni espace. */
$identifiant = strtolower(profil_nom($etudiant));
$identifiant = strtr($identifiant, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e',
    'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u',
    'û' => 'u', 'ü' => 'u', 'ç' => 'c']);
$identifiant = preg_replace('/[^a-z0-9._-]+/', '', $identifiant) ?: 'joueur';

app_entete('Mon profil', 'profil');
app_titre('Mon', 'profil', 'Votre pseudo et votre photo apparaissent dans le classement et sur le dashboard, à côté de vos scores.');
?>


<div class="profil-grille">

  <!-- ===== Carte du joueur ===== -->
  <section class="pcarte" aria-label="Aperçu de votre profil">

    <div class="pcarte__banniere">
      <svg viewBox="0 0 420 180" preserveAspectRatio="none" aria-hidden="true">
        <defs>
          <linearGradient id="pc-voile" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#000" stop-opacity="0" />
            <stop offset="1" stop-color="#000" stop-opacity=".55" />
          </linearGradient>
        </defs>
        <g stroke="#fff" stroke-opacity=".12">
          <path d="M210 180 60 0M210 180 130 0M210 180 210 0M210 180 290 0M210 180 360 0" />
          <path d="M0 150h420M0 126h420M0 98h420M0 66h420M0 30h420" stroke-opacity=".07" />
        </g>
        <circle cx="330" cy="26" r="56" fill="#fff" fill-opacity=".1" />
        <rect width="420" height="180" fill="url(#pc-voile)" />
      </svg>

      <nav class="pcarte__liens" aria-label="Raccourcis">
        <a href="jeux.php" aria-label="Mes jeux" title="Mes jeux"><?= app_icone('jeux') ?></a>
        <a href="classement-direct.php" aria-label="Classement" title="Classement"><?= app_icone('classement') ?></a>
        <a href="parametres.php" aria-label="Paramètres" title="Paramètres"><?= app_icone('parametres') ?></a>
      </nav>
    </div>

    <div class="pcarte__corps">
      <span class="avatar pcarte__avatar" style="--teinte:<?= profil_teinte($moi) ?>">
        <?php if ($photo !== null): ?>
          <img src="<?= e($photo) ?>" alt="Votre photo de profil">
        <?php else: ?>
          <span class="avatar-initiales"><?= e(profil_initiales($etudiant)) ?></span>
        <?php endif; ?>
      </span>

      <?php [$libelleJouer, $lienJouer, $titreJouer] = app_prochaine_epreuve($moi); ?>
      <a class="pcarte__action" href="<?= e($lienJouer) ?>" title="<?= e($titreJouer) ?>"><?= e($libelleJouer) ?></a>

      <h2 class="pcarte__nom">
        <?= e(profil_nom($etudiant)) ?>
        <?php if ($qualifie): ?>
          <span class="pcarte__badge" title="Dans le top 10, qualifié pour la finale" aria-label="Qualifié pour la finale">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 13 4 4L19 7" /></svg>
          </span>
        <?php endif; ?>
      </h2>
      <p class="pcarte__identifiant">@<?= e($identifiant) ?></p>

      <p class="pcarte__bio">
        <?= e($etudiant['filiere']) ?> · Licence 1 à l'UIYA.
        <?= $mesJeux === 0
            ? 'Aucune épreuve jouée pour l’instant : le classement attend vos premiers points.'
            : ($qualifie
                ? 'Actuellement dans le top 10, qualifié pour la finale.'
                : 'En lice dans les qualifications du hackathon.') ?>
      </p>

      <div class="pcarte__stats">
        <p><strong><?= $monRang > 0 ? str_pad((string) $monRang, 2, '0', STR_PAD_LEFT) : '—' ?></strong>Rang</p>
        <p><strong class="accent"><?= (int) $mesPoints ?></strong>Points</p>
        <p><strong><?= (int) $mesJeux ?>/<?= (int) $nbJeux ?></strong>Épreuves</p>
      </div>
    </div>
  </section>

  <!-- ===== Formulaire ===== -->
  <section class="panneau">
    <h2 class="panneau__titre">Modifier</h2>
    <p class="panneau__aide">Photo au format JPEG, PNG ou WebP, 2 Mo maximum. Elle sera recadrée en carré.</p>

    <?php app_message('erreur', $erreur); ?>
    <?php app_message('succes', $succes); ?>

    <form method="post" action="profil.php" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
      <input type="hidden" name="MAX_FILE_SIZE" value="<?= AVATAR_POIDS_MAX ?>">

      <div class="champ">
        <label for="pseudo">Pseudo</label>
        <input type="text" id="pseudo" name="pseudo" maxlength="<?= PSEUDO_MAX ?>"
               placeholder="<?= e(trim($etudiant['prenoms'] . ' ' . $etudiant['nom'])) ?>"
               value="<?= e($pseudo) ?>" autocomplete="nickname">
        <span class="champ__aide">
          De <?= PSEUDO_MIN ?> à <?= PSEUDO_MAX ?> caractères, unique. Laissez vide pour afficher votre nom complet.
        </span>
      </div>

      <div class="champ">
        <label for="filiere">Filière</label>
        <select id="filiere" name="filiere" required>
          <?php foreach (FILIERES as $option): ?>
            <option value="<?= e($option) ?>"<?= $filiere === $option ? ' selected' : '' ?>><?= e($option) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="champ">
        <label for="photo">Photo de profil</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
        <span class="champ__aide">Sans photo, vos initiales s'affichent sur fond coloré.</span>
      </div>

      <?php if ($photo !== null): ?>
        <label class="case">
          <input type="checkbox" name="retirer_photo" value="1">
          <span>Retirer ma photo actuelle</span>
        </label>
      <?php endif; ?>

      <div class="actions">
        <button class="btn btn--plein" type="submit">Enregistrer</button>
      </div>
    </form>

    <p class="panneau__pied">
      Nom, prénoms et e-mail sont ceux de votre inscription : contactez l'organisation pour les corriger.
    </p>
  </section>
</div>

<?php
app_fin_centre();
app_pied();
