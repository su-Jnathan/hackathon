/* Jeu « Quiz Géologie » : réglages et déroulé, lancés par le moteur commun mine.js. */
Mine.init({jeu:'quiz',niveau:'Galerie n°1 · Géologie',titre:'Quiz <em>Géologie</em>',
lead:'10 questions sur les roches, les minéraux et la mine. Tu as 7 secondes par question. +1 point par bonne réponse.',regleTemps:'7 secondes par question',dureeMs:7000,libelleTemps:'Question',
play(ctx){
const Q=[
["Quelle roche est une roche magmatique volcanique ?",["Basalte","Granite","Calcaire","Marbre"],"Roches"],
["Quel minéral est le plus dur de l'échelle de Mohs ?",["Diamant","Quartz","Corindon","Topaze"],"Minéraux"],
["Le marbre provient de la transformation de quelle roche ?",["Calcaire","Granite","Grès","Basalte"],"Roches"],
["Quel métal est extrait principalement de la bauxite ?",["Aluminium","Cuivre","Fer","Étain"],"Mine"],
["Quelle science étudie les fossiles ?",["Paléontologie","Minéralogie","Volcanologie","Sismologie"],"Terre"],
["Quelle couche se situe entre la croûte et le noyau ?",["Le manteau","L'atmosphère","La lithosphère externe","La mésosphère"],"Terre"],
["Quel gaz inflammable s'accumule dans les mines de charbon ?",["Le grisou (méthane)","L'hélium","L'azote","L'argon"],"Mine"],
["Quel minerai est la principale source de fer ?",["Hématite","Galène","Cinabre","Malachite"],"Mine"],
["Quel instrument mesure les séismes ?",["Le sismographe","Le baromètre","Le spectromètre","Le pluviomètre"],"Terre"],
["Quelle roche sédimentaire est formée de restes de végétaux ?",["Charbon","Granite","Obsidienne","Gneiss"],"Roches"]];
const qs=Mine.shuffle(Q);let i=0,done=false;
function show(){done=false;const [q,a,c]=qs[i];const o=Mine.shuffle(a.map((t,k)=>({t,ok:k==0})));
ctx.arena.innerHTML='<div class="q-cat"></div><h2 style="font-size:1.15rem;line-height:1.45"></h2><div id="o"></div><p class="msg"></p>';
ctx.arena.querySelector('.q-cat').textContent='Q'+(i+1)+'/10 · '+c;ctx.arena.querySelector('h2').textContent=q;
o.forEach(x=>{const b=document.createElement('button');b.className='opt';b.textContent=x.t;b.onclick=()=>pick(b,x,o);ctx.arena.querySelector('#o').append(b)});
ctx.timer(7000,()=>pick(null,null,o))}
function pick(b,x,o){if(done)return;done=true;ctx.stopTimer();
[...ctx.arena.querySelectorAll('.opt')].forEach((e,k)=>{e.disabled=true;if(o[k].ok)e.classList.add('ok')});
const m=ctx.arena.querySelector('.msg');
if(x&&x.ok){ctx.setScore(ctx.score+1);m.textContent='Filon trouvé !'}else{if(b)b.classList.add('ko');m.textContent=x?'Éboulement.':'Temps écoulé.'}
setTimeout(()=>{i++;i<qs.length?show():ctx.finish()},800)}
show()}});
