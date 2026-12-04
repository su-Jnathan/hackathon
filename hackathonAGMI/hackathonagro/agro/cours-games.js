/* Cinq défis solo construits à partir des supports de cours fournis. */
(() => {
  'use strict';
  const mix = a => a.map(x => [Math.random(), x]).sort((x, y) => x[0] - y[0]).map(x => x[1]);
  const scoreOf = (n, total) => Math.round(n * 10 / total);
  const mcq = (prompt, good, bad1, bad2, explain) => ({
    prompt,
    answers: mix([
      { label: good, ok: true },
      { label: bad1, ok: false },
      { label: bad2, ok: false }
    ]),
    explain
  });
  function runChoices(ctx, rounds, label) {
    let round = 0, correct = 0, locked = false;
    function show() {
      locked = false;
      const item = rounds[round];
      const answers = item.answers || mix(item.choices);
      ctx.arena.innerHTML = '<div class="q-cat"></div><h2 style="font-size:1.1rem;line-height:1.45"></h2><div id="answers"></div><p class="msg" aria-live="polite"></p>';
      ctx.arena.querySelector('.q-cat').textContent = label + ' ' + (round + 1) + '/' + rounds.length;
      ctx.arena.querySelector('h2').textContent = item.prompt;
      const list = ctx.arena.querySelector('#answers');
      answers.forEach(answer => {
        const button = document.createElement('button');
        button.type = 'button'; button.className = 'opt'; button.textContent = answer.label;
        button.addEventListener('click', () => choose(button, answer, answers, item.explain));
        list.append(button);
      });
    }
    function choose(button, answer, answers, explain) {
      if (locked || ctx.over) return;
      locked = true;
      [...ctx.arena.querySelectorAll('.opt')].forEach((node, i) => {
        node.disabled = true;
        if (answers[i].ok) node.classList.add('ok');
      });
      if (answer.ok) { correct++; ctx.setScore(scoreOf(correct, rounds.length)); }
      else button.classList.add('ko');
      ctx.arena.querySelector('.msg').textContent = (answer.ok ? '✔ Exact. ' : '✘ À retenir. ') + explain;
      window.setTimeout(() => {
        if (ctx.over) return;
        round++;
        if (round === rounds.length) { ctx.finish(); return; }
        ctx.nextPart(); show();
      }, 700);
    }
    show();
  }
  const quizPool = [
    mcq('Que désigne la géodynamique interne ?', 'Les phénomènes géologiques qui prennent naissance à l’intérieur de la Terre', 'L’étude exclusive des organismes fossiles', 'La mesure de la météo à la surface', 'Le cours étudie les phénomènes géologiques internes et leurs conséquences visibles.'),
    mcq('Quelle limite sépare la croûte du manteau ?', 'La discontinuité de Mohorovicic (Moho)', 'La discontinuité de Gutenberg', 'La limite entre la troposphère et la stratosphère', 'Le Moho sépare la croûte du manteau.'),
    mcq('Quelles couches composent la croûte océanique, du sommet à la base ?', 'Sédiments, basaltes puis gabbros', 'Granite, calcaire puis charbon', 'Argile, sel puis quartz', 'Le support décrit une couche sédimentaire, une couche basaltique et du gabbro.'),
    mcq('Quel argument morphologique soutenait la dérive des continents ?', 'L’emboîtement des côtes de l’Afrique et de l’Amérique du Sud', 'La même altitude pour toutes les montagnes', 'La présence d’eau douce dans chaque océan', 'Le cours cite la concordance des côtes comme argument morphologique.'),
    mcq('Où se crée principalement la lithosphère océanique ?', 'Aux dorsales océaniques', 'Au centre des continents stables', 'Dans les fosses de subduction', 'Aux dorsales, le magma basaltique forme de la nouvelle croûte océanique.'),
    mcq('Que se passe-t-il à une frontière divergente ?', 'Deux plaques s’écartent', 'Deux plaques coulissent côte à côte', 'Deux plaques continentales se soudent', 'Une dorsale est une limite où deux plaques s’écartent.'),
    mcq('Que décrit la subduction ?', 'La descente d’une lithosphère sous une autre dans l’asthénosphère', 'La remontée d’un continent dans l’atmosphère', 'La disparition des ondes dans la croûte', 'Le cours définit la subduction comme l’enfoncement d’une plaque dans l’asthénosphère.'),
    mcq('Comment le cours définit-il un séisme ?', 'Une vibration brusque liée à la libération d’énergie accumulée', 'Une lente dissolution des roches par l’eau', 'Une variation quotidienne de température', 'Un séisme est un mouvement vibratoire brusque après libération d’énergie.'),
    mcq('Quelle différence le support fait-il entre magnitude et intensité ?', 'La magnitude exprime l’énergie libérée; l’intensité décrit les effets observés', 'La magnitude mesure les dégâts; l’intensité mesure la profondeur', 'Les deux mots désignent la même mesure', 'Le cours distingue l’énergie totale libérée des dégâts constatés sur le terrain.'),
    mcq('Dans quel ordre arrivent les ondes sismiques citées ?', 'P, puis S, puis L', 'L, puis P, puis S', 'S, puis L, puis P', 'Le support classe les trains d’ondes dans l’ordre P, S et L.'),
    mcq('Quelles ondes sont les plus rapides ?', 'Les ondes P', 'Les ondes S', 'Les ondes L', 'Les ondes P précèdent les ondes S puis L.'),
    mcq('Quelles ondes de surface sont associées aux dégâts matériels ?', 'Les ondes L', 'Les ondes P', 'Les ondes S', 'Les ondes L circulent à la surface et sont associées aux dégâts matériels.'),
    mcq('Quel volcanisme produit des laves basaltiques fluides et des volcans boucliers ?', 'Le type hawaïen', 'Le type péléen', 'Le type vulcanien', 'Le volcanisme hawaïen est effusif, basaltique et forme des édifices à faible pente.'),
    mcq('Que caractérise le volcanisme péléen (doméen) ?', 'Une lave visqueuse et des nuées ardentes', 'Des laves fluides sans gaz', 'Une absence de produits solides', 'Le support relie les laves visqueuses et les nuées ardentes au type péléen.'),
    mcq('Quelle roche magmatique se forme en profondeur ?', 'Le gabbro, roche intrusive', 'Le basalte, roche sédimentaire', 'Le calcaire, roche volcanique', 'Le cours cite le gabbro comme roche plutonique ou intrusive.'),
    mcq('Quelle roche volcanique est associée aux laves basaltiques ?', 'Le basalte', 'Le gabbro', 'La diorite', 'Le basalte est une roche éruptive ou extrusive.'),
    mcq('Quels minéraux cristallisent tôt pendant le refroidissement du magma ?', 'L’olivine, puis les pyroxènes', 'Le quartz uniquement', 'La calcite puis le gypse', 'Le support décrit l’olivine d’abord, puis les pyroxènes et les amphiboles.')
  ];
  const missionsDoc = [
    mcq('Tu veux retrouver les livres et revues possédés par la bibliothèque. Quel outil consulter ?', 'Le catalogue de la bibliothèque', 'La bibliographie de ton devoir', 'Le moteur de fichiers de ton ordinateur', 'Le catalogue recense les documents de la bibliothèque et leurs références.'),
    mcq('Tu veux élargir une requête en acceptant des synonymes. Quel opérateur choisir ?', 'OU', 'ET', 'SAUF', 'OU accepte l’un ou l’autre terme; ET relie des concepts et SAUF en exclut un.'),
    mcq('Où indiquer les références des documents utilisés pour éviter le plagiat ?', 'Dans une bibliographie', 'Dans le titre seulement', 'Dans un dossier sans nom', 'La bibliographie répertorie les documents utilisés et aide à les retrouver.'),
    mcq('Quel indice aide à évaluer la crédibilité d’une page Web ?', 'L’auteur ou l’organisme responsable est identifié', 'Le site contient beaucoup de couleurs', 'La page apparaît en premier dans les résultats', 'Le cours demande d’identifier la source et de vérifier son autorité.'),
    mcq('Quel type de document aide à actualiser ou compléter une documentation ?', 'Un article de périodique', 'Un thésaurus uniquement', 'Un dictionnaire de langue uniquement', 'Le support indique que les périodiques peuvent actualiser ou compléter la documentation.'),
    mcq('Que faire avant de lancer une recherche dans les catalogues ?', 'Analyser le sujet et repérer les mots-clés', 'Ouvrir le premier lien sans lire le sujet', 'Écrire la bibliographie avant la recherche', 'L’analyse du sujet aide à le délimiter et à choisir les concepts utiles.'),
    mcq('Comment vérifier une information trouvée sur un site Web ?', 'La croiser avec d’autres sources et vérifier les références', 'Ignorer la date et l’auteur', 'Copier le texte sans citer la source', 'Le support conseille de croiser les sources et d’examiner les références.'),
    mcq('Que faut-il éviter en priorité dans une recherche par mots-clés ?', 'Les mots vides comme les articles et les pronoms', 'Les noms importants du sujet', 'Les synonymes utiles', 'Le cours recommande des mots clairs et d’éviter les mots vides.'),
    mcq('Quel outil propose des synonymes et des termes associés à un concept ?', 'Le thésaurus', 'Le catalogue', 'La table des matières', 'Le thésaurus rassemble des termes, des synonymes et des notions associées.'),
    mcq('Dans un catalogue, que contient la notice d’un document ?', 'Une description de ses aspects physiques et intellectuels', 'Uniquement le nom de la bibliothèque', 'Seulement la date de son dernier emprunt', 'La notice décrit le document pour aider à l’identifier et à le retrouver.')
  ];
  const configs = {
    quiz: {
      jeu: 'quiz', niveau: 'Géodynamique interne · UIY', titre: 'Quiz <em>Terre vivante</em>',
      dureeSecondes: 10, partName: 'Question', partCount: 10,
      lead: 'Dix questions sur la structure terrestre, les plaques, les séismes, les volcans et les roches magmatiques. Dix secondes par question.',
      play(ctx) { runChoices(ctx, mix(quizPool).slice(0, 10), 'Question'); }
    },
    memory: {
      jeu: 'memory', niveau: 'Informatique générale et bureautique · UIY', titre: 'Memory <em>du bureau</em>',
      dureeSecondes: 10, partName: 'Paire', partCount: 10,
      lead: 'Retrouve dix associations du cours d’informatique et bureautique. Dix secondes pour chaque paire.',
      play(ctx) {
        const pairs = mix([
          ['CPU', 'Exécute les instructions'], ['GPU', 'Calcule les images affichées'],
          ['RAM', 'Mémoire de travail volatile'], ['SSD', 'Stockage flash sans pièce mobile'],
          ['Système d’exploitation', 'Gère le matériel et les applications'],
          ['Classeur Excel', 'Fichier qui contient une ou plusieurs feuilles'],
          ['Cellule B3', 'Intersection de la colonne B et de la ligne 3'],
          ['Formule Excel', 'Commence toujours par le signe ='],
          ['Référence A1', 'Relative : elle change à la recopie'],
          ['Référence $A$1', 'Absolue : elle reste fixe à la recopie'],
          ['SOMME', 'Additionne les valeurs d’une plage'],
          ['Feuille Excel', 'Onglet d’un classeur'], ['Ctrl + S', 'Enregistre le fichier'],
          ['HDD', 'Stockage sur plateaux magnétiques tournants'],
          ['Word', 'Traitement de texte'],
          ['Ctrl + 1', 'Ouvre le format de cellule dans Excel'],
          ['Plage A1:C5', 'Ensemble rectangulaire de cellules']
        ]).slice(0, 10);
        const cards = mix(pairs.flatMap((pair, id) => [{ id, label: pair[0] }, { id, label: pair[1] }]));
        let found = 0, open = [], locked = false;
        ctx.arena.innerHTML = '<div class="q-cat">Paire 1/10 · notion et définition</div><p class="msg">Retourne deux cartes et retrouve leur association.</p><div class="grid" id="cards" style="grid-template-columns:repeat(auto-fit,minmax(125px,1fr));max-width:780px;margin:auto"></div>';
        const grid = ctx.arena.querySelector('#cards');
        cards.forEach(card => {
          const button = document.createElement('button');
          button.type = 'button'; button.className = 'tile'; button.style.aspectRatio = 'auto'; button.style.minHeight = '76px'; button.style.fontSize = '.82rem'; button.style.lineHeight = '1.3'; button.textContent = '▦';
          button.addEventListener('click', () => flip(button, card)); grid.append(button);
        });
        function flip(button, card) {
          if (locked || ctx.over || button.dataset.found || open.some(x => x.button === button)) return;
          button.textContent = card.label; button.dataset.open = '1'; button.style.borderColor = 'var(--green-2)';
          open.push({ button, card });
          if (open.length !== 2) return;
          const [a, b] = open;
          if (a.card.id === b.card.id) {
            [a.button, b.button].forEach(x => { x.dataset.found = '1'; x.classList.add('good'); x.style.borderColor = ''; });
            found++; ctx.setScore(scoreOf(found, 10)); open = [];
            if (found === 10) { ctx.arena.querySelector('.q-cat').textContent = '10/10 paires trouvées'; ctx.arena.querySelector('.msg').textContent = '✔ Matériel, Word et Excel bien mémorisés.'; window.setTimeout(() => ctx.finish(), 450); return; }
            ctx.arena.querySelector('.q-cat').textContent = 'Paire ' + (found + 1) + '/10 · notion et définition';
            ctx.arena.querySelector('.msg').textContent = '✔ Bonne association. Prochaine paire !'; ctx.nextPart(); return;
          }
          locked = true; ctx.arena.querySelector('.msg').textContent = 'Pas encore : observe les notions, puis réessaie.';
          window.setTimeout(() => { [a.button, b.button].forEach(x => { x.textContent = '▦'; delete x.dataset.open; x.style.borderColor = ''; }); open = []; locked = false; }, 550);
        }
      }
    },
    cycle: {
      jeu: 'cycle', niveau: 'Biologie cellulaire · UIY', titre: 'Cell <em>Lab</em>',
      dureeSecondes: 10, partName: 'Question', partCount: 10,
      lead: 'Réorganise dix séquences de biologie cellulaire : cycle, mitose, méiose, histoire de la cellule et préparation microscopique. Dix secondes par question.',
      play(ctx) {
        const rounds = [
          { title: 'Interphase', prompt: 'Choisis les trois phases de l’interphase dans leur ordre.', order: ['G1', 'S · réplication de l’ADN', 'G2', 'M · mitose'], target: ['G1', 'S · réplication de l’ADN', 'G2'] },
          { title: 'Mitose', prompt: 'Remets les phases de mitose dans l’ordre du cours.', order: ['Prophase', 'Prométaphase', 'Métaphase', 'Anaphase', 'Télophase'], target: ['Prophase', 'Prométaphase', 'Métaphase', 'Anaphase', 'Télophase'] },
          { title: 'Fin de mitose', prompt: 'Ordonne ces étapes, de la séparation des chromatides à la division du cytoplasme.', order: ['Anaphase', 'Télophase', 'Cytodiérèse', 'Prophase'], target: ['Anaphase', 'Télophase', 'Cytodiérèse'] },
          { title: 'Préparation microscopique', prompt: 'Après le prélèvement, ordonne ces étapes qui précèdent la clarification.', order: ['Fixation', 'Lavage', 'Déshydratation', 'Clarification', 'Prélèvement'], target: ['Fixation', 'Lavage', 'Déshydratation'] },
          { title: 'Inclusion et coupe', prompt: 'Après la déshydratation, ordonne les étapes jusqu’à la coupe.', order: ['Clarification', 'Inclusion', 'Coupe au microtome', 'Coloration'], target: ['Clarification', 'Inclusion', 'Coupe au microtome'] },
          { title: 'Fin de préparation de la lame', prompt: 'Après la coupe au microtome, que fait-on dans quel ordre ?', order: ['Coloration', 'Montage', 'Fixation', 'Prélèvement'], target: ['Coloration', 'Montage'] },
          { title: 'Histoire de la cellule', prompt: 'Remets ces étapes historiques de la théorie cellulaire en ordre chronologique.', order: ['Hooke · 1665', 'Schleiden · 1838', 'Schwann · 1839', 'Virchow · 1855'], target: ['Hooke · 1665', 'Schleiden · 1838', 'Schwann · 1839', 'Virchow · 1855'] },
          { title: 'Méiose I', prompt: 'Remets les grandes phases de la première division méiotique dans l’ordre.', order: ['Prophase I', 'Métaphase I', 'Anaphase I', 'Télophase I'], target: ['Prophase I', 'Métaphase I', 'Anaphase I', 'Télophase I'] },
          { title: 'Prophase I', prompt: 'Ordonne les sous-étapes de la prophase I citées dans le cours.', order: ['Leptotène', 'Zygotène', 'Pachytène', 'Diplotène', 'Diacinèse'], target: ['Leptotène', 'Zygotène', 'Pachytène', 'Diplotène', 'Diacinèse'] },
          { title: 'Méiose II', prompt: 'Remets les grandes phases de la deuxième division méiotique dans l’ordre.', order: ['Prophase II', 'Métaphase II', 'Anaphase II', 'Télophase II'], target: ['Prophase II', 'Métaphase II', 'Anaphase II', 'Télophase II'] }
        ];
        let r = 0, won = 0, step = 0, closed = false;
        function show() {
          closed = false; step = 0; const data = rounds[r];
          ctx.arena.innerHTML = '<div class="q-cat"></div><h2 style="font-size:1.05rem;line-height:1.4"></h2><div class="grid" id="steps" style="grid-template-columns:repeat(auto-fit,minmax(130px,1fr))"></div><p class="msg" aria-live="polite"></p>';
          ctx.arena.querySelector('.q-cat').textContent = 'Question ' + (r + 1) + '/10 · ' + data.title;
          ctx.arena.querySelector('h2').textContent = data.prompt;
          const grid = ctx.arena.querySelector('#steps');
          mix(data.order).forEach(label => {
            const button = document.createElement('button');
            button.type = 'button'; button.className = 'tile'; button.style.aspectRatio = 'auto'; button.style.minHeight = '68px'; button.style.padding = '12px 8px'; button.style.fontSize = '.82rem'; button.textContent = label;
            button.addEventListener('click', () => choose(button, label)); grid.append(button);
          });
        }
        function choose(button, label) {
          if (closed || ctx.over) return;
          const target = rounds[r].target;
          if (label === target[step]) {
            button.disabled = true; button.classList.add('good'); step++;
            if (step === target.length) { finish(true, '✔ Séquence exacte : ' + target.join(' → ')); return; }
            ctx.arena.querySelector('.msg').textContent = '✔ Étape correcte. Continue !'; return;
          }
          button.classList.add('ko'); finish(false, 'Ordre attendu : ' + target.join(' → '));
        }
        function finish(ok, message) {
          if (closed) return; closed = true;
          if (ok) { won++; ctx.setScore(scoreOf(won, 10)); }
          ctx.arena.querySelector('.msg').textContent = message;
          [...ctx.arena.querySelectorAll('.tile')].forEach(x => { x.disabled = true; });
          window.setTimeout(() => { if (ctx.over) return; r++; if (r === rounds.length) { ctx.finish(); return; } ctx.nextPart(); show(); }, 700);
        }
        show();
      }
    },
    parcelle: {
      jeu: 'parcelle', niveau: 'Géodynamique interne · Tectonique des plaques', titre: 'Atlas <em>tectonique</em>',
      dureeSecondes: 10, partName: 'Question', partCount: 10,
      lead: 'Lis les mouvements des plaques et identifie le type de frontière dans dix situations du cours. Dix secondes par question.',
      play(ctx) {
        const cases = [
          { name: 'Dorsale médio-océanique', type: 'divergente', clue: 'Les deux plaques s’écartent et du magma basaltique remonte à leur limite.', explain: 'À une dorsale, les plaques s’éloignent et une nouvelle croûte océanique se crée.' },
          { name: 'Rift continental', type: 'divergente', clue: 'La lithosphère continentale s’étire et se fracture.', explain: 'Les rifts continentaux font partie des zones de distension ou divergence.' },
          { name: 'Expansion du plancher océanique', type: 'divergente', clue: 'La croûte océanique se forme à une dorsale puis s’éloigne de son axe.', explain: 'Le cours décrit l’expansion à partir des dorsales médio-océaniques.' },
          { name: 'Subduction des Andes', type: 'convergente', clue: 'Une plaque océanique s’enfonce sous le continent sud-américain.', explain: 'La subduction est une convergence; le cours cite les Andes.' },
          { name: 'Naissance de l’Himalaya', type: 'convergente', clue: 'Les plaques indienne et eurasiatique entrent en collision.', explain: 'Le cours relie cette collision continentale à la formation de l’Himalaya.' },
          { name: 'Fosse océanique', type: 'convergente', clue: 'Une plaque lithosphérique plonge dans l’asthénosphère sous une autre plaque.', explain: 'L’enfoncement d’une plaque sous une autre définit la subduction, une convergence.' },
          { name: 'Faille transformante', type: 'transformante', clue: 'Deux plaques glissent latéralement l’une par rapport à l’autre.', explain: 'Les frontières transformantes correspondent au coulissage latéral des plaques.' },
          { name: 'Faille de San Andreas', type: 'transformante', clue: 'Cette grande faille active de Californie marque un coulissage entre plaques.', explain: 'Le cours donne San Andreas comme exemple de faille active majeure.' },
          { name: 'Marge de subduction', type: 'convergente', clue: 'La lithosphère océanique, plus dense, s’enfonce sous une plaque continentale.', explain: 'Le cours décrit cette limite comme une convergence océan-continent.' },
          { name: 'Axe d’une dorsale', type: 'divergente', clue: 'Une vallée axiale est comblée par l’arrivée de magmas basaltiques neufs.', explain: 'Une dorsale est une frontière divergente qui crée de la croûte océanique.' }
        ];
        let r = 0, won = 0, locked = false;
        function diagram(type) {
          let a = '', b = '';
          if (type === 'divergente') { a = '<path d="M145 73 H65"'; b = '<path d="M215 73 H295"'; }
          else if (type === 'convergente') { a = '<path d="M65 73 H145"'; b = '<path d="M295 73 H215"'; }
          else { a = '<path d="M95 82 V48"'; b = '<path d="M265 48 V82"'; }
          const tail = ' stroke="#f1c27d" stroke-width="6" marker-end="url(#arrow)"/>';
          return '<svg viewBox="0 0 360 118" role="img" aria-label="Schéma simplifié du mouvement des plaques" style="display:block;width:100%;max-width:420px;margin:12px auto 18px"><defs><marker id="arrow" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto"><path d="M0 0 L8 4 L0 8 Z" fill="#f1c27d"/></marker></defs><rect x="12" y="20" width="155" height="82" rx="8" fill="#24553b" stroke="#69c58d" stroke-width="2"/><rect x="193" y="20" width="155" height="82" rx="8" fill="#38526d" stroke="#87b9e7" stroke-width="2"/><text x="88" y="44" text-anchor="middle" fill="#fff" font-size="12">Plaque A</text><text x="270" y="44" text-anchor="middle" fill="#fff" font-size="12">Plaque B</text>' + a + tail + b + tail + '</svg>';
        }
        const labels = { divergente: 'Divergente', convergente: 'Convergente', transformante: 'Transformante' };
        function show() {
          locked = false; const item = cases[r];
          ctx.arena.innerHTML = '<div class="q-cat">Question ' + (r + 1) + '/10 · lecture de carte</div><h2 style="font-size:1.08rem;line-height:1.4"></h2><div id="diagram"></div><p class="msg"></p><div id="answers"></div>';
          ctx.arena.querySelector('h2').textContent = item.name;
          ctx.arena.querySelector('#diagram').innerHTML = diagram(item.type);
          ctx.arena.querySelector('.msg').textContent = item.clue;
          const choices = mix(['divergente', 'convergente', 'transformante'].map(type => ({ label: labels[type], ok: type === item.type })));
          const list = ctx.arena.querySelector('#answers');
          choices.forEach(answer => {
            const button = document.createElement('button'); button.type = 'button'; button.className = 'opt'; button.textContent = answer.label;
            button.addEventListener('click', () => {
              if (locked || ctx.over) return; locked = true;
              [...ctx.arena.querySelectorAll('.opt')].forEach((node, i) => { node.disabled = true; if (choices[i].ok) node.classList.add('ok'); });
              if (answer.ok) { won++; ctx.setScore(scoreOf(won, 10)); } else button.classList.add('ko');
              ctx.arena.querySelector('.msg').textContent = (answer.ok ? '✔ Exact. ' : '✘ À retenir. ') + item.explain;
              window.setTimeout(() => { if (ctx.over) return; r++; if (r === cases.length) { ctx.finish(); return; } ctx.nextPart(); show(); }, 750);
            });
            list.append(button);
          });
        }
        show();
      }
    },
    fouille: {
      jeu: 'fouille', niveau: 'Méthodologie de la recherche documentaire', titre: 'Enquête <em>documentaire</em>',
      dureeSecondes: 10, partName: 'Mission', partCount: 10,
      lead: 'Résous dix missions sur les outils, les mots-clés, les documents et la fiabilité des sources. Dix secondes par mission.',
      play(ctx) { runChoices(ctx, mix(missionsDoc).slice(0, 10), 'Mission'); }
    }
  };
  window.CoursGames = configs;
})();
