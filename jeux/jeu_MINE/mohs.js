/* Jeu « Échelle de Mohs » : réglages et déroulé, lancés par le moteur commun mine.js. */
Mine.init({jeu:'mohs',niveau:'Galerie n°3 · Dureté',titre:'Échelle de <em>Mohs</em>',
lead:'5 manches. Dans chacune, clique 3 minéraux du plus tendre au plus dur. Une manche réussie = 2 points. 7 secondes par manche.',regleTemps:'7 secondes par manche',dureeMs:7000,libelleTemps:'Manche',
play(ctx){
const M=[["Talc",1],["Gypse",2],["Calcite",3],["Fluorite",4],["Apatite",5],["Orthose",6],["Quartz",7],["Topaze",8],["Corindon",9],["Diamant",10]];
let r=0,exp=[],st=0,over=false;
function manche(){over=false;st=0;const p=Mine.shuffle(M).slice(0,3);exp=[...p].sort((a,b)=>a[1]-b[1]);
ctx.arena.innerHTML='<div class="q-cat">Manche '+(r+1)+'/5 · du plus tendre au plus dur</div><div class="grid" id="g" style="grid-template-columns:repeat(3,1fr)"></div><p class="msg"></p>';
const g=ctx.arena.querySelector('#g');
p.forEach(x=>{const b=document.createElement('button');b.className='tile';b.style.aspectRatio='auto';b.style.padding='28px 6px';b.style.fontSize='1.05rem';b.textContent=x[0];b.onclick=()=>click(b,x);g.append(b)});
ctx.timer(7000,()=>fin(false,'Temps écoulé.'))}
function click(b,x){if(over)return;if(x===exp[st]){b.disabled=true;b.classList.add('good');b.textContent=x[0]+' ('+x[1]+')';st++;if(st==3)fin(true,'Manche réussie !')}
else{b.style.borderColor='var(--ko)';fin(false,'Ordre : '+exp.map(e=>e[0]).join(' < '))}}
function fin(ok,t){if(over)return;over=true;ctx.stopTimer();if(ok)ctx.setScore(ctx.score+2);ctx.arena.querySelector('.msg').textContent=t;
[...ctx.arena.querySelectorAll('.tile')].forEach(e=>e.disabled=true);
setTimeout(()=>{r++;r<5?manche():ctx.finish()},1000)}
manche()}});
