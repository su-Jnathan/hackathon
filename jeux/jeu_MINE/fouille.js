/* Jeu « Fouille au filon » : réglages et déroulé, lancés par le moteur commun mine.js. */
Mine.init({jeu:'fouille',niveau:'Galerie n°5 · Prospection',titre:'Fouille au <em>filon</em>',
lead:'Donne un maximum de coups de pioche en 45 secondes. Diamants 💎 = 3 points, pépites 🥇 = 1 point. Sur une case vide, le chiffre indique la distance au trésor le plus proche.',regleTemps:'45 secondes en tout',dureeMs:45000,
play(ctx){
const N=8;ctx.arena.innerHTML='<div class="grid" id="g" style="grid-template-columns:repeat(8,1fr);max-width:520px;margin:auto"></div><p class="msg"></p>';
const g=ctx.arena.querySelector('#g');const cells=[];let total=0,over=false;
for(let i=0;i<N*N;i++){const b=document.createElement('button');b.className='tile';b.style.fontSize='1.35rem';b.style.padding='0';const c={i,b,loot:null,open:false};b.onclick=()=>dig(c);g.append(b);cells.push(c)}
const free=Mine.shuffle([...cells.keys()]);[['💎',3],['💎',3],['🥇',1],['🥇',1],['🥇',1],['🥇',1]].forEach((l,j)=>cells[free[j]].loot=l);
const left=()=>cells.filter(o=>o.loot&&!o.open);
function dig(c){if(over||c.open)return;c.open=true;c.b.disabled=true;c.b.classList.add('dug');
if(c.loot){c.b.textContent=c.loot[0];c.b.classList.remove('dug');c.b.classList.add('good');total+=c.loot[1];ctx.setScore(total)}
else{let d=99;left().forEach(o=>{const x=Math.abs(o.i%N-c.i%N)+Math.abs(Math.floor(o.i/N)-Math.floor(c.i/N));if(x<d)d=x});c.b.textContent=d==99?'':d;c.b.style.color=d<=1?'#f87171':d<=3?'#fbbf24':'#60a5fa'}
if(!left().length){over=true;ctx.stopTimer();setTimeout(()=>ctx.finish(),500)}}
ctx.timer(45000,()=>{over=true;ctx.finish()})}});
