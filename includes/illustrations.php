<?php
/**
 * includes/illustrations.php — illustrations du tableau de bord.
 *
 * Chaque jeu a deux visuels, dessinés en SVG (aucune image à héberger) :
 *   - une scène large pour la bannière du carrousel ;
 *   - une vignette portrait pour la carte de la grille.
 *
 * Les identifiants internes (dégradés, filtres) sont préfixés par visuel :
 * ne jamais afficher deux fois la même illustration dans une page.
 */

declare(strict_types=1);

/**
 * Fiche de présentation de chaque épreuve : catégorie, difficulté et résumé
 * affichés sur les cartes. La clé du tableau est le nom exact du jeu dans la
 * table `jeux` ; « cle » est le dossier du jeu, qui sert aussi d'identifiant
 * aux illustrations ci-dessous.
 */
const JEUX_FICHES = [
    'Vrai ou Faux — Culture informatique' => [
        'cle' => 'vrai-ou-faux',
        'categorie' => 'Culture informatique',
        'niveau' => 'Facile',
        'classe' => 'facile',
        'titre' => 'Vrai',
        'accent' => 'ou Faux',
        'resume' => '15 affirmations sur l’informatique, 10 secondes chacune. Le serveur chronomètre et corrige.',
        'accroche' => 'Quinze affirmations sur l’informatique, dix secondes chacune. Tranche vite : le chrono décide à ta place.',
    ],
    'code_challenge' => [
        'cle' => 'code-challenge',
        'categorie' => 'Programmation',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Code',
        'accent' => 'Challenge',
        'resume' => '10 algorithmes à trous en pseudocode, 30 secondes par question, sorties de page surveillées.',
        'accroche' => 'Dix algorithmes à trous en pseudocode. Complète le code avant la fin du chrono, sans jamais quitter la page.',
    ],
    'QCM Ultime' => [
        'cle' => 'qcm-ultime',
        'categorie' => 'Quiz',
        'niveau' => 'Difficile',
        'classe' => 'difficile',
        'titre' => 'QCM',
        'accent' => 'Ultime',
        'resume' => '10 questions d’informatique, 7 secondes chacune. Pas de pause, pas de retour en arrière.',
        'accroche' => 'Le défi ultime de culture informatique. Enchaîne les questions, bats le chrono et grimpe au classement.',
    ],
    'Chasseur de bugs C' => [
        'cle' => 'chasseur-bugs-c',
        'categorie' => 'Débogage en C',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Chasseur',
        'accent' => 'de bugs C',
        'resume' => 'Trouver l’erreur de compilation dans 10 bouts de code C. 3 vies, 25 secondes par code.',
        'accroche' => 'Dix bouts de code C, une erreur de compilation dans chacun. Trois vies pour toutes les débusquer.',
    ],
    'Quiz Réseau & Linux' => [
        'cle' => 'reseau-linux',
        'categorie' => 'Réseau et systèmes',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Quiz Réseau',
        'accent' => '& Linux',
        'resume' => '10 questions sur Linux, les ports réseau et Windows, 15 secondes chacune. 2 points par réponse.',
        'accroche' => 'Dix questions sur les commandes, les ports et les systèmes. Quinze secondes chacune pour trouver la bonne réponse.',
    ],    // Filière Agro (jeux/jeu_AGRO/)
    'Quiz Terre vivante' => [
        'cle' => 'agro-quiz',
        'categorie' => 'Géodynamique interne',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Quiz',
        'accent' => 'Terre vivante',
        'resume' => '10 questions sur la structure terrestre, les séismes, les volcans et les roches. 10 secondes chacune.',
        'accroche' => 'Séismes, volcans, roches magmatiques : dix questions, dix secondes chacune pour prouver que tu connais ta planète.',
    ],
    'Memory du bureau' => [
        'cle' => 'agro-memory',
        'categorie' => 'Informatique et bureautique',
        'niveau' => 'Facile',
        'classe' => 'facile',
        'titre' => 'Memory',
        'accent' => 'du bureau',
        'resume' => '10 paires sur le matériel informatique, Word et Excel. 10 secondes par paire.',
        'accroche' => 'Retrouve les paires : matériel informatique, Word et Excel. Dix secondes par paire, pas une de plus.',
    ],
    'Cell Lab' => [
        'cle' => 'agro-cycle',
        'categorie' => 'Biologie cellulaire',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Cell',
        'accent' => 'Lab',
        'resume' => '10 défis sur le cycle cellulaire et les méthodes de cytologie. 10 secondes par séquence.',
        'accroche' => 'Interphase, mitose, cytologie : remets chaque étape à sa place avant la fin du chrono.',
    ],
    'Atlas tectonique' => [
        'cle' => 'agro-parcelle',
        'categorie' => 'Géodynamique interne',
        'niveau' => 'Difficile',
        'classe' => 'difficile',
        'titre' => 'Atlas',
        'accent' => 'tectonique',
        'resume' => '10 situations sur les dorsales, la subduction, la collision et les failles. 10 secondes chacune.',
        'accroche' => 'Dorsale, subduction ou collision ? Dix situations, dix secondes chacune pour lire les plaques.',
    ],
    'Enquête documentaire' => [
        'cle' => 'agro-fouille',
        'categorie' => 'Méthodologie documentaire',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Enquête',
        'accent' => 'documentaire',
        'resume' => '10 missions sur les outils de recherche et la fiabilité des sources. 10 secondes chacune.',
        'accroche' => 'Trouve la bonne source, écarte la fausse. Dix missions de recherche documentaire contre la montre.',
    ],
    // Filière Mine (jeux/jeu_MINE/)
    'Quiz Géologie' => [
        'cle' => 'mine-quiz',
        'categorie' => 'Géologie',
        'niveau' => 'Facile',
        'classe' => 'facile',
        'titre' => 'Quiz',
        'accent' => 'Géologie',
        'resume' => '10 questions sur les roches, les minéraux et la mine. 7 secondes chacune.',
        'accroche' => 'Roches, minéraux, galeries : dix questions, sept secondes chacune. Creuse vite.',
    ],
    'Memory Minéraux' => [
        'cle' => 'mine-memory',
        'categorie' => 'Minéralogie',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Memory',
        'accent' => 'Minéraux',
        'resume' => 'Associer 5 minerais à leur métal ou à leur formule, en 7 secondes.',
        'accroche' => 'Cinq paires cachées dans la roche : chaque minerai avec son métal. Sept secondes pour tout trouver.',
    ],
    'Échelle de Mohs' => [
        'cle' => 'mine-mohs',
        'categorie' => 'Minéralogie',
        'niveau' => 'Moyen',
        'classe' => 'moyen',
        'titre' => 'Échelle',
        'accent' => 'de Mohs',
        'resume' => '5 manches : classer 3 minéraux du plus tendre au plus dur. 7 secondes par manche.',
        'accroche' => 'Du talc au diamant : classe trois minéraux par dureté. Cinq manches, sept secondes chacune.',
    ],
    'Galerie Grisou' => [
        'cle' => 'mine-grisou',
        'categorie' => 'Sécurité minière',
        'niveau' => 'Difficile',
        'classe' => 'difficile',
        'titre' => 'Galerie',
        'accent' => 'Grisou',
        'resume' => 'Dégager un maximum de cases sans toucher le grisou, en 90 secondes.',
        'accroche' => 'Six poches de grisou dans la galerie. Dégage un maximum de cases sans tout faire sauter.',
    ],
    'Fouille au filon' => [
        'cle' => 'mine-fouille',
        'categorie' => 'Prospection',
        'niveau' => 'Facile',
        'classe' => 'facile',
        'titre' => 'Fouille',
        'accent' => 'au filon',
        'resume' => 'Un maximum de coups de pioche en 45 secondes pour trouver diamants et pépites.',
        'accroche' => 'Sept secondes, une pioche, un trésor caché. Les chiffres te guident vers le filon.',
    ],
];

/** Ordre de passage des épreuves dans les bannières défilantes. */
const JEUX_VEDETTE = [
    'qcm-ultime', 'vrai-ou-faux', 'code-challenge', 'chasseur-bugs-c', 'reseau-linux',
    'agro-quiz', 'agro-cycle', 'agro-parcelle', 'agro-memory', 'agro-fouille',
    'mine-quiz', 'mine-mohs', 'mine-grisou', 'mine-memory', 'mine-fouille',
];

const ILLUSTRATIONS_HEROS = [
    'qcm-ultime' => <<<'SVG'
<svg viewBox="0 0 1200 560" preserveAspectRatio="xMidYMid slice">
              <defs>
                <linearGradient id="h1-ciel" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#0b0704" />
                  <stop offset=".52" stop-color="#2e1406" />
                  <stop offset=".58" stop-color="#140a04" />
                  <stop offset="1" stop-color="#070503" />
                </linearGradient>
                <linearGradient id="h1-soleil" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#ffd98a" />
                  <stop offset=".4" stop-color="#ff9a1f" />
                  <stop offset="1" stop-color="#ff3d00" />
                </linearGradient>
                <linearGradient id="h1-or" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#ff9a1f" />
                  <stop offset="1" stop-color="#ff5e00" />
                </linearGradient>
                <linearGradient id="h1-sol" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#ff7a00" stop-opacity=".5" />
                  <stop offset="1" stop-color="#ff7a00" stop-opacity="0" />
                </linearGradient>
                <clipPath id="h1-coupe-soleil">
                  <circle cx="900" cy="318" r="132" />
                </clipPath>
                <clipPath id="h1-coupe-sol">
                  <rect y="318" width="1200" height="242" />
                </clipPath>
                <filter id="h1-glow" x="-40%" y="-40%" width="180%" height="180%">
                  <feGaussianBlur stdDeviation="7" result="b" />
                  <feMerge>
                    <feMergeNode in="b" />
                    <feMergeNode in="SourceGraphic" />
                  </feMerge>
                </filter>
                <filter id="h1-halo" x="-60%" y="-60%" width="220%" height="220%">
                  <feGaussianBlur stdDeviation="26" />
                </filter>
              </defs>

              <!-- ciel -->
              <rect width="1200" height="560" fill="url(#h1-ciel)" />
              <circle cx="900" cy="318" r="150" fill="#ff5e00" opacity=".3" filter="url(#h1-halo)" />

              <!-- soleil strié -->
              <g clip-path="url(#h1-coupe-soleil)">
                <circle cx="900" cy="318" r="132" fill="url(#h1-soleil)" />
                <g fill="#120a04" fill-opacity=".9">
                  <rect x="760" y="250" width="290" height="5" />
                  <rect x="760" y="268" width="290" height="7" />
                  <rect x="760" y="290" width="290" height="9" />
                  <rect x="760" y="316" width="290" height="12" />
                </g>
              </g>

              <!-- silhouettes de serveurs à l'horizon -->
              <g fill="#0a0604">
                <rect x="604" y="214" width="34" height="104" />
                <rect x="646" y="248" width="26" height="70" />
                <rect x="692" y="188" width="30" height="130" />
                <rect x="1046" y="236" width="30" height="82" />
                <rect x="1084" y="196" width="36" height="122" />
                <rect x="1128" y="250" width="26" height="68" />
              </g>
              <g fill="#ff9a1f" fill-opacity=".55">
                <rect x="610" y="226" width="6" height="4" />
                <rect x="622" y="226" width="6" height="4" />
                <rect x="610" y="240" width="6" height="4" />
                <rect x="698" y="200" width="6" height="4" />
                <rect x="710" y="200" width="6" height="4" />
                <rect x="698" y="216" width="6" height="4" />
                <rect x="1090" y="208" width="6" height="4" />
                <rect x="1102" y="208" width="6" height="4" />
                <rect x="1090" y="224" width="6" height="4" />
              </g>

              <!-- horizon -->
              <path d="M0 318h1200" stroke="#ff9a1f" stroke-opacity=".7" stroke-width="2"
                filter="url(#h1-glow)" />

              <!-- sol en perspective -->
              <g clip-path="url(#h1-coupe-sol)" fill="none" stroke="url(#h1-sol)" stroke-width="1.4">
                <path d="M900 318-520 560M900 318-180 560M900 318 120 560M900 318 380 560M900 318 580 560" />
                <path d="M900 318 740 560M900 318 900 560M900 318 1060 560M900 318 1220 560M900 318 1420 560" />
                <path d="M900 318 1720 560M900 318 2060 560" />
                <path d="M0 324h1200M0 332h1200M0 343h1200M0 358h1200M0 378h1200M0 404h1200M0 438h1200M0 482h1200M0 538h1200" />
              </g>

              <!-- carte de question -->
              <g filter="url(#h1-glow)">
                <rect x="772" y="112" width="318" height="300" rx="20" fill="#0f0a07" fill-opacity=".94"
                  stroke="url(#h1-or)" stroke-width="2" />
              </g>
              <g fill="#ffffff" fill-opacity=".85">
                <rect x="806" y="150" width="152" height="11" rx="5" />
                <rect x="806" y="172" width="214" height="11" rx="5" fill-opacity=".4" />
              </g>
              <g font-family="Inter, sans-serif" font-size="17" font-weight="700">
                <rect x="806" y="214" width="250" height="38" rx="10" fill="#241607" stroke="#ff7a00"
                  stroke-opacity=".7" />
                <text x="824" y="239" fill="#ff9a1f">A</text>
                <rect x="852" y="228" width="126" height="9" rx="4" fill="#ff7a00" fill-opacity=".55" />

                <rect x="806" y="262" width="250" height="38" rx="10" fill="#141210" fill-opacity=".9" />
                <text x="824" y="287" fill="#8a8a8a">B</text>
                <rect x="852" y="276" width="156" height="9" rx="4" fill="#ffffff" fill-opacity=".2" />

                <rect x="806" y="310" width="250" height="38" rx="10" fill="#141210" fill-opacity=".9" />
                <text x="824" y="335" fill="#8a8a8a">C</text>
                <rect x="852" y="324" width="100" height="9" rx="4" fill="#ffffff" fill-opacity=".2" />

                <rect x="806" y="358" width="250" height="38" rx="10" fill="#141210" fill-opacity=".9" />
                <text x="824" y="383" fill="#8a8a8a">D</text>
                <rect x="852" y="372" width="138" height="9" rx="4" fill="#ffffff" fill-opacity=".2" />
              </g>

              <!-- chronomètre -->
              <g transform="translate(1116 196)" filter="url(#h1-glow)">
                <circle r="54" fill="#0c0806" stroke="#2a1a0c" stroke-width="8" />
                <circle r="54" fill="none" stroke="url(#h1-or)" stroke-width="8" stroke-linecap="round"
                  stroke-dasharray="232 340" transform="rotate(-90)" />
                <path d="M0-28V2l19 11" fill="none" stroke="#ff9a1f" stroke-width="6" stroke-linecap="round"
                  stroke-linejoin="round" />
              </g>

              <!-- particules -->
              <g fill="#ff9a1f" fill-opacity=".7">
                <circle cx="700" cy="420" r="3" />
                <circle cx="1148" cy="392" r="2.5" />
                <circle cx="640" cy="486" r="2" />
                <circle cx="1060" cy="470" r="2.5" />
              </g>
            </svg>
SVG,

    'vrai-ou-faux' => <<<'SVG'
<svg viewBox="0 0 1200 560" preserveAspectRatio="xMidYMid slice">
              <defs>
                <linearGradient id="h2-ciel" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#0b0704" />
                  <stop offset=".5" stop-color="#2b1206" />
                  <stop offset=".56" stop-color="#130904" />
                  <stop offset="1" stop-color="#070503" />
                </linearGradient>
                <linearGradient id="h2-soleil" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#ffd27a" />
                  <stop offset=".45" stop-color="#ff8a1f" />
                  <stop offset="1" stop-color="#ff3d00" />
                </linearGradient>
                <linearGradient id="h2-or" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#ff9a1f" />
                  <stop offset="1" stop-color="#ff5e00" />
                </linearGradient>
                <linearGradient id="h2-sol" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#ff7a00" stop-opacity=".45" />
                  <stop offset="1" stop-color="#ff7a00" stop-opacity="0" />
                </linearGradient>
                <clipPath id="h2-coupe-soleil">
                  <circle cx="872" cy="306" r="118" />
                </clipPath>
                <clipPath id="h2-coupe-sol">
                  <rect y="306" width="1200" height="254" />
                </clipPath>
                <filter id="h2-glow" x="-40%" y="-40%" width="180%" height="180%">
                  <feGaussianBlur stdDeviation="8" result="b" />
                  <feMerge>
                    <feMergeNode in="b" />
                    <feMergeNode in="SourceGraphic" />
                  </feMerge>
                </filter>
                <filter id="h2-halo" x="-60%" y="-60%" width="220%" height="220%">
                  <feGaussianBlur stdDeviation="24" />
                </filter>
              </defs>

              <rect width="1200" height="560" fill="url(#h2-ciel)" />
              <circle cx="872" cy="306" r="140" fill="#ff5e00" opacity=".26" filter="url(#h2-halo)" />

              <g clip-path="url(#h2-coupe-soleil)">
                <circle cx="872" cy="306" r="118" fill="url(#h2-soleil)" />
                <g fill="#120a04" fill-opacity=".9">
                  <rect x="750" y="250" width="250" height="6" />
                  <rect x="750" y="272" width="250" height="8" />
                  <rect x="750" y="298" width="250" height="11" />
                </g>
              </g>

              <path d="M0 306h1200" stroke="#ff9a1f" stroke-opacity=".65" stroke-width="2"
                filter="url(#h2-glow)" />

              <g clip-path="url(#h2-coupe-sol)" fill="none" stroke="url(#h2-sol)" stroke-width="1.4">
                <path d="M872 306-540 560M872 306-200 560M872 306 100 560M872 306 360 560M872 306 570 560" />
                <path d="M872 306 730 560M872 306 872 560M872 306 1014 560M872 306 1180 560M872 306 1400 560" />
                <path d="M872 306 1700 560M872 306 2040 560" />
                <path d="M0 312h1200M0 320h1200M0 331h1200M0 346h1200M0 366h1200M0 392h1200M0 426h1200M0 470h1200M0 526h1200" />
              </g>

              <!-- portique VRAI -->
              <g filter="url(#h2-glow)">
                <rect x="646" y="116" width="216" height="216" rx="36" fill="#140d05" fill-opacity=".9"
                  stroke="url(#h2-or)" stroke-width="3" />
                <path d="M694 228l40 44 86-100" fill="none" stroke="url(#h2-or)" stroke-width="24"
                  stroke-linecap="round" stroke-linejoin="round" />
              </g>
              <path d="M646 332h216" stroke="#ff9a1f" stroke-opacity=".35" stroke-width="2" />

              <!-- portique FAUX -->
              <g filter="url(#h2-glow)" opacity=".9">
                <rect x="904" y="150" width="182" height="182" rx="30" fill="#150707" fill-opacity=".9"
                  stroke="#ff4d4d" stroke-opacity=".6" stroke-width="3" />
                <path d="M950 196l92 92M1042 196l-92 92" fill="none" stroke="#ff4d4d" stroke-opacity=".8"
                  stroke-width="19" stroke-linecap="round" />
              </g>
              <path d="M904 332h182" stroke="#ff4d4d" stroke-opacity=".3" stroke-width="2" />

              <!-- étiquettes -->
              <g font-family="Inter, sans-serif" font-size="19" font-weight="800" letter-spacing="4">
                <text x="708" y="372" fill="#ff9a1f">VRAI</text>
                <text x="950" y="372" fill="#ff4d4d" fill-opacity=".8">FAUX</text>
              </g>

              <!-- affirmations qui flottent -->
              <g fill="#ff7a00" fill-opacity=".16">
                <rect x="596" y="86" width="150" height="9" rx="4" />
                <rect x="596" y="104" width="94" height="9" rx="4" />
                <rect x="1018" y="90" width="132" height="9" rx="4" />
                <rect x="1018" y="108" width="80" height="9" rx="4" />
              </g>

              <g fill="#ff9a1f" fill-opacity=".65">
                <circle cx="620" cy="424" r="3" />
                <circle cx="1136" cy="404" r="2.5" />
                <circle cx="760" cy="488" r="2" />
                <circle cx="1052" cy="462" r="2.5" />
              </g>
            </svg>
SVG,

    'code-challenge' => <<<'SVG'
<svg viewBox="0 0 1200 560" preserveAspectRatio="xMidYMid slice">
              <defs>
                <linearGradient id="h3-ciel" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#0a0604" />
                  <stop offset=".54" stop-color="#2d1506" />
                  <stop offset=".6" stop-color="#120904" />
                  <stop offset="1" stop-color="#070503" />
                </linearGradient>
                <linearGradient id="h3-or" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#ff9a1f" />
                  <stop offset="1" stop-color="#ff5e00" />
                </linearGradient>
                <linearGradient id="h3-tour" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#1b1009" />
                  <stop offset="1" stop-color="#0a0604" />
                </linearGradient>
                <linearGradient id="h3-sol" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#ff7a00" stop-opacity=".45" />
                  <stop offset="1" stop-color="#ff7a00" stop-opacity="0" />
                </linearGradient>
                <clipPath id="h3-coupe-sol">
                  <rect y="332" width="1200" height="228" />
                </clipPath>
                <filter id="h3-glow" x="-40%" y="-40%" width="180%" height="180%">
                  <feGaussianBlur stdDeviation="8" result="b" />
                  <feMerge>
                    <feMergeNode in="b" />
                    <feMergeNode in="SourceGraphic" />
                  </feMerge>
                </filter>
                <filter id="h3-halo" x="-60%" y="-60%" width="220%" height="220%">
                  <feGaussianBlur stdDeviation="30" />
                </filter>
              </defs>

              <rect width="1200" height="560" fill="url(#h3-ciel)" />
              <ellipse cx="880" cy="320" rx="260" ry="120" fill="#ff5e00" opacity=".22"
                filter="url(#h3-halo)" />

              <!-- ville de code -->
              <g fill="url(#h3-tour)">
                <rect x="592" y="196" width="56" height="136" rx="4" />
                <rect x="660" y="150" width="44" height="182" rx="4" />
                <rect x="716" y="222" width="52" height="110" rx="4" />
                <rect x="992" y="168" width="48" height="164" rx="4" />
                <rect x="1052" y="214" width="58" height="118" rx="4" />
                <rect x="1122" y="182" width="44" height="150" rx="4" />
              </g>
              <g fill="#ff9a1f" fill-opacity=".45">
                <rect x="602" y="212" width="14" height="5" />
                <rect x="624" y="212" width="10" height="5" />
                <rect x="602" y="230" width="22" height="5" />
                <rect x="670" y="166" width="16" height="5" />
                <rect x="670" y="184" width="10" height="5" />
                <rect x="688" y="184" width="8" height="5" />
                <rect x="726" y="238" width="18" height="5" />
                <rect x="1002" y="184" width="16" height="5" />
                <rect x="1002" y="202" width="24" height="5" />
                <rect x="1062" y="230" width="20" height="5" />
                <rect x="1132" y="198" width="14" height="5" />
                <rect x="1132" y="216" width="22" height="5" />
              </g>

              <path d="M0 332h1200" stroke="#ff9a1f" stroke-opacity=".6" stroke-width="2"
                filter="url(#h3-glow)" />

              <g clip-path="url(#h3-coupe-sol)" fill="none" stroke="url(#h3-sol)" stroke-width="1.4">
                <path d="M880 332-520 560M880 332-160 560M880 332 140 560M880 332 400 560M880 332 600 560" />
                <path d="M880 332 750 560M880 332 880 560M880 332 1010 560M880 332 1180 560M880 332 1400 560" />
                <path d="M880 332 1720 560M880 332 2080 560" />
                <path d="M0 338h1200M0 346h1200M0 357h1200M0 372h1200M0 392h1200M0 418h1200M0 452h1200M0 496h1200M0 552h1200" />
              </g>

              <!-- accolades néon -->
              <g font-family="ui-monospace, 'Courier New', monospace" font-size="340" font-weight="700"
                fill="none" stroke="url(#h3-or)" stroke-width="5" stroke-opacity=".55"
                filter="url(#h3-glow)">
                <text x="620" y="352">{</text>
                <text x="1076" y="352">}</text>
              </g>

              <!-- fenêtre d'éditeur -->
              <g filter="url(#h3-glow)">
                <rect x="712" y="118" width="386" height="296" rx="18" fill="#0f0a07" fill-opacity=".95"
                  stroke="url(#h3-or)" stroke-width="2" />
              </g>
              <path d="M712 158h386" stroke="#ff7a00" stroke-opacity=".3" />
              <g fill="#ff7a00" fill-opacity=".6">
                <circle cx="736" cy="138" r="5" />
                <circle cx="754" cy="138" r="5" />
                <circle cx="772" cy="138" r="5" />
              </g>

              <g fill="#ff7a00" fill-opacity=".32">
                <rect x="732" y="184" width="10" height="8" rx="4" />
                <rect x="732" y="210" width="10" height="8" rx="4" />
                <rect x="732" y="236" width="10" height="8" rx="4" />
                <rect x="732" y="262" width="10" height="8" rx="4" />
                <rect x="732" y="288" width="10" height="8" rx="4" />
                <rect x="732" y="314" width="10" height="8" rx="4" />
                <rect x="732" y="340" width="10" height="8" rx="4" />
                <rect x="732" y="366" width="10" height="8" rx="4" />
              </g>

              <g>
                <rect x="760" y="182" width="124" height="10" rx="5" fill="#ff9a1f" fill-opacity=".8" />
                <rect x="896" y="182" width="72" height="10" rx="5" fill="#ffffff" fill-opacity=".3" />
                <rect x="780" y="208" width="98" height="10" rx="5" fill="#ffffff" fill-opacity=".35" />
                <rect x="890" y="208" width="144" height="10" rx="5" fill="#ff7a00" fill-opacity=".45" />
                <rect x="780" y="234" width="176" height="10" rx="5" fill="#ffffff" fill-opacity=".22" />
                <rect x="800" y="260" width="88" height="10" rx="5" fill="#ff9a1f" fill-opacity=".6" />
                <rect x="900" y="260" width="122" height="10" rx="5" fill="#ffffff" fill-opacity=".26" />
                <rect x="780" y="286" width="142" height="10" rx="5" fill="#ffffff" fill-opacity=".22" />
                <rect x="760" y="312" width="104" height="10" rx="5" fill="#ff7a00" fill-opacity=".5" />
                <rect x="780" y="338" width="194" height="10" rx="5" fill="#ffffff" fill-opacity=".2" />
              </g>

              <!-- trou à compléter -->
              <g filter="url(#h3-glow)">
                <rect x="760" y="360" width="104" height="28" rx="8" fill="#241607" stroke="url(#h3-or)"
                  stroke-width="2" />
                <rect x="774" y="370" width="3" height="9" fill="#ff9a1f" />
              </g>

              <g fill="#ff9a1f" fill-opacity=".6">
                <circle cx="640" cy="440" r="3" />
                <circle cx="1150" cy="410" r="2.5" />
                <circle cx="700" cy="500" r="2" />
                <circle cx="1080" cy="486" r="2.5" />
              </g>
            </svg>
SVG,

    'chasseur-bugs-c' => <<<'SVG'
<svg viewBox="0 0 1200 560" preserveAspectRatio="xMidYMid slice">
              <defs>
                <linearGradient id="h4-ciel" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#0a0604" />
                  <stop offset=".5" stop-color="#2a1306" />
                  <stop offset=".56" stop-color="#120904" />
                  <stop offset="1" stop-color="#070503" />
                </linearGradient>
                <linearGradient id="h4-or" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#ff9a1f" />
                  <stop offset="1" stop-color="#ff5e00" />
                </linearGradient>
                <linearGradient id="h4-sol" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#ff7a00" stop-opacity=".45" />
                  <stop offset="1" stop-color="#ff7a00" stop-opacity="0" />
                </linearGradient>
                <radialGradient id="h4-lentille" cx=".5" cy=".42" r=".6">
                  <stop offset="0" stop-color="#2a1a0b" stop-opacity=".55" />
                  <stop offset="1" stop-color="#0d0805" stop-opacity=".95" />
                </radialGradient>
                <clipPath id="h4-coupe-sol">
                  <rect y="318" width="1200" height="242" />
                </clipPath>
                <clipPath id="h4-coupe-lentille">
                  <circle cx="906" cy="286" r="116" />
                </clipPath>
                <filter id="h4-glow" x="-40%" y="-40%" width="180%" height="180%">
                  <feGaussianBlur stdDeviation="8" result="b" />
                  <feMerge>
                    <feMergeNode in="b" />
                    <feMergeNode in="SourceGraphic" />
                  </feMerge>
                </filter>
                <filter id="h4-halo" x="-60%" y="-60%" width="220%" height="220%">
                  <feGaussianBlur stdDeviation="26" />
                </filter>
              </defs>

              <rect width="1200" height="560" fill="url(#h4-ciel)" />
              <circle cx="906" cy="286" r="150" fill="#ff5e00" opacity=".22" filter="url(#h4-halo)" />

              <path d="M0 318h1200" stroke="#ff9a1f" stroke-opacity=".55" stroke-width="2"
                filter="url(#h4-glow)" />

              <g clip-path="url(#h4-coupe-sol)" fill="none" stroke="url(#h4-sol)" stroke-width="1.4">
                <path d="M860 318-540 560M860 318-180 560M860 318 120 560M860 318 380 560M860 318 580 560" />
                <path d="M860 318 720 560M860 318 860 560M860 318 1000 560M860 318 1180 560M860 318 1400 560" />
                <path d="M860 318 1720 560M860 318 2060 560" />
                <path d="M0 324h1200M0 332h1200M0 343h1200M0 358h1200M0 378h1200M0 404h1200M0 438h1200M0 482h1200M0 538h1200" />
              </g>

              <!-- mur de code -->
              <g fill="#ffffff" fill-opacity=".15">
                <rect x="612" y="96" width="140" height="10" rx="5" />
                <rect x="612" y="122" width="214" height="10" rx="5" />
                <rect x="634" y="148" width="168" height="10" rx="5" />
                <rect x="634" y="200" width="196" height="10" rx="5" />
                <rect x="612" y="226" width="124" height="10" rx="5" />
                <rect x="860" y="96" width="180" height="10" rx="5" />
                <rect x="860" y="122" width="120" height="10" rx="5" />
                <rect x="1000" y="148" width="150" height="10" rx="5" />
                <rect x="612" y="252" width="180" height="10" rx="5" />
              </g>

              <!-- la ligne fautive -->
              <g filter="url(#h4-glow)">
                <rect x="634" y="174" width="226" height="10" rx="5" fill="#ff4d4d" fill-opacity=".65" />
              </g>
              <path d="M634 192h226" stroke="#ff4d4d" stroke-opacity=".55" stroke-width="2"
                stroke-dasharray="7 6" />

              <!-- loupe -->
              <g filter="url(#h4-glow)">
                <path d="M972 352l78 78" stroke="url(#h4-or)" stroke-width="24" stroke-linecap="round" />
                <circle cx="906" cy="286" r="116" fill="url(#h4-lentille)" stroke="url(#h4-or)"
                  stroke-width="9" />
              </g>

              <!-- contenu grossi par la lentille -->
              <g clip-path="url(#h4-coupe-lentille)">
                <g fill="#ff4d4d" fill-opacity=".3">
                  <rect x="800" y="188" width="220" height="16" rx="8" />
                </g>
                <g transform="translate(906 292)" stroke="#ff9a1f" fill="none" stroke-width="5"
                  stroke-linecap="round">
                  <ellipse cx="0" cy="8" rx="32" ry="42" fill="#1d1307" />
                  <circle cx="0" cy="-40" r="18" fill="#1d1307" />
                  <path d="M-10-54l-13-17M10-54l13-17" />
                  <path d="M-32-6l-32-17M-32 8l-36 5M-30 26l-30 21" />
                  <path d="M32-6l32-17M32 8l36 5M30 26l30 21" />
                  <path d="M0-26v72" stroke-opacity=".45" stroke-width="3" />
                  <path d="M-14-46l6-6M14-46l-6-6" stroke-opacity=".7" stroke-width="3" />
                </g>
              </g>

              <!-- reflet sur la lentille -->
              <path d="M842 214a116 116 0 0 1 64-36" fill="none" stroke="#ffd98a" stroke-opacity=".35"
                stroke-width="7" stroke-linecap="round" />

              <g fill="#ff9a1f" fill-opacity=".6">
                <circle cx="660" cy="412" r="3" />
                <circle cx="1140" cy="380" r="2.5" />
                <circle cx="740" cy="480" r="2" />
                <circle cx="1060" cy="458" r="2.5" />
              </g>
            </svg>
SVG,

    'reseau-linux' => <<<'SVG'
<svg viewBox="0 0 1200 560" preserveAspectRatio="xMidYMid slice">
              <defs>
                <linearGradient id="h5-ciel" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#0b0704" />
                  <stop offset=".52" stop-color="#2e1406" />
                  <stop offset=".58" stop-color="#140a04" />
                  <stop offset="1" stop-color="#070503" />
                </linearGradient>
                <linearGradient id="h5-or" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#ff9a1f" />
                  <stop offset="1" stop-color="#ff5e00" />
                </linearGradient>
                <linearGradient id="h5-sol" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0" stop-color="#ff7a00" stop-opacity=".5" />
                  <stop offset="1" stop-color="#ff7a00" stop-opacity="0" />
                </linearGradient>
                <clipPath id="h5-coupe-sol">
                  <rect y="318" width="1200" height="242" />
                </clipPath>
                <filter id="h5-glow" x="-40%" y="-40%" width="180%" height="180%">
                  <feGaussianBlur stdDeviation="7" result="b" />
                  <feMerge>
                    <feMergeNode in="b" />
                    <feMergeNode in="SourceGraphic" />
                  </feMerge>
                </filter>
                <filter id="h5-halo" x="-60%" y="-60%" width="220%" height="220%">
                  <feGaussianBlur stdDeviation="26" />
                </filter>
              </defs>

              <rect width="1200" height="560" fill="url(#h5-ciel)" />
              <circle cx="880" cy="300" r="170" fill="#ff5e00" opacity=".3" filter="url(#h5-halo)" />
              <path d="M0 318h1200" stroke="#ff9a1f" stroke-opacity=".7" stroke-width="2" filter="url(#h5-glow)" />
              <g clip-path="url(#h5-coupe-sol)" fill="none" stroke="url(#h5-sol)" stroke-width="1.4">
                <path d="M880 318-520 560M880 318-180 560M880 318 120 560M880 318 380 560M880 318 580 560" />
                <path d="M880 318 740 560M880 318 880 560M880 318 1040 560M880 318 1220 560M880 318 1420 560" />
                <path d="M0 324h1200M0 332h1200M0 343h1200M0 358h1200M0 378h1200M0 404h1200M0 438h1200M0 482h1200M0 538h1200" />
              </g>

              <!-- liaisons réseau -->
              <path d="M680 260H640V166H610M680 300H590M1040 190h56v-50h34M1040 280h100" fill="none" stroke="#ff9a1f"
                stroke-opacity=".6" stroke-width="3" />
              <g fill="#140d05" stroke="url(#h5-or)" stroke-width="3" filter="url(#h5-glow)">
                <circle cx="598" cy="166" r="13" />
                <circle cx="578" cy="300" r="13" />
                <circle cx="1142" cy="140" r="13" />
                <circle cx="1152" cy="280" r="13" />
              </g>

              <!-- terminal -->
              <g filter="url(#h5-glow)">
                <rect x="680" y="112" width="360" height="268" rx="20" fill="#0f0a07" fill-opacity=".95"
                  stroke="url(#h5-or)" stroke-width="2" />
              </g>
              <path d="M680 154h360" stroke="#ff7a00" stroke-opacity=".35" stroke-width="2" />
              <g fill="#ff7a00" fill-opacity=".6">
                <circle cx="706" cy="133" r="6" />
                <circle cx="728" cy="133" r="6" />
                <circle cx="750" cy="133" r="6" />
              </g>
              <path d="M716 190l26 22-26 22" fill="none" stroke="url(#h5-or)" stroke-width="10" stroke-linecap="round"
                stroke-linejoin="round" />
              <path d="M758 236h46" stroke="#ff9a1f" stroke-width="10" stroke-linecap="round" />
              <g font-family="ui-monospace, 'Courier New', monospace" font-size="22" font-weight="700">
                <text x="716" y="296" fill="#ff9a1f">$ ssh</text>
                <text x="808" y="296" fill="#ffffff" fill-opacity=".6">:22</text>
                <text x="716" y="334" fill="#ff9a1f">$ ip a</text>
                <text x="916" y="296" fill="#ffffff" fill-opacity=".35">:443</text>
                <text x="916" y="334" fill="#ffffff" fill-opacity=".35">:3306</text>
              </g>

              <!-- particules -->
              <g fill="#ff9a1f" fill-opacity=".7">
                <circle cx="640" cy="430" r="3" />
                <circle cx="1148" cy="404" r="2.5" />
                <circle cx="760" cy="486" r="2" />
                <circle cx="1060" cy="470" r="2.5" />
              </g>
            </svg>
SVG,

];

const ILLUSTRATIONS_CARTES = [
    'vrai-ou-faux' => <<<'SVG'
<svg viewBox="0 0 300 400" preserveAspectRatio="xMidYMid slice">
                <defs>
                  <linearGradient id="c1-or" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ff9a1f" />
                    <stop offset="1" stop-color="#ff5e00" />
                  </linearGradient>
                  <filter id="c1-glow" x="-40%" y="-40%" width="180%" height="180%">
                    <feGaussianBlur stdDeviation="7" result="b" />
                    <feMerge>
                      <feMergeNode in="b" />
                      <feMergeNode in="SourceGraphic" />
                    </feMerge>
                  </filter>
                </defs>
                <rect width="300" height="400" fill="#0d0d0d" />
                <g stroke="#ff7a00" stroke-opacity=".08">
                  <path d="M60 0v400M120 0v400M180 0v400M240 0v400M0 80h300M0 160h300M0 240h300" />
                </g>
                <g filter="url(#c1-glow)">
                  <path d="M72 168l34 36 74-86" fill="none" stroke="url(#c1-or)" stroke-width="20"
                    stroke-linecap="round" stroke-linejoin="round" />
                </g>
                <g filter="url(#c1-glow)" opacity=".8">
                  <path d="M186 206l56 56M242 206l-56 56" fill="none" stroke="#ff4d4d" stroke-opacity=".7"
                    stroke-width="14" stroke-linecap="round" />
                </g>
              </svg>
SVG,

    'code-challenge' => <<<'SVG'
<svg viewBox="0 0 300 400" preserveAspectRatio="xMidYMid slice">
                <defs>
                  <linearGradient id="c2-or" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ff9a1f" />
                    <stop offset="1" stop-color="#ff5e00" />
                  </linearGradient>
                  <filter id="c2-glow" x="-40%" y="-40%" width="180%" height="180%">
                    <feGaussianBlur stdDeviation="6" result="b" />
                    <feMerge>
                      <feMergeNode in="b" />
                      <feMergeNode in="SourceGraphic" />
                    </feMerge>
                  </filter>
                </defs>
                <rect width="300" height="400" fill="#0d0d0d" />
                <g font-family="ui-monospace, 'Courier New', monospace" font-size="210" font-weight="700" fill="none"
                  stroke="url(#c2-or)" stroke-width="3" stroke-opacity=".3">
                  <text x="6" y="252">{</text>
                  <text x="232" y="252">}</text>
                </g>
                <g filter="url(#c2-glow)">
                  <rect x="56" y="92" width="188" height="160" rx="12" fill="#131313" stroke="url(#c2-or)"
                    stroke-width="1.8" stroke-opacity=".8" />
                </g>
                <path d="M56 118h188" stroke="#ff7a00" stroke-opacity=".25" />
                <g fill="#ff7a00" fill-opacity=".5">
                  <circle cx="70" cy="105" r="3.4" />
                  <circle cx="82" cy="105" r="3.4" />
                  <circle cx="94" cy="105" r="3.4" />
                </g>
                <g>
                  <rect x="72" y="136" width="74" height="7" rx="3.5" fill="#ff9a1f" fill-opacity=".8" />
                  <rect x="154" y="136" width="40" height="7" rx="3.5" fill="#fff" fill-opacity=".25" />
                  <rect x="84" y="158" width="100" height="7" rx="3.5" fill="#fff" fill-opacity=".3" />
                  <rect x="84" y="180" width="62" height="7" rx="3.5" fill="#ff7a00" fill-opacity=".5" />
                  <rect x="154" y="180" width="48" height="7" rx="3.5" fill="#fff" fill-opacity=".2" />
                  <rect x="72" y="202" width="86" height="7" rx="3.5" fill="#fff" fill-opacity=".22" />
                  <rect x="72" y="222" width="56" height="18" rx="6" fill="#1c1308" stroke="url(#c2-or)"
                    stroke-width="1.6" />
                </g>
              </svg>
SVG,

    'qcm-ultime' => <<<'SVG'
<svg viewBox="0 0 300 400" preserveAspectRatio="xMidYMid slice">
                <defs>
                  <linearGradient id="c3-or" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ff9a1f" />
                    <stop offset="1" stop-color="#ff5e00" />
                  </linearGradient>
                  <filter id="c3-glow" x="-40%" y="-40%" width="180%" height="180%">
                    <feGaussianBlur stdDeviation="6" result="b" />
                    <feMerge>
                      <feMergeNode in="b" />
                      <feMergeNode in="SourceGraphic" />
                    </feMerge>
                  </filter>
                </defs>
                <rect width="300" height="400" fill="#0d0d0d" />
                <g stroke="#ff7a00" stroke-opacity=".07">
                  <path d="M0 60h300M0 130h300M0 200h300M0 270h300" />
                </g>

                <!-- chronomètre -->
                <g transform="translate(150 96)" filter="url(#c3-glow)">
                  <circle r="42" fill="#0f0f0f" stroke="#2a1a0c" stroke-width="7" />
                  <circle r="42" fill="none" stroke="url(#c3-or)" stroke-width="7" stroke-linecap="round"
                    stroke-dasharray="180 265" transform="rotate(-90)" />
                  <path d="M0-22V2l15 9" fill="none" stroke="#ff9a1f" stroke-width="5" stroke-linecap="round"
                    stroke-linejoin="round" />
                </g>

                <!-- options A B C D -->
                <g font-family="Inter, sans-serif" font-size="13" font-weight="700">
                  <rect x="46" y="176" width="208" height="30" rx="9" fill="#1c1308" stroke="url(#c3-or)"
                    stroke-width="1.6" />
                  <text x="60" y="196" fill="#ff9a1f">A</text>
                  <rect x="80" y="187" width="96" height="7" rx="3.5" fill="#ff7a00" fill-opacity=".5" />

                  <rect x="46" y="214" width="208" height="30" rx="9" fill="#161616" />
                  <text x="60" y="234" fill="#8a8a8a">B</text>
                  <rect x="80" y="225" width="120" height="7" rx="3.5" fill="#fff" fill-opacity=".2" />

                  <rect x="46" y="252" width="208" height="30" rx="9" fill="#161616" />
                  <text x="60" y="272" fill="#8a8a8a">C</text>
                  <rect x="80" y="263" width="78" height="7" rx="3.5" fill="#fff" fill-opacity=".2" />

                  <rect x="46" y="290" width="208" height="30" rx="9" fill="#161616" />
                  <text x="60" y="310" fill="#8a8a8a">D</text>
                  <rect x="80" y="301" width="104" height="7" rx="3.5" fill="#fff" fill-opacity=".2" />
                </g>
              </svg>
SVG,

    'chasseur-bugs-c' => <<<'SVG'
<svg viewBox="0 0 300 400" preserveAspectRatio="xMidYMid slice">
                <defs>
                  <linearGradient id="c4-or" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ff9a1f" />
                    <stop offset="1" stop-color="#ff5e00" />
                  </linearGradient>
                  <filter id="c4-glow" x="-40%" y="-40%" width="180%" height="180%">
                    <feGaussianBlur stdDeviation="6" result="b" />
                    <feMerge>
                      <feMergeNode in="b" />
                      <feMergeNode in="SourceGraphic" />
                    </feMerge>
                  </filter>
                </defs>
                <rect width="300" height="400" fill="#0d0d0d" />

                <!-- lignes de code -->
                <g fill="#fff" fill-opacity=".16">
                  <rect x="40" y="70" width="110" height="8" rx="4" />
                  <rect x="40" y="94" width="170" height="8" rx="4" />
                  <rect x="58" y="118" width="130" height="8" rx="4" />
                  <rect x="40" y="286" width="150" height="8" rx="4" />
                  <rect x="58" y="310" width="110" height="8" rx="4" />
                  <rect x="40" y="334" width="190" height="8" rx="4" />
                </g>
                <rect x="58" y="142" width="152" height="8" rx="4" fill="#ff4d4d" fill-opacity=".5" />

                <!-- loupe -->
                <g filter="url(#c4-glow)">
                  <path d="M196 254l40 40" stroke="url(#c4-or)" stroke-width="13" stroke-linecap="round" />
                  <circle cx="150" cy="208" r="72" fill="#120c06" fill-opacity=".95" stroke="url(#c4-or)"
                    stroke-width="6" />
                </g>

                <!-- insecte -->
                <g transform="translate(150 208)" stroke="#ff9a1f" fill="none" stroke-width="3.4"
                  stroke-linecap="round">
                  <ellipse cx="0" cy="4" rx="19" ry="25" fill="#1b1206" />
                  <circle cx="0" cy="-25" r="11" fill="#1b1206" />
                  <path d="M-6-33l-8-10M6-33l8-10" />
                  <path d="M-19-4l-20-10M-19 8l-22 4M-18 20l-18 13" />
                  <path d="M19-4l20-10M19 8l22 4M18 20l18 13" />
                </g>
              </svg>
SVG,

    'reseau-linux' => <<<'SVG'
<svg viewBox="0 0 300 400" preserveAspectRatio="xMidYMid slice">
                <defs>
                  <linearGradient id="c5-or" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ff9a1f" />
                    <stop offset="1" stop-color="#ff5e00" />
                  </linearGradient>
                  <filter id="c5-glow" x="-40%" y="-40%" width="180%" height="180%">
                    <feGaussianBlur stdDeviation="6" result="b" />
                    <feMerge>
                      <feMergeNode in="b" />
                      <feMergeNode in="SourceGraphic" />
                    </feMerge>
                  </filter>
                </defs>
                <rect width="300" height="400" fill="#0d0d0d" />
                <g stroke="#ff7a00" stroke-opacity=".08">
                  <path d="M60 0v400M120 0v400M180 0v400M240 0v400M0 80h300M0 160h300M0 240h300" />
                </g>

                <g transform="translate(0 26)">
                <!-- terminal -->
                <g filter="url(#c5-glow)">
                  <rect x="56" y="76" width="188" height="134" rx="12" fill="#131313" stroke="url(#c5-or)"
                    stroke-width="1.8" stroke-opacity=".8" />
                </g>
                <path d="M56 102h188" stroke="#ff7a00" stroke-opacity=".25" />
                <g fill="#ff7a00" fill-opacity=".5">
                  <circle cx="70" cy="89" r="3.4" />
                  <circle cx="82" cy="89" r="3.4" />
                  <circle cx="94" cy="89" r="3.4" />
                </g>
                <g filter="url(#c5-glow)">
                  <path d="M82 128l28 24-28 24" fill="none" stroke="url(#c5-or)" stroke-width="11"
                    stroke-linecap="round" stroke-linejoin="round" />
                  <path d="M126 178h48" stroke="#ff9a1f" stroke-width="11" stroke-linecap="round" />
                </g>

                <!-- réseau -->
                <path d="M150 210v40M80 286v-36h140v36M150 250v36" fill="none" stroke="#ff9a1f" stroke-opacity=".6"
                  stroke-width="3" />
                <g fill="#1c1308" stroke="url(#c5-or)" stroke-width="3">
                  <circle cx="80" cy="298" r="13" />
                  <circle cx="150" cy="298" r="13" />
                  <circle cx="220" cy="298" r="13" />
                </g>
                </g>
              </svg>
SVG,

];

/** Scène large du carrousel pour un jeu (clé = dossier du jeu). */
function illustration_heros(string $cle): string
{
    return ILLUSTRATIONS_HEROS[$cle] ?? illustration_filiere($cle, 1200, 560);
}

/** Vignette portrait d'un jeu (clé = dossier du jeu). */
function illustration_carte(string $cle): string
{
    return ILLUSTRATIONS_CARTES[$cle] ?? illustration_filiere($cle, 300, 400);
}

/**
 * Visuel générique des jeux Agro (feuille, tons verts) et Mine (cristal,
 * tons ambrés), en attendant des illustrations dédiées. Identifiants
 * préfixés par la clé et le format : deux visuels ne se marchent pas dessus.
 */
function illustration_filiere(string $cle, int $l, int $h): string
{
    $mine = strncmp($cle, 'mine-', 5) === 0;
    [$clair, $fonce] = $mine ? ['#ffb020', '#7a3e00'] : ['#4ade80', '#14532d'];
    $id = 'g-' . preg_replace('/[^a-z0-9-]/', '', $cle) . '-' . $l;
    $cx = $l / 2;
    $cy = $h / 2;
    $t = min($l, $h) * 0.34;   // taille du motif

    $motif = $mine
        // cristal à facettes
        ? sprintf(
            '<polygon points="%1$s,%2$s %3$s,%4$s %1$s,%5$s %6$s,%4$s" fill="url(#%7$s-m)"/>'
            . '<polygon points="%1$s,%2$s %3$s,%4$s %1$s,%4$s" fill="#fff" opacity=".22"/>'
            . '<polyline points="%6$s,%4$s %1$s,%4$s %1$s,%5$s" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="2"/>',
            $cx, $cy - $t, $cx + $t * 0.62, $cy, $cy + $t, $cx - $t * 0.62, $id
        )
        // feuille et nervure
        : sprintf(
            '<path d="M%1$s %2$s C %3$s %4$s, %3$s %5$s, %1$s %6$s C %7$s %5$s, %7$s %4$s, %1$s %2$s Z" fill="url(#%8$s-m)"/>'
            . '<path d="M%1$s %2$s L %1$s %6$s" stroke="#fff" stroke-opacity=".45" stroke-width="3" fill="none"/>',
            $cx, $cy - $t, $cx + $t * 0.9, $cy - $t * 0.3, $cy + $t * 0.4, $cy + $t, $cx - $t * 0.9, $id
        );

    return '<svg viewBox="0 0 ' . $l . ' ' . $h . '" preserveAspectRatio="xMidYMid slice">'
        . '<defs>'
        . '<radialGradient id="' . $id . '-f" cx="50%" cy="50%" r="60%">'
        . '<stop offset="0" stop-color="' . $fonce . '" stop-opacity=".9"/><stop offset="1" stop-color="#0d0d0d"/></radialGradient>'
        . '<linearGradient id="' . $id . '-m" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0" stop-color="' . $clair . '"/><stop offset="1" stop-color="' . $fonce . '"/></linearGradient>'
        . '</defs>'
        . '<rect width="' . $l . '" height="' . $h . '" fill="url(#' . $id . '-f)"/>'
        . $motif
        . '</svg>';
}
