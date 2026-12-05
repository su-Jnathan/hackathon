/* Moteur commun des jeux solo : 10 étapes de 10 secondes, essai et score gérés par l’API MySQL. */
(() => {
  'use strict';
  const DASHBOARD='../dashboard.php', MAX=10, REDIRECTION_MS=1400;
  const RANGS=[[2,'Débutant'],[5,'Apprenti'],[8,'Confirmé'],[10,'Expert']];
  window.addEventListener('pointermove',e=>{document.documentElement.style.setProperty('--mx',e.clientX+'px');document.documentElement.style.setProperty('--my',e.clientY+'px');},{passive:true});
  const $=(s,r=document)=>r.querySelector(s);
  const formatDuree=s=>s<60?`${s} s`:`${Math.floor(s/60)} min ${s%60} s`;
  const formatHorloge=ms=>{const s=Math.ceil(ms/1000);return `${String(Math.floor(s/60)).padStart(2,'0')}:${String(s%60).padStart(2,'0')}`;};
  async function request(url,payload,keepalive=false){
    const response=await fetch(url,{method:payload?'POST':'GET',credentials:'same-origin',headers:payload?{'Content-Type':'application/json'}:undefined,body:payload?JSON.stringify(payload):undefined,keepalive});
    let data={};try{data=await response.json();}catch(_){}
    if(!response.ok||data.ok===false)throw Object.assign(new Error(data.message||'Le serveur ne répond pas.'),{status:response.status,data});
    return data;
  }

  window.Agro={
    MAX,
    shuffle:a=>a.map(x=>[Math.random(),x]).sort((p,q)=>p[0]-q[0]).map(x=>x[1]),
    init(cfg){
      const jeu=cfg.jeu, dureeSecondes=Math.max(1,Math.floor(Number(cfg.dureeSecondes)||10)), DUREE=dureeSecondes*1000;
      const nombreParties=Math.max(1,Math.floor(Number(cfg.partCount)||1)), nomPartie=String(cfg.partName||'Partie'), app=$('#app');
      let actif=false,fini=false,score=0,raf=0,partieCourante=1,backendReady=false,starting=false,startedAt=0;
      const etiquettePartie=()=>nombreParties>1?`${nomPartie} ${partieCourante}/${nombreParties} · temps restant`:`Temps restant · ${nomPartie.toLocaleLowerCase('fr')}`;
      app.innerHTML=`<span class="tag">${cfg.niveau}</span><h1>${cfg.titre}</h1><p class="lead">${cfg.lead}</p>
        <div class="rules"><span class="rule">⏱ ${formatDuree(dureeSecondes)} par ${nomPartie.toLocaleLowerCase('fr')}</span><span class="rule">🔒 Une seule partie</span><span class="rule">💾 Score enregistré en base</span></div>
        <div class="card" id="intro"><button class="btn" id="go" disabled>Vérification du compte…</button><p class="notice" id="note" aria-live="polite"></p></div>
        <div class="card hidden" id="stage"><div class="sun" id="sun"><i id="sun-bar"></i></div><div class="clock"><span id="part-label">${etiquettePartie()}</span><b id="clock">${formatHorloge(DUREE)}</b><span class="sc">Points <b id="pts">0</b>/${MAX}</span></div><div id="arena"></div></div>
        <div class="card end hidden" id="end"></div>`;
      const go=$('#go'),note=$('#note');
      const lock=record=>{
        go.disabled=true;go.textContent='🔒 Déjà joué';
        const points=Math.max(0,Math.min(MAX,Math.round(Number(record?.score)||0)));
        note.textContent=`Ton essai est déjà utilisé (${points}/${MAX} points). `;
        const link=document.createElement('a');link.href=DASHBOARD;link.textContent='Voir mon tableau de bord →';note.append(link);
      };
      function lancerMinuteur(){
        cancelAnimationFrame(raf);const t0=performance.now(),bar=$('#sun-bar'),clock=$('#clock'),sun=$('#sun');
        bar.style.transform='scaleX(1)';clock.textContent=formatHorloge(DUREE);sun.classList.remove('hot');
        const tick=now=>{const left=Math.max(0,DUREE-(now-t0));bar.style.transform=`scaleX(${left/DUREE})`;clock.textContent=formatHorloge(left);sun.classList.toggle('hot',left<Math.min(15000,DUREE/10));if(left<=0){terminer(false);return;}raf=requestAnimationFrame(tick);};
        raf=requestAnimationFrame(tick);
      }
      const ctx={
        arena:$('#arena'),
        setScore(n){if(fini)return;score=Math.max(0,Math.min(MAX,Math.round(n)));$('#pts').textContent=score;},
        get score(){return score;},get over(){return fini;},
        nextPart(){if(!actif||fini||partieCourante>=nombreParties)return false;partieCourante++;$('#part-label').textContent=etiquettePartie();lancerMinuteur();return true;},
        finish(){terminer(false);}
      };
      async function terminer(interrupted){
        if(!actif||fini)return;fini=true;actif=false;cancelAnimationFrame(raf);
        const result={action:'finish',jeu,score};
        if(interrupted){request(`../api/enregistrer_score.php?jeu=${encodeURIComponent(jeu)}`,result,true).catch(()=>{});return;}
        const end=$('#end');$('#stage').classList.add('hidden');end.classList.remove('hidden');
        const rang=(RANGS.find(r=>score<=r[0])||RANGS[RANGS.length-1])[1];
        end.innerHTML=`<p>Partie terminée</p><div class="big">${score}/${MAX}</div><p class="rank">${rang}</p><p class="lead" style="margin:6px 0 0">Enregistrement du score…</p>`;
        try{await request(`../api/enregistrer_score.php?jeu=${encodeURIComponent(jeu)}`,result);end.querySelector('.lead').textContent='Score enregistré. Retour au tableau de bord…';}
        catch(error){end.querySelector('.lead').textContent='La partie est terminée, mais le score n’a pas pu être confirmé. Vérifie la connexion à la base.';}
        setTimeout(()=>location.replace(DASHBOARD),REDIRECTION_MS);
      }
      async function demarrer(){
        if(!backendReady||starting||fini)return;starting=true;go.disabled=true;note.textContent='Réservation de ta tentative…';
        try{
          await request(`../api/enregistrer_score.php?jeu=${encodeURIComponent(jeu)}`,{action:'start',jeu});
          $('#intro').classList.add('hidden');$('#stage').classList.remove('hidden');
          actif=true;fini=false;score=0;startedAt=performance.now();cfg.play(ctx);lancerMinuteur();
        }catch(error){
          if(error.status===409){lock({score:error.data?.score||0});}
          else{note.textContent=error.message||'Impossible de démarrer. Vérifie la connexion à la base.';go.disabled=false;go.textContent='Réessayer';}
        }finally{starting=false;}
      }
      go.addEventListener('click',demarrer);
      window.addEventListener('pagehide',()=>terminer(true));
      document.addEventListener('visibilitychange',()=>{if(document.hidden)terminer(true);});
      (async()=>{
        try{
          const status=await request(`../api/enregistrer_score.php?jeu=${encodeURIComponent(jeu)}`);
          backendReady=true;
          if(status.deja_joue){lock({score:status.score});return;}
          go.disabled=false;go.textContent='▶ Lancer le jeu';note.textContent='Ton essai sera enregistré dès le lancement.';
        }catch(error){
          if(error.status===401){location.replace(`../connexion.php?suite=${encodeURIComponent(location.pathname)}`);return;}
          go.disabled=true;go.textContent='Base de données indisponible';note.textContent=error.message||'Impossible de vérifier ton essai. Démarre le site avec PHP et MySQL.';
        }
      })();
    }
  };
})();
