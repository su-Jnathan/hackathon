let vies = 3;
let tour = 1;
let scoreActuel = 0;
let reponseCorrecte = "";
let tempsRestant = 25;
let timerInterval = null;

// Nom exact du jeu dans la table `jeux` : le serveur en déduit l'identifiant.
// Le candidat, lui, vient de la session — il n'est jamais envoyé par le navigateur.
const NOM_JEU = "Chasseur de bugs C";
const API_SCORE = "../../api/enregistrer_score.php";

// Vérification automatique au chargement si l'étudiant a déjà joué
window.addEventListener("DOMContentLoaded", () => {
    verifierSiDejaJoue();
});

function verifierSiDejaJoue() {
    fetch(`${API_SCORE}?jeu=${encodeURIComponent(NOM_JEU)}`, { credentials: "same-origin" })
        .then(response => response.json())
        .then(data => {
            if (data.deja_joue) {
                document.getElementById("titre-defi").innerHTML = `<i class="fa-solid fa-lock" style="color: var(--accent-red);"></i> ÉPREUVE DÉJÀ COMPLÉTÉE`;
                document.getElementById("enonce-defi").innerHTML = `
                    <p style="color: var(--accent-gold); font-size: 1.1rem; margin-bottom: 15px;">
                        Vous avez déjà participé à ce jeu et obtenu <strong>${data.score} / 10 points</strong>.
                    </p>
                    <p>Règle du hackathon : <strong>Une seule tentative par jeu est autorisée.</strong> Votre score est définitivement enregistré dans le classement.</p>
                `;
                document.getElementById("zone-interaction").innerHTML = `
                    <a class="btn btn--primary" href="../../classement-direct.php">
                        <i class="fa-solid fa-ranking-star"></i> Voir le classement général
                    </a>
                `;
            }
        })
        .catch(err => console.error("Erreur lors de la vérification :", err));
}

const listeBugs = [
    {
        code: `#include <stdio.h>\nint main(){\n    int a;\n    printf('Entrez votre chiffre : ');\n    scanf("%d", &a);\n    printf("%d", a);\n    return 0;\n}`,
        choix: [
            `Utilisation de guillemets simples ' ' au lieu de doubles " " dans printf (ligne 4)`,
            `Présence de & devant a dans scanf (ligne 5)`,
            `Aucune erreur`
        ],
        correct: `Utilisation de guillemets simples ' ' au lieu de doubles " " dans printf (ligne 4)`
    },
    {
        code: `#include <stdio.h>\nint main(){\n    float a = 2, b = 1;\n    int x = -b / a;\n    printf("La valeur de X est %f", x);\n    return 0;\n}`,
        choix: [
            `Aucune erreur`,
            `Incompatibilité de type : x est un int mais affiché avec %f (ligne 5)`,
            `Division impossible entre float et int`
        ],
        correct: `Incompatibilité de type : x est un int mais affiché avec %f (ligne 5)`
    },
    {
        code: `void addition(){\n    int a = 2, b = 2;\n    printf("Le resultat est : %d", a + b);\n}\nint main(){\n    addition(a, b);\n    return 0;\n}`,
        choix: [
            `Passage de paramètres (a, b) à une fonction déclarée sans paramètres (ligne 6)`,
            `Aucune erreur`,
            `Erreur de type : void à la ligne 1`
        ],
        correct: `Passage de paramètres (a, b) à une fonction déclarée sans paramètres (ligne 6)`
    },
    {
        code: `#include <stdio.h>\nint main(){\n    int nombre = 10\n    printf("Nombre : %d", nombre);\n    return 0;\n}`,
        choix: [
            `Absence de point-virgule ';' à la fin de la ligne 3`,
            `Aucune erreur`,
            `Mauvais spécificateur de format %d`
        ],
        correct: `Absence de point-virgule ';' à la fin de la ligne 3`
    },
    {
        code: `#include <stdio.h>\nint main(){\n    const int MAX = 100;\n    MAX = 200;\n    printf("%d", MAX);\n    return 0;\n}`,
        choix: [
            `Tentative de modification d'une constante (const) à la ligne 4`,
            `Aucune erreur`,
            `Absence de type pour MAX`
        ],
        correct: `Tentative de modification d'une constante (const) à la ligne 4`
    },
    {
        code: `#include <stdio.h>\nint main(){\n    int x = 5;\n    if (x == 5) {\n        printf("Valide");\n    return 0;\n}`,
        choix: [
            `Accolade fermante '}' manquante pour fermer le bloc if ou main`,
            `Erreur dans la condition ==`,
            `Aucune erreur`
        ],
        correct: `Accolade fermante '}' manquante pour fermer le bloc if ou main`
    },
    {
        code: `int somme(int a, int b){\n    return a + b;\n}\nint main(){\n    int res = somme(5);\n    printf("%d", res);\n    return 0;\n}`,
        choix: [
            `Nombre d'arguments insuffisant lors de l'appel à somme(5) (ligne 5)`,
            `Aucune erreur`,
            `La fonction somme ne peut pas retourner un int`
        ],
        correct: `Nombre d'arguments insuffisant lors de l'appel à somme(5) (ligne 5)`
    },
    {
        code: `#include <stdio.h>\nint main(){\n    int age;\n    printf("Votre age : ");\n    scanf("%d", age);\n    return 0;\n}`,
        choix: [
            `Absence de l'opérateur d'adresse '&' devant age dans scanf (ligne 5)`,
            `Aucune erreur`,
            `Il faut utiliser %f pour un int`
        ],
        correct: `Absence de l'opérateur d'adresse '&' devant age dans scanf (ligne 5)`
    },
    {
        code: `#include <stdio.h>\nint main(){\n    char lettre = "A";\n    printf("%c", lettre);\n    return 0;\n}`,
        choix: [
            `Affectation d'une chaîne "A" au lieu d'un caractère 'A' à un char (ligne 3)`,
            `Aucune erreur`,
            `Mauvais format %c dans printf`
        ],
        correct: `Affectation d'une chaîne "A" au lieu d'un caractère 'A' à un char (ligne 3)`
    },
    {
        code: `#include <stdio.h>\nint main(){\n    int tab[3] = {10, 20, 30};\n    printf("%d", tab(1));\n    return 0;\n}`,
        choix: [
            `Utilisation de parenthèses tab(1) au lieu de crochets tab[1] (ligne 4)`,
            `Aucune erreur`,
            `Taille du tableau invalide`
        ],
        correct: `Utilisation de parenthèses tab(1) au lieu de crochets tab[1] (ligne 4)`
    }
];

function echappementHTML(str) {
    return str
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function mettreAJourHUD() {
    document.getElementById("affichage-tour").innerText = `CODE ${tour} / ${listeBugs.length}`;
    document.getElementById("affichage-score").innerHTML = `<i class="fa-solid fa-star"></i> ${scoreActuel} / 10 PTS`;
    document.getElementById("affichage-vies").innerHTML = `<i class="fa-solid fa-heart"></i> ${vies} VIES`;
}

function demarrerPartie() {
    tour = 1;
    vies = 3;
    scoreActuel = 0;
    mettreAJourHUD();
    lancerEtape();
}

function lancerChronometre() {
    tempsRestant = 25;
    clearInterval(timerInterval);
    document.getElementById("affichage-chrono").innerHTML = `<i class="fa-solid fa-hourglass-half fa-spin"></i> ${tempsRestant}s`;

    timerInterval = setInterval(() => {
        tempsRestant--;
        document.getElementById("affichage-chrono").innerHTML = `<i class="fa-solid fa-hourglass-half fa-spin"></i> ${tempsRestant}s`;

        if (tempsRestant <= 0) {
            clearInterval(timerInterval);
            perdreUneVie();
        }
    }, 1000);
}

function lancerEtape() {
    let enigme = listeBugs[tour - 1];
    reponseCorrecte = enigme.correct;
    mettreAJourHUD();

    document.getElementById("titre-defi").innerHTML = `<i class="fa-solid fa-bug" style="color: var(--accent-fire);"></i> CODE #${tour} SUR ${listeBugs.length}`;
    document.getElementById("enonce-defi").innerHTML = `
        <p>Identifie l'erreur qui empêche la compilation de ce programme C :</p>
        <pre class="code-box">${echappementHTML(enigme.code)}</pre>
    `;

    const zoneInteraction = document.getElementById("zone-interaction");
    zoneInteraction.innerHTML = "";

    enigme.choix.forEach(proposition => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn-proposition";
        btn.innerHTML = `<i class="fa-regular fa-circle-dot"></i> <span>${echappementHTML(proposition)}</span>`;
        btn.onclick = () => Verifier(proposition);
        zoneInteraction.appendChild(btn);
    });

    lancerChronometre();
}

function Verifier(ReponseJoueur) {
    clearInterval(timerInterval);
    let reponseNettoyee = ReponseJoueur.toString().trim();
    if (reponseNettoyee === reponseCorrecte) {
        scoreActuel += 1;
        passerAuSuivant();
    } else {
        perdreUneVie();
    }
}

function perdreUneVie() {
    vies = vies - 1;
    mettreAJourHUD();

    if (vies <= 0) {
        declencherFinDePartie(false);
        return;
    }
    passerAuSuivant();
}

function passerAuSuivant() {
    if (tour < listeBugs.length) {
        tour = tour + 1;
        lancerEtape();
    } else {
        declencherFinDePartie(true);
    }
}

function enregistrerScoreBDD(scoreFinal) {
    fetch(API_SCORE, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            jeu: NOM_JEU,
            points_obtenus: scoreFinal
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.succes) return;
            // Score refusé : partie déjà jouée, session expirée, base indisponible…
            const zone = document.getElementById("zone-interaction");
            if (zone) {
                zone.insertAdjacentHTML("afterbegin",
                    `<p style="color: var(--accent-gold); margin-bottom: 12px;">${data.message || "Score non enregistré."}</p>`);
            }
        })
        .catch(err => console.error("Erreur d'envoi du score :", err));
}

function declencherFinDePartie(termine) {
    clearInterval(timerInterval);
    mettreAJourHUD();
    document.getElementById("affichage-chrono").innerHTML = `<i class="fa-solid fa-flag-checkered"></i> FIN`;

    enregistrerScoreBDD(scoreActuel);

    if (!termine) {
        document.getElementById("affichage-vies").innerHTML = `<i class="fa-solid fa-skull-crossbones"></i> ÉLIMINÉ`;
        document.getElementById("titre-defi").innerHTML = `<i class="fa-solid fa-triangle-exclamation" style="color: var(--accent-red);"></i> PARTIE TERMINÉE`;
        document.getElementById("enonce-defi").innerHTML = `
            <p>Vous avez épuisé vos 3 vies.</p>
            <p style="margin-top: 10px; font-size: 1.15rem; color: var(--accent-gold);">Score final enregistré : <strong>${scoreActuel} / 10 points</strong></p>
            <p style="margin-top: 10px; font-size: 0.9rem; color: var(--text-muted);">Ce jeu est maintenant verrouillé pour votre compte.</p>
        `;
    } else {
        document.getElementById("titre-defi").innerHTML = `<i class="fa-solid fa-trophy" style="color: var(--accent-gold);"></i> ÉPREUVE TERMINÉE`;
        document.getElementById("enonce-defi").innerHTML = `
            <p>Vous avez analysé les 10 bouts de code C !</p>
            <p style="margin-top: 10px; font-size: 1.15rem; color: var(--accent-gold);">Score final enregistré : <strong>${scoreActuel} / 10 points</strong></p>
            <p style="margin-top: 10px; font-size: 0.9rem; color: var(--text-muted);">Félicitations, votre score est validé et verrouillé.</p>
        `;
    }

    document.getElementById("zone-interaction").innerHTML = `
        <a class="btn btn--primary" href="../../classement-direct.php">
            <i class="fa-solid fa-ranking-star"></i> Voir le classement en direct
        </a>
    `;
}