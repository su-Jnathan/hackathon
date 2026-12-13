/* Jeu « Memory Minéraux » : réglages et déroulé, lancés par le moteur commun mine.js. */
Mine.init({jeu:'memory',niveau:'Galerie n°2 · Minéralogie',titre:'Memory <em>Minéraux</em>',
lead:'Associe chaque minerai à son métal ou à sa formule. 5 paires cachées dans la roche : 2 points par paire. Tout doit se faire en 7 secondes !',regleTemps:'7 secondes en tout',dureeMs:7000,
play(ctx){
const P=Mine.shuffle([["Hématite","Fer"],["Galène","Plomb"],["Cinabre","Mercure"],["Malachite","Cuivre"],["Bauxite","Aluminium"],["Halite","NaCl"],["Pyrite","FeS₂"],["Cassitérite","Étain"]]).slice(0,5);
const cards=Mine.shuffle(P.flatMap((x,k)=>[{k,t:x[0]},{k,t:x[1]}]));
ctx.arena.innerHTML='<div class="grid" id="g" style="grid-template-columns:repeat(5,1fr)"></div>';
const g=ctx.arena.querySelector('#g');let open=[],found=0,lock=false;
cards.forEach(c=>{const b=document.createElement('button');b.className='tile';b.style.fontSize='.8rem';b.textContent='?';b.onclick=()=>flip(b,c);g.append(b)});
function flip(b,c){if(lock||b.dataset.f||open.some(o=>o[0]===b))return;b.textContent=c.t;b.style.borderColor='var(--amber)';open.push([b,c]);
if(open.length==2){const [[b1,c1],[b2,c2]]=open;
if(c1.k==c2.k){[b1,b2].forEach(x=>{x.dataset.f=1;x.classList.add('good');x.style.borderColor=''});found++;ctx.setScore(found*2);open=[];if(found==5){ctx.stopTimer();setTimeout(()=>ctx.finish(),500)}}
else{lock=true;setTimeout(()=>{[b1,b2].forEach(x=>{x.textContent='?';x.style.borderColor=''});open=[];lock=false},450)}}}
ctx.timer(7000,()=>ctx.finish())}});
