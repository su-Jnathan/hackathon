(() => {
  'use strict';

  const STORAGE_KEY = 'devsquad.demo.v1';
  const GAME_REVISION = 'courses-2026-12-04-v3';
  const EMPTY_STATE = { users: [], records: {}, currentUserId: null, gameRevision: GAME_REVISION };
  const GAMES = [
    { id: 'quiz', name: 'Quiz Terre vivante', course: 'Géodynamique interne', duration: 10, partLabel: 'question', parts: 10, href: 'agro/quiz.html', description: 'Teste tes notions sur la structure terrestre, les séismes, les volcans et les roches magmatiques.' },
    { id: 'memory', name: 'Memory du bureau', course: 'Informatique générale et bureautique', duration: 10, partLabel: 'paire', parts: 10, href: 'agro/memory.html', description: 'Associe le vocabulaire du matériel et les notions de Word et Excel.' },
    { id: 'cycle', name: 'Cell Lab', course: 'Biologie cellulaire', duration: 10, partLabel: 'séquence', parts: 10, href: 'agro/cycle.html', description: 'Réorganise dix séquences sur le cycle cellulaire et les méthodes de cytologie.' },
    { id: 'parcelle', name: 'Atlas tectonique', course: 'Géodynamique interne', duration: 10, partLabel: 'question', parts: 10, href: 'agro/parcelle.html', description: 'Interprète dix situations de dorsale, subduction, collision et faille transformante.' },
    { id: 'fouille', name: 'Enquête documentaire', course: 'Méthodologie de la recherche documentaire', duration: 10, partLabel: 'mission', parts: 10, href: 'agro/fouille.html', description: 'Choisis les bons outils, opérateurs de recherche et critères de fiabilité des sources.' },
  ];

  function loadState() {
    try {
      const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
      if (stored && Array.isArray(stored.users)) {
        // Ignore the former team field so existing local accounts keep working as individual accounts.
        const users = stored.users.filter(Boolean).map(user => {
          const profile = { ...user };
          delete profile.teamId;
          return profile;
        });
        return {
          users,
          records: stored.gameRevision === GAME_REVISION && stored.records && typeof stored.records === 'object' ? stored.records : {},
          currentUserId: stored.currentUserId || null,
          gameRevision: GAME_REVISION,
        };
      }
    } catch (error) {
      // Une valeur locale illisible repart sur un état de démonstration vide.
    }
    return { ...EMPTY_STATE };
  }

  function saveState(state) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
  }

  function newId() {
    return window.crypto?.randomUUID
      ? window.crypto.randomUUID()
      : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
  }

  function currentUser() {
    const state = loadState();
    const user = state.users.find(item => item.id === state.currentUserId);
    return user ? { id: user.id, pseudo: user.pseudo, email: user.email || '' } : null;
  }

  function gameRecord(gameId, userId = currentUser()?.id) {
    if (!userId) return null;
    return loadState().records?.[userId]?.[gameId] || null;
  }

  function reserveGame(gameId, partDurationSeconds, partCount = 1) {
    const state = loadState();
    const userId = state.currentUserId;
    if (!userId || !state.users.some(user => user.id === userId)) return false;
    state.records[userId] ||= {};
    if (state.records[userId][gameId]) return false;
    state.records[userId][gameId] = {
      status: 'en_cours',
      score: 0,
      durationSeconds: partDurationSeconds * Math.max(1, Math.floor(Number(partCount) || 1)),
      partDurationSeconds,
      partCount: Math.max(1, Math.floor(Number(partCount) || 1)),
      startedAt: new Date().toISOString(),
    };
    saveState(state);
    return true;
  }

  function finishGame(gameId, score, interrupted = false) {
    const state = loadState();
    const userId = state.currentUserId;
    const record = userId && state.records?.[userId]?.[gameId];
    if (!record) return false;
    record.status = interrupted ? 'interrompu' : 'terminee';
    record.score = Math.max(0, Math.min(10, Math.round(Number(score) || 0)));
    record.finishedAt = new Date().toISOString();
    saveState(state);
    return true;
  }

  function makeSalt() {
    const bytes = window.crypto.getRandomValues(new Uint8Array(16));
    return Array.from(bytes, value => value.toString(16).padStart(2, '0')).join('');
  }

  async function hashPassword(password, salt) {
    if (!window.crypto?.subtle) {
      throw new Error('Pour créer un compte local, ouvre le site depuis localhost.');
    }
    const material = await window.crypto.subtle.importKey(
      'raw', new TextEncoder().encode(password), 'PBKDF2', false, ['deriveBits']
    );
    const bits = await window.crypto.subtle.deriveBits({
      name: 'PBKDF2', salt: new TextEncoder().encode(salt), iterations: 120000, hash: 'SHA-256',
    }, material, 256);
    return Array.from(new Uint8Array(bits), value => value.toString(16).padStart(2, '0')).join('');
  }

  function showMessage(element, message, kind = 'error') {
    if (!element) return;
    element.textContent = message;
    element.classList.toggle('account-error', kind === 'error');
    element.classList.toggle('account-alert', kind !== 'error');
    element.classList.toggle('account-alert--info', kind === 'info');
    element.classList.toggle('account-alert--success', kind === 'success');
    element.hidden = !message;
  }

  function afterLoginDestination() {
    const requested = new URLSearchParams(window.location.search).get('retour');
    return GAMES.some(game => game.href === requested) ? requested : 'dashboard.html';
  }

  function setupLogin() {
    const form = document.getElementById('login-form');
    if (!form) return;
    const message = document.getElementById('auth-message');
    const requested = afterLoginDestination();
    const registerLink = document.getElementById('register-link');
    if (registerLink && requested !== 'dashboard.html') {
      registerLink.href = `inscription.html?retour=${encodeURIComponent(requested)}`;
    }
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const button = form.querySelector('[type="submit"]');
      button.disabled = true;
      showMessage(message, '');
      const emailKey = form.elements.email.value.trim().toLocaleLowerCase('fr');
      const password = form.elements.mot_de_passe.value;
      const state = loadState();
      const user = state.users.find(item => (item.emailKey || (item.email || '').trim().toLocaleLowerCase('fr')) === emailKey);
      try {
        if (!user || await hashPassword(password, user.salt) !== user.passwordHash) {
          showMessage(message, 'Adresse e-mail ou mot de passe incorrect.');
          return;
        }
        user.email ||= form.elements.email.value.trim();
        user.emailKey ||= emailKey;
        state.currentUserId = user.id;
        saveState(state);
        window.location.assign(afterLoginDestination());
      } catch (error) {
        showMessage(message, error.message || 'Impossible de se connecter sur ce navigateur.');
      } finally {
        button.disabled = false;
      }
    });
  }

  function setupRegistration() {
    const form = document.getElementById('register-form');
    if (!form) return;
    const message = document.getElementById('auth-message');
    const requested = afterLoginDestination();
    const loginLink = document.getElementById('login-link');
    if (loginLink && requested !== 'dashboard.html') {
      loginLink.href = `connexion.html?retour=${encodeURIComponent(requested)}`;
    }
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const button = form.querySelector('[type="submit"]');
      button.disabled = true;
      showMessage(message, '');

      const pseudo = form.elements.pseudo.value.trim();
      const pseudoKey = pseudo.toLocaleLowerCase('fr');
      const email = form.elements.email.value.trim();
      const emailKey = email.toLocaleLowerCase('fr');
      const password = form.elements.mot_de_passe.value;
      const confirmation = form.elements.confirmation.value;
      const state = loadState();

      if (!/^[\p{L}\p{N}_-]{3,20}$/u.test(pseudo)) {
        showMessage(message, 'Choisis un pseudonyme de 3 à 20 caractères (lettres, chiffres, _ ou -).');
        button.disabled = false;
        return;
      }
      if (!email || !form.elements.email.validity.valid) {
        showMessage(message, 'Saisis une adresse e-mail valide.');
        button.disabled = false;
        return;
      }
      if (state.users.some(user => (user.emailKey || (user.email || '').trim().toLocaleLowerCase('fr')) === emailKey)) {
        showMessage(message, 'Cette adresse e-mail est déjà utilisée sur cet appareil.');
        button.disabled = false;
        return;
      }
      if (state.users.some(user => user.pseudoKey === pseudoKey)) {
        showMessage(message, 'Ce pseudonyme est déjà utilisé sur ce navigateur.');
        button.disabled = false;
        return;
      }
      if (password.length < 8) {
        showMessage(message, 'Choisis un mot de passe de 8 caractères minimum.');
        button.disabled = false;
        return;
      }
      if (password !== confirmation) {
        showMessage(message, 'Les deux mots de passe ne correspondent pas.');
        button.disabled = false;
        return;
      }

      try {
        const salt = makeSalt();
        const passwordHash = await hashPassword(password, salt);
        const user = { id: newId(), pseudo, pseudoKey, email, emailKey, salt, passwordHash };
        state.users.push(user);
        state.currentUserId = user.id;
        saveState(state);
        window.location.assign(afterLoginDestination());
      } catch (error) {
        showMessage(message, error.message || 'Le compte n’a pas pu être enregistré dans ce navigateur.');
      } finally {
        button.disabled = false;
      }
    });
  }

  function buildGameCard(game, record) {
    const card = document.createElement('article');
    card.className = 'account-game dashboard-game';
    card.dataset.status = record ? 'played' : 'available';

    const gameHead = document.createElement('div');
    gameHead.className = 'dashboard-game__head';
    const icon = document.createElement('span');
    icon.className = 'dashboard-game__icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = ({ quiz: '🌋', memory: '🖥️', cycle: '🧬', parcelle: '🌍', fouille: '🔎' })[game.id] || '🎮';
    const state = document.createElement('span');
    state.className = `dashboard-game__state ${record ? 'is-locked' : 'is-ready'}`;
    state.textContent = record ? (record.status === 'terminee' ? 'TERMINÉ' : 'VERROUILLÉ') : 'DISPONIBLE';
    gameHead.append(icon, state);

    const content = document.createElement('div');
    const course = document.createElement('p');
    course.className = 'account-eyebrow dashboard-game__course';
    course.textContent = game.course;
    const title = document.createElement('h3');
    title.textContent = game.name;
    title.className = 'dashboard-game__title';
    const description = document.createElement('p');
    description.textContent = game.description;
    content.append(course, title, description);

    const meta = document.createElement('div');
    meta.className = 'account-game__meta';
    const duration = document.createElement('span');
    duration.className = 'account-badge dashboard-game__duration';
    duration.textContent = game.parts + ' × ' + game.duration + ' S / ' + game.partLabel.toLocaleUpperCase('fr');
    duration.setAttribute('aria-label', game.parts + ' ' + game.partLabel + (game.parts > 1 ? 's' : '') + ', ' + game.duration + ' secondes par ' + game.partLabel);
    meta.append(duration);

    const score = record ? Math.max(0, Math.min(10, Number(record.score) || 0)) : 0;
    const scoreLine = document.createElement('div');
    scoreLine.className = 'dashboard-game__scoreline';
    const scoreLabel = document.createElement('span');
    scoreLabel.textContent = record?.status === 'terminee' ? 'MEILLEUR SCORE' : 'SCORE';
    const scoreValue = document.createElement('strong');
    scoreValue.textContent = `${score}/10`;
    scoreLine.append(scoreLabel, scoreValue);
    const scoreTrack = document.createElement('div');
    scoreTrack.className = 'dashboard-game__track';
    scoreTrack.setAttribute('role', 'progressbar');
    scoreTrack.setAttribute('aria-label', `Score de ${game.name}`);
    scoreTrack.setAttribute('aria-valuemin', '0');
    scoreTrack.setAttribute('aria-valuemax', '10');
    scoreTrack.setAttribute('aria-valuenow', String(score));
    const scoreBar = document.createElement('span');
    scoreBar.style.width = `${score * 10}%`;
    scoreTrack.append(scoreBar);

    let action;
    if (record) {
      action = document.createElement('button');
      action.type = 'button';
      action.className = 'account-button-secondary';
      action.disabled = true;
      action.textContent = '🔒 ESSAI CONSOMMÉ';
    } else {
      action = document.createElement('a');
      action.className = 'account-button dashboard-game__play';
      action.href = game.href;
      action.textContent = '▶ LANCER LE DÉFI';
    }

    card.append(gameHead, content, scoreLine, scoreTrack, meta, action);
    return card;
  }

  function setupDashboard() {
    const grid = document.getElementById('games-grid');
    if (!grid) return;
    const state = loadState();
    const user = state.users.find(item => item.id === state.currentUserId);
    if (!user) {
      window.location.replace('connexion.html?retour=dashboard.html');
      return;
    }

    document.getElementById('welcome-pseudo').textContent = user.pseudo;

    const records = state.records[user.id] || {};
    const played = GAMES.filter(game => records[game.id]);
    const finished = played.filter(game => records[game.id].status === 'terminee');
    const points = played.reduce((sum, game) => sum + (Number(records[game.id].score) || 0), 0);

    const xp = Math.max(0, Math.min(50, points));
    const ranks = [
      { level: 1, title: 'RECRUE', min: 0, next: 10 },
      { level: 2, title: 'EXPLORATEUR', min: 10, next: 25 },
      { level: 3, title: 'STRATÈGE', min: 25, next: 40 },
      { level: 4, title: 'VÉTÉRAN', min: 40, next: 50 },
      { level: 5, title: 'LÉGENDE', min: 50, next: 50 },
    ];
    const rank = [...ranks].reverse().find(item => xp >= item.min) || ranks[0];
    const nextRank = ranks.find(item => item.level === rank.level + 1);
    const rankProgress = nextRank ? ((xp - rank.min) / (rank.next - rank.min)) * 100 : 100;

    document.getElementById('stat-points').textContent = String(points);
    document.getElementById('stat-finished').textContent = `${finished.length}/5`;
    document.getElementById('stat-available').textContent = String(GAMES.length - played.length);
    document.getElementById('player-xp').textContent = String(xp);
    document.getElementById('rank-title').textContent = rank.title;
    document.getElementById('rank-level').textContent = `LVL ${String(rank.level).padStart(2, '0')}`;
    document.getElementById('xp-progress-bar').style.width = `${rankProgress}%`;
    const progress = document.getElementById('xp-progress');
    progress.setAttribute('aria-valuenow', String(xp));
    progress.setAttribute('aria-valuetext', `${xp} sur 50 XP`);
    document.getElementById('next-rank-note').textContent = nextRank
      ? `Encore ${nextRank.min - xp} XP pour atteindre le rang ${nextRank.title}.`
      : 'Rang maximal atteint. Tu as terminé la saison.';
    grid.replaceChildren(...GAMES.map(game => buildGameCard(game, records[game.id] || null)));

    document.querySelectorAll('[data-game-filter]').forEach(button => {
      button.addEventListener('click', () => {
        const filter = button.dataset.gameFilter;
        document.querySelectorAll('[data-game-filter]').forEach(item => {
          const selected = item === button;
          item.classList.toggle('is-active', selected);
          item.setAttribute('aria-pressed', String(selected));
        });
        grid.querySelectorAll('.dashboard-game').forEach(card => {
          card.hidden = filter !== 'all' && card.dataset.status !== filter;
        });
      });
    });

    const editPseudoButton = document.getElementById('edit-pseudo-button');
    const pseudoDialog = document.getElementById('pseudo-dialog');
    const pseudoForm = document.getElementById('pseudo-form');
    const pseudoInput = document.getElementById('pseudo-input');
    const profileEmailInput = document.getElementById('profile-email');
    const pseudoError = document.getElementById('pseudo-error');
    const pseudoFeedback = document.getElementById('pseudo-feedback');
    const cancelPseudoButton = document.getElementById('cancel-pseudo');
    if (editPseudoButton && pseudoDialog && pseudoForm && pseudoInput && profileEmailInput && pseudoError && pseudoFeedback && cancelPseudoButton) {
      let feedbackTimer;
      editPseudoButton.addEventListener('click', () => {
        pseudoInput.value = user.pseudo;
        profileEmailInput.value = user.email || '';
        pseudoError.hidden = true;
        pseudoInput.setAttribute('aria-invalid', 'false');
        profileEmailInput.setAttribute('aria-invalid', 'false');
        pseudoFeedback.hidden = true;
        pseudoDialog.showModal();
        pseudoInput.focus();
      });

      cancelPseudoButton.addEventListener('click', () => pseudoDialog.close());
      pseudoDialog.addEventListener('click', event => {
        if (event.target === pseudoDialog) pseudoDialog.close();
      });
      pseudoInput.addEventListener('input', () => {
        pseudoError.hidden = true;
        pseudoInput.setAttribute('aria-invalid', 'false');
      });
      profileEmailInput.addEventListener('input', () => {
        pseudoError.hidden = true;
        profileEmailInput.setAttribute('aria-invalid', 'false');
      });

      pseudoForm.addEventListener('submit', event => {
        event.preventDefault();
        const pseudo = pseudoInput.value.trim();
        const pseudoKey = pseudo.toLocaleLowerCase('fr');
        const email = profileEmailInput.value.trim();
        const emailKey = email.toLocaleLowerCase('fr');
        const setPseudoError = (message, input = pseudoInput) => {
          pseudoError.textContent = message;
          pseudoError.hidden = false;
          input.setAttribute('aria-invalid', 'true');
          input.focus();
        };

        if (!/^[\p{L}\p{N}_-]{3,20}$/u.test(pseudo)) {
          setPseudoError('Utilise 3 à 20 lettres, chiffres, tirets ou soulignés.', pseudoInput);
          return;
        }
        if (!email || !profileEmailInput.validity.valid) {
          setPseudoError('Saisis une adresse e-mail valide.', profileEmailInput);
          return;
        }

        const latest = loadState();
        if (latest.users.some(item => item.id !== user.id && (item.pseudoKey || (item.pseudo || '').toLocaleLowerCase('fr')) === pseudoKey)) {
          setPseudoError('Ce pseudo est déjà utilisé sur cet appareil.', pseudoInput);
          return;
        }
        if (latest.users.some(item => item.id !== user.id && (item.emailKey || (item.email || '').trim().toLocaleLowerCase('fr')) === emailKey)) {
          setPseudoError('Cette adresse e-mail est déjà utilisée sur cet appareil.', profileEmailInput);
          return;
        }

        const latestUser = latest.users.find(item => item.id === user.id);
        if (!latestUser) return;
        latestUser.pseudo = pseudo;
        latestUser.pseudoKey = pseudoKey;
        latestUser.email = email;
        latestUser.emailKey = emailKey;
        try {
          saveState(latest);
        } catch (error) {
          setPseudoError('Le profil n’a pas pu être enregistré. Réessaie.');
          return;
        }

        user.pseudo = pseudo;
        user.email = email;
        document.getElementById('welcome-pseudo').textContent = pseudo;
        pseudoDialog.close();
        pseudoFeedback.textContent = `Profil mis à jour : ${pseudo}`;
        pseudoFeedback.hidden = false;
        window.clearTimeout(feedbackTimer);
        feedbackTimer = window.setTimeout(() => { pseudoFeedback.hidden = true; }, 3200);
      });
    }

    const logout = document.getElementById('logout-button');
    logout.addEventListener('click', () => {
      const current = loadState();
      current.currentUserId = null;
      saveState(current);
      window.location.assign('connexion.html');
    });

  }

  window.DevSquad = {
    games: GAMES,
    currentUser,
    gameRecord,
    reserveGame,
    finishGame,
  };

  document.addEventListener('DOMContentLoaded', () => {
    const page = document.body.dataset.page;
    if (page === 'login' && currentUser()) {
      window.location.replace('dashboard.html');
      return;
    }
    if (page === 'register' && currentUser()) {
      window.location.replace('dashboard.html');
      return;
    }
    if (page === 'login') setupLogin();
    if (page === 'register') setupRegistration();
    if (page === 'dashboard') setupDashboard();
  });
})();
