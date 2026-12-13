/* Jeu « Galerie Grisou » : réglages et déroulé, lancés par le moteur commun mine.js. */
Mine.init({jeu:'grisou',niveau:'Galerie n°4 · Sécurité',titre:'Galerie <em>Grisou</em>',
lead:'Un démineur dans la mine : dégage un maximum de cases sans toucher une des 6 poches de grisou. Les chiffres indiquent les poches voisines. Ton score dépend des cases dégagées. 90 secondes en tout.',regleTemps:'90 secondes en tout',dureeMs:90000,
play(ctx){
const N=7,B=6,SAFE=N*N-B;let cells=[],first=true,rev=0,over=false;
ctx.arena.innerHTML='<div class="grid" id="g" style="grid-template-columns:repeat(7,1fr);max-width:460px;margin:auto"></div><p class="msg"></p>';
const g=ctx.arena.querySelector('#g'),msg=ctx.arena.querySelector('.msg');
for(let i=0;i<N*N;i++){const b=document.createElement('button');b.className='tile';b.style.padding='0';b.style.fontSize='1.05rem';const c={i,b,bomb:false,open:false,n:0};b.onclick=()=>open(c);g.append(b);cells.push(c)}
const nb=c=>{const x=c.i%N,y=Math.floor(c.i/N),r=[];for(let dy=-1;dy<=1;dy++)for(let dx=-1;dx<=1;dx++){if(!dx&&!dy)continue;const X=x+dx,Y=y+dy;if(X>=0&&X<N&&Y>=0&&Y<N)r.push(cells[Y*N+X])}return r};
function place(s){const bad=new Set([s,...nb(cells[s]).map(c=>c.i)]);let k=0;while(k<B){const j=Math.floor(Math.random()*N*N);if(!bad.has(j)&&!cells[j].bomb){cells[j].bomb=true;k++}}cells.forEach(c=>c.n=nb(c).filter(x=>x.bomb).length)}
const COL=['','#60a5fa','#6ee7a0','#f87171','#c084fc','#fbbf24','#22d3ee','#fff','#999'];
function open(c){if(over||c.open)return;if(first){first=false;place(c.i)}
c.open=true;rev++;c.b.classList.add('dug');c.b.disabled=true;
if(c.bomb){c.b.textContent='💥';over=true;cells.forEach(x=>{if(x.bomb)x.b.textContent='💣'});msg.textContent='Explosion de grisou !';ctx.stopTimer();setTimeout(()=>ctx.finish(),1200);return}
c.b.textContent=c.n||'';if(c.n)c.b.style.color=COL[c.n];else nb(c).forEach(open);
ctx.setScore(rev>=SAFE?10:Math.min(9,Math.floor(10*rev/SAFE)));
if(rev>=SAFE&&!over){over=true;ctx.stopTimer();msg.textContent='Galerie sécurisée !';setTimeout(()=>ctx.finish(),600)}}
ctx.timer(90000,()=>{over=true;ctx.finish()})}});
