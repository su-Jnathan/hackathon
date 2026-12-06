<?php
/**
 * Page du jeu « Chasseur de bugs C ».
 * Accès réservé aux candidats connectés : le score est enregistré au nom
 * du compte en session, jamais d'un identifiant envoyé par le navigateur.
 */

declare(strict_types=1);

require __DIR__ . '/../../includes/auth.php';

$etudiant = auth_exiger('../../');
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chasseur de Bugs — DevSquad Hackathon</title>
    <meta name="theme-color" content="#1d1612">
    <link rel="icon" type="image/webp" href="../../assets/phoenix.webp">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
        integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= asset('../../css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('../../css/ux.css') ?>">

    <style>
        :root {
            --bg-dark: #1d1612;
            --bg-card: rgba(255, 255, 255, 0.03);
            --border-subtle: rgba(255, 255, 255, 0.1);
            --accent-fire: #ff6b2b;
            --accent-gold: #ffd700;
            --accent-red: #ff4d4d;
            --text-main: #f5f2eb;
            --text-muted: rgba(245, 242, 235, 0.65);
        }

        .game-wrapper {
            min-height: 100vh;
            padding: 120px 20px 80px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 2;
        }

        .game-container {
            width: 100%;
            max-width: 860px;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            backdrop-filter: blur(12px);
            padding: 36px;
        }

        .game-hud {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding-bottom: 20px;
            margin-bottom: 28px;
            border-bottom: 1px solid var(--border-subtle);
        }

        .hud-badge {
            font-family: 'Black Ops One', sans-serif;
            font-size: 1rem;
            letter-spacing: 0.06em;
            padding: 8px 16px;
            background: rgba(0, 0, 0, 0.35);
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
        }

        .hud-badge--lives {
            color: var(--accent-red);
            border-color: rgba(255, 77, 77, 0.35);
        }

        .hud-badge--score {
            color: var(--accent-gold);
            border-color: rgba(255, 215, 0, 0.35);
        }

        .hud-badge--timer {
            color: var(--accent-fire);
            border-color: rgba(255, 107, 43, 0.35);
        }

        .game-title {
            font-family: 'Black Ops One', sans-serif;
            font-size: clamp(1.5rem, 3vw, 2.1rem);
            color: var(--text-main);
            margin-bottom: 12px;
            letter-spacing: 0.03em;
        }

        .game-desc {
            color: var(--text-muted);
            font-size: 0.98rem;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .code-box {
            background: #120d0a;
            border: 1px solid rgba(255, 107, 43, 0.3);
            border-left: 4px solid var(--accent-fire);
            padding: 20px;
            margin: 20px 0 28px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 0.98rem;
            line-height: 1.6;
            color: #ffb899;
            overflow-x: auto;
            white-space: pre;
        }

        .choices-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn-proposition {
            display: flex;
            align-items: center;
            gap: 14px;
            width: 100%;
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            text-align: left;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-proposition:hover {
            background: rgba(255, 107, 43, 0.12);
            border-color: var(--accent-fire);
            transform: translateX(4px);
        }

        .btn-proposition i {
            color: var(--accent-fire);
            font-size: 1.1rem;
        }

        .game-footer-nav {
            margin-top: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            max-width: 860px;
        }
    </style>
</head>

<body>
    <div class="gridlines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>

    <!-- ===== Navigation ===== -->
    <header class="nav" id="nav">
        <a class="logo" href="../../dashboard.php" aria-label="DevSquad, accueil"><span>Dev</span><span>Squad</span></a>
        <nav class="nav__actions" aria-label="Navigation principale">
            <a class="nav__cta nav__cta--ghost" href="../../jeux.php">Mes jeux</a>
            <a class="nav__cta" href="../../classement-direct.php">Classement</a>
        </nav>
        <button class="menu-btn" id="menu-btn" type="button" aria-controls="menu" aria-expanded="false"
            aria-label="Ouvrir le menu">
            <svg viewBox="0 0 18 18" fill="currentColor" aria-hidden="true">
                <circle cx="2" cy="2" r="1.6" />
                <circle cx="9" cy="2" r="1.6" />
                <circle cx="16" cy="2" r="1.6" />
                <circle cx="2" cy="9" r="1.6" />
                <circle cx="9" cy="9" r="1.6" />
                <circle cx="16" cy="9" r="1.6" />
                <circle cx="2" cy="16" r="1.6" />
                <circle cx="9" cy="16" r="1.6" />
                <circle cx="16" cy="16" r="1.6" />
            </svg>
        </button>
    </header>

    <!-- ===== Menu plein écran ===== -->
    <div class="menu" id="menu" aria-hidden="true">
        <div class="menu__top">
            <span class="logo"><span>Dev</span><span>Squad</span></span>
            <button class="menu__close" id="menu-close" type="button">Fermer ✕</button>
        </div>
        <ol class="menu__list">
            <li><a href="../../dashboard.php"><small>01</small>Dashboard</a></li>
            <li><a href="../../jeux.php"><small>02</small>Mes jeux</a></li>
            <li><a href="../../classement-direct.php"><small>03</small>Classement</a></li>
            <li><a href="../../profil.php"><small>04</small>Mon profil</a></li>
            <li><a href="../../parametres.php"><small>05</small>Paramètres</a></li>
            <li><a href="../../index.php"><small>06</small>Site du hackathon</a></li>
            <li><a href="../../index.php#faq"><small>07</small>Aide</a></li>
            <li><a href="../../deconnexion.php"><small>08</small>Déconnexion</a></li>
        </ol>
        <p class="menu__foot">Édition 2026 · Hackathon UIYA L1</p>
    </div>

    <!-- ===== Zone du Jeu ===== -->
    <main class="game-wrapper" id="main">
        <div class="game-container">
            <div class="game-hud">
                <div class="hud-badge" id="affichage-tour">CODE 0 / 10</div>
                <div class="hud-badge hud-badge--score" id="affichage-score"><i class="fa-solid fa-star"></i> 0 / 10 PTS
                </div>
                <div class="hud-badge hud-badge--timer" id="affichage-chrono"><i class="fa-solid fa-hourglass-half"></i>
                    25s</div>
                <div class="hud-badge hud-badge--lives" id="affichage-vies"><i class="fa-solid fa-heart"></i> 3 VIES
                </div>
            </div>

            <h1 class="game-title" id="titre-defi">
                <i class="fa-solid fa-bug" style="color: var(--accent-fire);"></i> CHASSEUR DE BUGS — LANGAGE C
            </h1>

            <div class="game-desc" id="enonce-defi">
                <p>Bienvenue dans l'épreuve de débogage de l'<strong>Hackathon UIYA Licence 1</strong>.</p>
                <p style="margin-top: 10px;">
                    <strong>Règles du jeu :</strong><br>
                    • <strong>10 bouts de code C</strong> comportant chacun une erreur de compilation.<br>
                    • <strong>1 point</strong> par bonne réponse (Total : <strong>10 points max</strong>).<br>
                    • <strong>25 secondes</strong> par code et <strong>3 vies</strong> au total.
                </p>
            </div>

            <noscript><p class="game-desc"><strong>Activez JavaScript dans votre navigateur pour jouer.</strong></p></noscript>
            <div class="choices-list" id="zone-interaction">
                <button class="btn btn--primary" type="button" id="btn-demarrer">
                    <i class="fa-solid fa-play"></i> Lancer le défi (10 codes)
                </button>
            </div>
        </div>

        <div class="game-footer-nav">
            <a class="link-arrow" href="../../dashboard.php">← Retour au dashboard</a>
            <span style="color: var(--text-muted); font-size: 0.85rem;">
                Candidat : <?= htmlspecialchars($etudiant['prenoms'] . ' ' . $etudiant['nom'], ENT_QUOTES, 'UTF-8') ?>
                · Barème : 10 pts max
            </span>
        </div>
    </main>

    <script src="<?= asset('../../js/main.js') ?>"></script>
    <script src="<?= asset('../../js/ux.js') ?>"></script>
    <script src="<?= asset('../../js/epreuve.js') ?>"></script>
    <script src="<?= asset('jeu.js') ?>"></script>
</body>

</html>