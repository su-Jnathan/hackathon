(() => {
  'use strict';
  const login=document.getElementById('site-login');
  const register=document.getElementById('site-register');
  const dashboard=document.getElementById('site-dashboard');
  const logout=document.getElementById('site-logout');
  if(!login||!register||!dashboard||!logout)return;
  let csrf='';
  fetch('api/auth.php?action=bootstrap',{credentials:'same-origin',headers:{Accept:'application/json'},cache:'no-store'})
    .then(response=>response.json())
    .then(data=>{
      if(!data.ok||!data.authenticated)return;
      csrf=data.csrf||''; login.hidden=true;register.hidden=true;dashboard.hidden=false;logout.hidden=false;
    })
    .catch(()=>{});
  logout.addEventListener('click',async()=>{
    logout.disabled=true;
    try {
      await fetch('api/auth.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({action:'logout'})});
    } finally { location.reload(); }
  });
})();
