{const D=document,$=s=>[...D.querySelectorAll(s)];D.documentElement.classList.add('js');
const b=D.querySelector('.burger'),m=D.getElementById('mm');b.onclick=()=>{m.hidden=!m.hidden;b.setAttribute('aria-expanded',!m.hidden);D.body.style.overflow=m.hidden?'':'hidden'};
const H=D.querySelector('header'),X=[...H.querySelectorAll('.dd')],hm=D.body.classList.contains('home');
const sol=()=>hm&&H.classList.toggle('solid',scrollY>40||!m.hidden||X.some(b=>b.getAttribute('aria-expanded')==='true'));
const set=(b,o)=>{X.forEach(k=>{const v=k===b&&o;k.setAttribute('aria-expanded',v);D.getElementById(k.getAttribute('aria-controls')).hidden=!v});sol()};
X.forEach(b=>{b.onclick=e=>{e.stopPropagation();set(b,b.getAttribute('aria-expanded')!=='true')}});
D.addEventListener('click',e=>{if(!e.target.closest('.mega')||e.target.closest('a'))set(null,false)});D.addEventListener('keydown',e=>{if(e.key==='Escape')set(null,false)});
addEventListener('scroll',sol,{passive:true});const bo=b.onclick;b.onclick=()=>{bo();sol()};$('#mm a').forEach(x=>x.addEventListener('click',()=>{if(!m.hidden)b.onclick()}));sol();
const T=$('[role=tab]'),show=(i,go)=>{T.forEach((t,k)=>{t.setAttribute('aria-selected',k===i);D.getElementById('p'+k).classList.toggle('off-tab',k!==i)});$('.idx').forEach(x=>x.classList.toggle('on',+x.dataset.i===i));if(go)D.querySelector('.tabs').scrollIntoView()};
T.forEach((t,i)=>{t.onclick=()=>show(i,true)});
if(T.length){const h=location.hash,k=/^#t(\d+)$/.exec(h),s=/^#s(\d+)-/.exec(h);show(+(k||s||[0,0])[1],!!k);if(s)D.querySelector(h)?.scrollIntoView()}
const abre=()=>{const e=/^#s\d+-|^#t1$/.test(location.hash)&&D.querySelector(location.hash);if(e&&e.matches('details.ma')){e.open=true;requestAnimationFrame(()=>e.scrollIntoView())}};abre();addEventListener('hashchange',abre);$('a[href*="#s"],a[href*="#t1"]').forEach(x=>x.addEventListener('click',()=>{if(x.pathname===location.pathname&&x.hash===location.hash)setTimeout(abre)}));
const f=D.getElementById('form');if(f){const L=D.documentElement.lang,ms=D.getElementById('msg'),bt=f.querySelector('button'),t0=Date.now(),
X={es:['Enviando…','Mensaje enviado. Le hemos mandado un correo de confirmación.','No se ha podido enviar. Escríbanos a info@abogadosenpolonia.com o llámenos al +34 636 111 444.'],
pl:['Wysyłanie…','Wiadomość wysłana. Potwierdzenie przesłaliśmy na podany adres e-mail.','Nie udało się wysłać wiadomości. Prosimy napisać na info@abogadosenpolonia.com lub zadzwonić: +48 884 098 620.'],
en:['Sending…','Message sent. We have emailed you a confirmation.','Your message could not be sent. Please write to info@abogadosenpolonia.com or call +48 884 098 620.']}[L];
f.onsubmit=async e=>{e.preventDefault();if(bt.disabled)return;bt.disabled=true;ms.className='';ms.textContent=X[0];const v=i=>D.getElementById(i).value,q=new URLSearchParams({nombre:v('name'),email:v('email'),telefono:v('phone'),mensaje:v('message'),web:v('web'),acepta:D.getElementById('c').checked?'1':'',idioma:L,t:Math.round((Date.now()-t0)/1000)});let ok=false;
try{const r=await fetch('/enviar.php',{method:'POST',body:q});ok=r.ok&&(await r.json()).ok===true}catch(_){}
ms.className=ok?'bien':'mal';ms.textContent=X[ok?1:2];if(ok)f.reset();bt.disabled=false}}
/* pide al servidor que compruebe si hay una versión nueva (como mucho una vez por minuto) */
setTimeout(()=>{fetch('/actualizar.php',{method:'POST',keepalive:true}).catch(()=>{})},4000);

/* pases: avanzan solos, se paran al leer */
const Q=matchMedia('(prefers-reduced-motion:reduce)').matches;
$('.pase').forEach((p,n)=>{const u=p.querySelector('ul');let stop=0,vis=false,man=false;
const st=()=>u.children[1].offsetLeft-u.children[0].offsetLeft,go=d=>{const m=u.scrollWidth-u.clientWidth;let x=u.scrollLeft+d*st();if(d>0&&u.scrollLeft>=m-4)x=0;if(d<0&&u.scrollLeft<=4)x=m;u.scrollTo({left:x,behavior:Q?'auto':'smooth'})};
p.querySelectorAll('.fl button').forEach(b=>b.onclick=()=>{man=true;go(+b.dataset.d)});
['pointerenter','focusin'].forEach(e=>u.addEventListener(e,()=>stop=1));['pointerleave','focusout'].forEach(e=>u.addEventListener(e,()=>stop=0));
['touchstart','wheel'].forEach(e=>u.addEventListener(e,()=>{man=true},{passive:true}));
new IntersectionObserver(e=>{vis=e[0].isIntersecting},{threshold:.5}).observe(u);
if(!Q)setTimeout(()=>setInterval(()=>{if(vis&&!stop&&!man&&!D.hidden)go(1)},5000),n*2500)})}

/* despacho: las fotos del mosaico se relevan de una en una */
document.querySelectorAll('.mos').forEach(t=>{if(matchMedia('(prefers-reduced-motion:reduce)').matches)return;const c=[...t.querySelectorAll('.mt,.ml')].filter(x=>x.children.length>1),o=[0,2,1,3].filter(i=>c[i]);let n=0,T;
const pasa=()=>{const g=[...c[o[n++%o.length]].children],k=g.findIndex(x=>x.classList.contains('on')),s=g[(k+1)%g.length];s.loading='eager';(s.decode?s.decode().catch(()=>{}):Promise.resolve()).then(()=>{g[k].classList.remove('on');s.classList.add('on')})};
new IntersectionObserver(e=>{clearInterval(T);if(e[0].isIntersecting)T=setInterval(pasa,2800)},{threshold:.2}).observe(t)});
