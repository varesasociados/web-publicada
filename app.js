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
f.onsubmit=async e=>{e.preventDefault();if(bt.disabled)return;bt.disabled=true;ms.className='';ms.textContent=X[0];const v=i=>D.getElementById(i).value,q=new URLSearchParams({nombre:v('name'),email:v('email'),mensaje:'[Zakup nieruchomości] '+(v('f-reg')?'Region: '+v('f-reg')+'. ':'')+'Etap: '+v('f-et')+'. '+(v('f-tel')?'Prosi o telefon: '+v('f-tel')+'.':'')+'\n\n'+v('message'),web:v('web'),acepta:D.getElementById('c').checked?'1':'',idioma:L,t:Math.round((Date.now()-t0)/1000)});let ok=false;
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
/* calculadora y lista de comprobación */
{const D=document,eur=n=>new Intl.NumberFormat('pl-PL',{maximumFractionDigits:0}).format(n)+'\u00a0€',pc=p=>String(p).replace('.',',')+'%';
const k=D.getElementById('kal');if(k){const R=JSON.parse(D.getElementById('dane').textContent),g=i=>D.getElementById(i);
const num=s=>+String(s).trim().replace(/[.,]\d{1,2}(?=\D*$)/,'').replace(/[^\d]/g,'')||0,H=R.honorario;
const itp=(r,v)=>{if(r.tramos){let a=0,s=0;for(const [h,p] of r.tramos){const t=h??Infinity;if(v>a)s+=(Math.min(v,t)-a)*p/100;a=t}return s}return v*(r.umbral&&v>r.umbral?r.sobre:r.p)/100};
const ar=(v,t,b)=>{let a=0,s=b;for(const [h,p] of t){const x=h??Infinity;if(p&&v>a)s+=(Math.min(v,x)-a)*p/1000;a=x}return s},ofi=v=>Math.round((ar(v,R.notario,R.base.notario)+ar(v,R.registro,R.base.registro))*1.21/10)*10;
const pinta=()=>{const r=R.regiones.find(x=>x.id===g('k-reg').value),nueva=g('k-n').checked,c=num(g('k-cena').value),ref=num(g('k-ref').value),f=[];let s=0,av='';
g('k-refw').hidden=nueva;g('k-nrw').hidden=nueva;
g('k-b').hidden=!c;if(!c){g('k-su').textContent='–';g('k-dl').replaceChildren();g('k-av').textContent='Proszę wpisać cenę.';return}
if(nueva){if(r.ajd==null||r.ajdMax&&c>r.ajdMax){s=null;av=r.id==='kanary'?'Na Wyspach Kanaryjskich zamiast podatku IVA płaci się lokalny podatek IGIC, a stawka zależy od przypadku. Obliczymy to dla Państwa indywidualnie.':'W tym przypadku stawka zależy od szczegółów transakcji. Obliczymy to dla Państwa indywidualnie.'}
else{const a=c*R.iva/100,b=c*r.ajd/100;s=a+b;f.push(['IVA ('+pc(R.iva)+')',a],['AJD, podatek od aktu ('+pc(r.ajd)+')',b])}}
else{const b=Math.max(c,ref),x=itp(r.itp,b);s=x;f.push(['ITP, podatek od zakupu ('+(r.itp.tramos?'średnio '+pc((x/b*100).toFixed(2).replace(/\.?0+$/,'')):pc(r.itp.umbral&&b>r.itp.umbral?r.itp.sobre:r.itp.p))+')',x]);
av=ref>c?'Podatek liczymy od wartości referencyjnej, bo jest wyższa od ceny.':ref?'':'Podatek policzyliśmy od ceny. Jeżeli wartość referencyjna jest wyższa, podatek wzrośnie.';
if(g('k-nr').checked)av+=(av?' ':'')+'Z ceny zatrzymują Państwo 3%, czyli '+eur(c*.03)+', i w ciągu miesiąca wpłacają tę kwotę do hiszpańskiego urzędu skarbowego na formularzu 211. Sprzedający dostaje resztę. To część ceny, a nie dodatkowy koszt, ale odpowiada za to kupujący.'}
const o=ofi(c),bajo=c<H.desde,h=bajo?0:c*H.p/100,v=h*H.vat/100,ex=(s??0)+o+h+v,fi=[['Cena',c],...f,['Notariusz i rejestr, około',o],...(bajo?[['Honorarium adwokata','indywidualnie']]:[['Honorarium adwokata ('+pc(H.p)+')',h],['VAT od honorarium ('+pc(H.vat)+')',v]])];if(s!=null)fi.push([bajo?'Razem bez honorarium':'Razem z ceną',c+ex]);
g('k-su').textContent=s==null?'Indywidualnie':eur(ex);
g('k-dl').replaceChildren(...fi.map(([a,b])=>{const d=D.createElement('div'),t=D.createElement('dt'),e=D.createElement('dd');t.textContent=a;e.textContent=typeof b==='string'?b:eur(b);d.append(t,e);return d}));
if(bajo)av+=(av?' ':'')+'Suma nie obejmuje naszego honorarium: przy tej cenie ustalamy je indywidualnie.';
const B=g('k-b');B.dataset.u??=B.getAttribute('href');B.href=B.dataset.u+'#o='+encodeURIComponent('Region: '+r.n+'. '+(nueva?'Nowa, od dewelopera':'Używana')+'. Cena: '+eur(c)+(s==null?'.':'. Koszty ponad cenę'+(bajo?' (bez honorarium)':'')+': '+eur(ex)+'.')+(!nueva&&ref>c?' Wartość referencyjna: '+eur(ref)+'.':'')+(!nueva&&g('k-nr').checked?' Sprzedający nie jest rezydentem podatkowym Hiszpanii.':''));
g('k-av').textContent=av};
const fmt=e=>{const n=num(e.value);e.value=n?new Intl.NumberFormat('pl-PL',{useGrouping:'always'}).format(n):''};
['k-cena','k-ref'].forEach(i=>g(i).addEventListener('blur',e=>fmt(e.target)));k.addEventListener('input',pinta);k.addEventListener('submit',e=>e.preventDefault());pinta()}
const l=D.getElementById('lista');if(l){const q=[...l.querySelectorAll('.q')],t=D.getElementById('l-t'),u=D.getElementById('l-u'),b=D.getElementById('l-b');
const ver=()=>{const v=q.map(x=>x.querySelector(':checked')?.value),n=v.filter(Boolean).length,no=v.filter(x=>x==='nie').length;
if(n<q.length&&!no){t.textContent=`Odpowiedzi: ${n} z ${q.length}.`;u.textContent='Pytania zajmują minutę. Odpowiedzi nie są nigdzie wysyłane.';b.hidden=true}
else if(no){t.textContent=no===1?'Jednej rzeczy jeszcze nie sprawdzono. Proszę na razie nie wpłacać zadatku.':`Niesprawdzone kwestie: ${no}. Proszę na razie nie wpłacać zadatku.`;u.textContent='To właśnie te punkty wyjaśniamy przed podpisaniem umowy.';b.hidden=false}
else{t.textContent='Wygląda to dobrze.';u.textContent='Przed podpisem warto jeszcze, by adwokat przeczytał samą umowę: tam rozstrzyga się los zadatku.';b.hidden=false}};
l.addEventListener('change',ver);l.addEventListener('submit',e=>e.preventDefault());ver()}
const w=/^#o=(.+)/.exec(location.hash),M=D.getElementById('message');if(w&&M&&!k){try{M.value=decodeURIComponent(w[1])+'\n\n';D.getElementById('formularz').scrollIntoView()}catch(_){}}
}
/* pedido de documentos y desistimiento */
if(/adwokaciwhiszpanii\.pl$/.test(location.hostname))setTimeout(()=>fetch('/zamowienie.php',{method:'POST',body:new URLSearchParams({a:'tic'}),keepalive:true}).catch(()=>{}),4000);
{const D=document,g=i=>D.getElementById(i),z=g('zam'),o=g('ods'),t0=Date.now(),ok=e=>{const v=e.type==='checkbox'?e.checked:e.value.trim(),b=!!v&&(e.type!=='email'||/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v));e.setAttribute('aria-invalid',!b);return b};
const manda=async(f,m,q,fin)=>{const b=f.querySelector('button');m.className='';if(f.dataset.demo){m.textContent='To projekt strony: zamówienie nie zostało wysłane.';return}
b.disabled=true;m.textContent='Wysyłanie…';q.t=Math.round((Date.now()-t0)/1000);try{const r=await fetch('/zamowienie.php',{method:'POST',body:Object.entries(q).reduce((x,[k,v])=>(v!=null&&x.append(k,v),x),new FormData)}),j=await r.json();if(!j.ok)throw 0;const p=D.createElement('p');p.className='lead';p.tabIndex=-1;p.textContent=fin(j);f.replaceChildren(p);p.focus()}catch(_){b.disabled=false;m.className='mal';m.textContent='Nie udało się wysłać. Prosimy spróbować ponownie lub napisać na info@abogadosenpolonia.com.'}};
const falta=(f,m,c)=>{const l=[...f.querySelectorAll('[data-r]'),...c].filter(e=>!e.closest('[hidden]')).filter(e=>!ok(e));if(l[0]){m.className='mal';m.textContent='Prosimy uzupełnić zaznaczone pola.';l[0].focus()}return!!l.length};
if(z){const dok=()=>z.querySelector('[name=dok]:checked').value,C=JSON.parse(z.dataset.ceny),pinta=()=>{const d=dok(),pap=d==='zn'||d==='zs';z.querySelectorAll('[data-d]').forEach(e=>e.hidden=!e.dataset.d.split(' ').includes(d));if(!pap)g('z-ap').checked=false;
g('z-su').textContent=C[d]+(g('z-ap').checked?C.ap:0)+'\u00a0€';g('z-uw').textContent=d==='wy'?'Najpierw oceniamy zlecenie. Płatność dopiero po jego przyjęciu.':'Cena zawiera opłaty urzędowe'+(pap?', wysyłkę w Europie':'')+' i VAT.'+(d==='np'||d==='ra'||d==='sp'?' Tłumaczenie jest informacyjne, nie przysięgłe.':'');g('z-b').textContent=d==='wy'?'Wysyłam zlecenie do oceny':'Zamawiam z obowiązkiem zapłaty'};
z.addEventListener('change',pinta);z.addEventListener('input',e=>{if(e.target.getAttribute('aria-invalid')==='true')ok(e.target)});pinta();
z.onsubmit=e=>{e.preventDefault();const m=g('z-msg');const st=z.querySelector('[name=start]:checked');if(falta(z,m,[g('z-c3'),g('z-c1')]))return;if(!st){m.className='mal';m.textContent='Prosimy wybrać, kiedy mamy zacząć.';z.querySelector('[name=start]').focus();return}const q={a:'zamowienie',dok:dok(),plat:z.querySelector('[name=plat]:checked').value,ap:g('z-ap').checked?1:0,c1:1,c3:g('z-c3').checked?1:0,start:st.value};
for(const k of['adr','mia','pro','num','wlas','kto','nie','spol','nif','rok','cel','im','idn','em','tel','ul','kod','mie','kraj','web'])q[k]=g('z-'+k).closest('[hidden]')?'':g('z-'+k).value;const pl=g('z-plik').files[0];if(pl){if(pl.size>5.2e6||!/pdf|jpeg|png/.test(pl.type)){m.className='mal';m.textContent='Plik jest za duży albo ma inny format niż PDF, JPG lub PNG.';return}q.plik=pl}manda(z,m,q,j=>'Dziękujemy. Numer zamówienia: '+j.nr+'. '+(j.ocena?'Ocenimy zlecenie i odpowiemy e-mailem. Na razie prosimy nic nie płacić.':'Dane do płatności wysłaliśmy e-mailem. Jeżeli wiadomości nie widać, prosimy sprawdzić folder ze spamem.'))}}
if(o)o.onsubmit=e=>{e.preventDefault();const m=g('o-msg');if(falta(o,m,[]))return;manda(o,m,{a:'odstapienie',nr:g('o-nr').value,im:g('o-im').value,em:g('o-em').value,web:g('o-web').value},()=>'Otrzymaliśmy oświadczenie o odstąpieniu. Potwierdzenie wysłaliśmy e-mailem.')}
}
