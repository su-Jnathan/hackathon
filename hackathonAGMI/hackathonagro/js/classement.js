(() => {
  'use strict';
  const body=document.getElementById('ranking-rows');
  const status=document.getElementById('ranking-status');
  if(!body||!status)return;
  const row=(rank,name,played,points)=>{
    const tr=document.createElement('tr');
    const values=[String(rank).padStart(2,'0'),name,`${played}/5 jeux`,String(points)];
    values.forEach((value,index)=>{
      const td=document.createElement('td');
      td.textContent=value;
      if(index===0)td.className='board__rank';
      if(index===1)td.className='board__team';
      if(index===3)td.className='board__num';
      tr.append(td);
    });
    return tr;
  };
  fetch('api/classement.php',{headers:{Accept:'application/json'},cache:'no-store'})
    .then(response=>response.json().then(data=>({response,data})))
    .then(({response,data})=>{
      if(!response.ok||!data.ok)throw new Error(data.message||'Classement indisponible.');
      if(!data.classement.length){body.replaceChildren(row('—','Pas encore de joueurs',0,0));status.textContent='En attente des premières parties';return;}
      body.replaceChildren(...data.classement.map(item=>row(item.rang,item.candidat,item.jeux_joues,item.total_points)));
      status.textContent='Classement actualisé depuis la base UIYA';
    })
    .catch(()=>{body.replaceChildren(row('—','Classement indisponible',0,'—'));status.textContent='Vérifie le service MySQL de WAMP';});
})();
