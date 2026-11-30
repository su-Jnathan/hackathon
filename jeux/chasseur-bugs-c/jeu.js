/**
 * Chasseur de bugs C — affichage.
 * Questions, chrono, vies et correction sont sur le serveur (api.php,
 * questions.php) : ce script n'affiche que ce qu'il reçoit.
 * Une partie interrompue par un rechargement de page reprend où elle en était.
 */
'use strict';

let vies = 3;
let scoreActuel = 0;
let total = 10;
let question = null;      // question affichée, sans sa bonne réponse
let echeance = 0;         // fin du temps de réflexion (performance.now)
let timerInterval = null;
let enAttente = false;    // une réponse est en cours de correction

const $id = (id) => document.getElementById(id);

// Vérification au chargement : épreuve déjà passée, ou partie à reprendre.
window.addEventListener('DOMContentLoaded', async () => {
    $id('btn-demarrer').addEventListener('click', demarrerPartie);

    const data = await Epreuve.statut();
    if (data.deja_joue) afficherDejaJoue(data.points);
    else if (data.en_cours) demarrerPartie();
});

function lienClassement(texte) {
    return `
        <a class="btn btn--primary" href="../../classement-direct.php">
            <i class="fa-solid fa-ranking-star"></i> ${texte}
        </a>
    `;
}

function afficherDejaJoue(points) {
    const score = Number.isInteger(points) ? points : 0;
    $id('titre-defi').innerHTML = `<i class="fa-solid fa-lock" style="color: var(--accent-red);"></i> ÉPREUVE DÉJÀ COMPLÉTÉE`;
    $id('enonce-defi').innerHTML = `
        <p style="color: var(--accent-gold); font-size: 1.1rem; margin-bottom: 15px;">
            Vous avez déjà participé à ce jeu et obtenu <strong>${score} / 10 points</strong>.
        </p>
        <p>Règle du hackathon : <strong>Une seule tentative par jeu est autorisée.</strong> Votre score est définitivement enregistré dans le classement.</p>
    `;
    $id('zone-interaction').innerHTML = lienClassement('Voir le classement général');
}

// Message du serveur : toujours en texte brut.
function afficherMessage(texte, reprendre) {
    const zone = $id('zone-interaction');
    zone.querySelector('.message-jeu')?.remove();
    const message = document.createElement('p');
    message.className = 'message-jeu';
    message.style.cssText = 'color: var(--accent-gold); margin-bottom: 12px;';
    message.textContent = texte;
    zone.prepend(message);

    if (reprendre) {
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'btn btn--primary';
        bouton.textContent = 'Reprendre';
        bouton.addEventListener('click', () => {
            bouton.disabled = true;
            chargerQuestion();
        });
        zone.replaceChildren(message, bouton);
    }
}

function echappementHTML(str) {
    return str
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function mettreAJourHUD() {
    $id('affichage-tour').innerText = `CODE ${question ? question.numero : total} / ${total}`;
    $id('affichage-score').innerHTML = `<i class="fa-solid fa-star"></i> ${scoreActuel} / 10 PTS`;
    $id('affichage-vies').innerHTML = `<i class="fa-solid fa-heart"></i> ${vies} VIES`;
}

// État renvoyé par le serveur après chaque appel.
function appliquer(data) {
    vies = data.vies;
    scoreActuel = data.score;
    total = data.total;
    question = data.question || null;

    if (data.fini || !question) declencherFinDePartie(vies > 0);
    else lancerEtape();
}

async function demarrerPartie() {
    if (enAttente) return;
    enAttente = true;
    const data = await Epreuve.demarrer();
    enAttente = false;

    if (data.succes) chargerQuestion();
    else if (data.statut === 409) afficherDejaJoue(data.points);
    else afficherMessage(data.message || 'Impossible de démarrer la partie.');
}

async function chargerQuestion() {
    const data = await Epreuve.question();
    if (data.succes) appliquer(data);
    else afficherMessage(data.message || 'Partie indisponible.', data.statut === 0);
}

function afficherChrono() {
    const reste = Math.max(0, Math.ceil((echeance - performance.now()) / 1000));
    $id('affichage-chrono').innerHTML = `<i class="fa-solid fa-hourglass-half fa-spin"></i> ${reste}s`;
    if (reste <= 0) verifier(null);
}

function lancerEtape() {
    enAttente = false;
    mettreAJourHUD();

    $id('titre-defi').innerHTML = `<i class="fa-solid fa-bug" style="color: var(--accent-fire);"></i> CODE #${question.numero} SUR ${total}`;
    $id('enonce-defi').innerHTML = `
        <p>Identifie l'erreur qui empêche la compilation de ce programme C :</p>
        <pre class="code-box">${echappementHTML(question.code)}</pre>
    `;

    const zoneInteraction = $id('zone-interaction');
    zoneInteraction.innerHTML = '';

    question.choix.forEach((proposition, index) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn-proposition';
        btn.innerHTML = `<i class="fa-regular fa-circle-dot"></i> <span>${echappementHTML(proposition)}</span>`;
        btn.addEventListener('click', () => verifier(index));
        zoneInteraction.appendChild(btn);
    });

    echeance = performance.now() + question.reste_ms;
    clearInterval(timerInterval);
    timerInterval = setInterval(afficherChrono, 250);
    afficherChrono();
}

// choix : indice de la proposition, ou null quand le temps est écoulé.
async function verifier(choix) {
    if (enAttente || !question) return;
    enAttente = true;
    clearInterval(timerInterval);
    document.querySelectorAll('.btn-proposition').forEach((btn) => { btn.disabled = true; });

    const data = await Epreuve.repondre(question.numero, choix);
    if (data.succes) appliquer(data);
    else afficherMessage(data.message || 'Réponse non enregistrée.', true);
}

function declencherFinDePartie(termine) {
    clearInterval(timerInterval);
    question = null;
    mettreAJourHUD();
    $id('affichage-chrono').innerHTML = `<i class="fa-solid fa-flag-checkered"></i> FIN`;

    if (!termine) {
        $id('affichage-vies').innerHTML = `<i class="fa-solid fa-skull-crossbones"></i> ÉLIMINÉ`;
        $id('titre-defi').innerHTML = `<i class="fa-solid fa-triangle-exclamation" style="color: var(--accent-red);"></i> PARTIE TERMINÉE`;
        $id('enonce-defi').innerHTML = `
            <p>Vous avez épuisé vos 3 vies.</p>
            <p style="margin-top: 10px; font-size: 1.15rem; color: var(--accent-gold);">Score final enregistré : <strong>${scoreActuel} / 10 points</strong></p>
            <p style="margin-top: 10px; font-size: 0.9rem; color: var(--text-muted);">Ce jeu est maintenant verrouillé pour votre compte.</p>
        `;
    } else {
        $id('titre-defi').innerHTML = `<i class="fa-solid fa-trophy" style="color: var(--accent-gold);"></i> ÉPREUVE TERMINÉE`;
        $id('enonce-defi').innerHTML = `
            <p>Vous avez analysé les 10 bouts de code C !</p>
            <p style="margin-top: 10px; font-size: 1.15rem; color: var(--accent-gold);">Score final enregistré : <strong>${scoreActuel} / 10 points</strong></p>
            <p style="margin-top: 10px; font-size: 0.9rem; color: var(--text-muted);">Félicitations, votre score est validé et verrouillé.</p>
        `;
    }

    $id('zone-interaction').innerHTML = lienClassement('Voir le classement en direct');
}
