/* Consultas y desistimiento */
{const f=document.getElementById('k'),m=document.getElementById('km'),b=document.getElementById('kb'),t0=Date.now();let conf=false;
if(f){f.oninput=()=>{if(conf){conf=false;b.textContent=T.b1}m.textContent=''};
f.onsubmit=async e=>{e.preventDefault();let ok=true;f.querySelectorAll('[data-r]').forEach(i=>{const v=i.value.trim(),x=!v?T.falta:i.type==='email'&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)?T.mail:'';i.setAttribute('aria-invalid',!!x);i.parentNode.querySelector('.er').textContent=x;if(x&&ok){ok=false;i.focus()}});if(!ok)return;
 if(f.dataset.a==='desistir'&&!conf){conf=true;b.textContent=T.b2;return}
 const q=new FormData(f);q.append('lang',document.documentElement.lang);q.append('pagina',location.pathname);q.append('t',Math.round((Date.now()-t0)/1000));b.disabled=true;
 try{const r=await Api(f.dataset.a,q);if(!r.ok)throw 0;f.innerHTML='<p class="av" role="status"></p>';f.firstChild.textContent=T.ok}catch{m.textContent=T.mal;b.disabled=false}}}}
