'use strict';
{const $=i=>document.getElementById(i),X=JSON.parse($('tx')?.textContent||'null'),L=document.documentElement.lang,esc=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';'),rell=(s,o)=>s.replace(/\{(\w)\}/g,(m,k)=>o[k]);
/* menú, carrusel e impresión */
document.addEventListener('click',e=>document.querySelectorAll('header details[open]').forEach(d=>{if(!d.contains(e.target))d.open=false}));
document.querySelectorAll('.pan a').forEach(a=>a.addEventListener('click',()=>a.closest('details').open=false));
const car=$('car');if(car)for(const[b,d]of[['ca',-1],['cp',1]])$(b).addEventListener('click',()=>car.scrollBy({left:d*(car.firstElementChild.offsetWidth+16),behavior:'smooth'}));
$('imp')?.addEventListener('click',()=>{document.body.classList.add('lista');print();document.body.classList.remove('lista')});
if(X){
/* comprobador: las respuestas solo se guardan en esta pestaña */
const UE='AT BE BG HR CY CZ EE FI FR DE GR HU IE IT LV LT LU MT NL PL PT RO SK SI ES SE'.split(' '),
PL='AR AU BR CA CL CO DK IS IL JP MX MA NZ NO ZA CH TR UA GB US VE BY RU RS MD GE'.split(' '), /* en vigor con Polonia: HCCH, 17.12.2026 */
SP='AR AU CA DK IL JP NO CH TR GB US VE'.split(' '), /* con España: Estados que la ratificaron, como ella */
nom=new Intl.DisplayNames([L],{type:'region'}),nes=new Intl.DisplayNames(['es'],{type:'region'}),pais=c=>c==='XX'?X.oth:nom.of(c),K=['de','a','ed','fe','ac','de2'],N=K.length;
let r={},n=0;try{const g=JSON.parse(sessionStorage.getItem('caso'));if(g){r=g.r||{};n=g.n||0}}catch{}
const LD=L==='en'?'en-GB':L,hoy=()=>{const d=new Date();return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')},fecha=s=>new Date(s+'T12:00:00'),
plazo=()=>{const f=fecha(r.fe),l=new Date(f);l.setFullYear(l.getFullYear()+1);return{l,q:Math.ceil((l-fecha(hoy()))/864e5)}},
via=()=>r.de===(['PL','ES'][r.a])?'s':r.a===2?'o':r.de==='XX'?'x':UE.includes(r.de)?'eu':(r.a===0?PL:SP).includes(r.de)?'h':'x',
txt=k=>({de:()=>pais(r.de),a:()=>X.to[r.a],ed:()=>X.age[r.ed],fe:()=>new Intl.DateTimeFormat(LD,{dateStyle:'long'}).format(fecha(r.fe)),ac:()=>X.con[r.ac],de2:()=>X.rig[r.de2]})[k](),
guarda=()=>{try{sessionStorage.setItem('caso',JSON.stringify({r,n}))}catch{}},B=$('box');
const pinta=foco=>{guarda();const h=[];
if(n<N){const k=K[n];h.push(`<div class="pg" aria-hidden="true">${K.map((_,i)=>`<i class="${i<=n?'on':''}"></i>`).join('')}</div><p class="pn">${rell(X.step,{a:n+1,b:N})}</p><h3 id="qt" tabindex="-1">${X.q[n]}</h3>${X.h[n]?`<p class="hh">${X.h[n]}</p>`:''}`);
if(k==='de'){const o=[...new Set([...UE,...PL])].map(c=>[c,pais(c)]).sort((a,b)=>a[1].localeCompare(b[1],L));h.push(`<select id="sel" aria-labelledby="qt"><option value="">${X.sel}</option>${o.map(([c,t])=>`<option value="${c}"${r.de===c?' selected':''}>${t}</option>`).join('')}<option value="XX"${r.de==='XX'?' selected':''}>${X.oth}</option></select>`)}
else if(k==='fe')h.push(`<input type="date" id="dat" max="${hoy()}" min="2005-01-01" value="${r.fe||''}" aria-labelledby="qt"><p class="err" id="de" hidden>${X.bad}</p><button type="button" class="btn g" id="sig" style="margin-top:14px;align-self:flex-start">${X.nx}</button>`);
else h.push(`<div class="op">${{a:X.to,ed:X.age,ac:X.con,de2:X.rig}[k].map((t,i)=>`<button type="button" data-v="${i}" aria-pressed="${r[k]===i}">${t}</button>`).join('')}</div>`);
if(n)h.push(`<button type="button" class="at" id="atr">${X.back}</button>`)}
else{const v=via(),{l,q}=plazo(),fin=v==='s',p=[X['p_'+['n','v','c','c'][r.ac]]];if(r.de2>1)p.push(X.p_r);p.push(X.p_w);
h.push(`<div class="res"><h3 id="qt" tabindex="-1" style="margin-top:0">${X.r_h}</h3><p>${r.ed===1&&!fin?X.old:X['law_'+v]}</p>`);
if(!fin&&r.ed===0){h.push(q>0?`<div class="clk"><b>${q===1?X.clk1:rell(X.clk,{n:q})}</b><div class="ba"><i style="width:${Math.min(100,Math.round(q/3.66))}%"></i></div><p>${rell(X.clkp,{d:new Intl.DateTimeFormat(LD,{dateStyle:'long'}).format(l)})}</p></div>`:`<div class="clk"><b>${X.late}</b><p style="margin-top:8px">${X.latep}</p></div>`);
h.push(`<h4>${X.pts}</h4><ul>${p.map(x=>`<li>${x}</li>`).join('')}</ul><h4>${X.now}</h4><ul>${X.todo.map(x=>`<li>${x}</li>`).join('')}</ul><p style="margin:12px 0 0"><a href="${X.ps}">${X.more}</a></p>`)}
h.push(`<a class="btn g" href="#contact">${X.go}</a><p class="dis">${X.dis}</p></div><button type="button" class="at" id="otr">${X.re}</button>`)}
B.innerHTML=h.join('');resp();if(foco)$('qt')?.focus({preventScroll:true});const y=B.getBoundingClientRect().top;if(foco&&(y<70||y>innerHeight*.6))B.scrollIntoView({block:'start'})};
B.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;if(b.dataset.v){r[K[n]]=+b.dataset.v;n++;pinta(1)}else if(b.id==='atr'){n--;pinta(1)}else if(b.id==='otr'){r={};n=0;pinta(1)}else if(b.id==='sig'){const v=$('dat').value;if(!v||v>hoy()||v<'2005-01-01'){$('de').hidden=false;$('dat').focus();return}r.fe=v;n++;pinta(1)}});
B.addEventListener('change',e=>{if(e.target.id==='sel'&&e.target.value){r.de=e.target.value;n++;pinta(1)}});
/* formulario */
const F=$('fo'),t0=Date.now();
function resp(){const A=$('ans'),ok=n>=N;$('ansh').textContent=ok?X.w:'';$('ansl').innerHTML=ok?K.map((k,i)=>`<li>${X.q[i]} <b>${esc(txt(k))}</b></li>`).join(''):'';$('ansx').hidden=!ok;A.hidden=!ok}
$('ansx').addEventListener('click',()=>{r={};n=0;pinta()});
const dice=(m,mal)=>{const e=$('er');e.hidden=!m;e.textContent=m;e.style.color=mal?'':'inherit'},v=i=>$(i).value.trim();
F.addEventListener('submit',async e=>{e.preventDefault();const b=$('env');if(b.disabled)return;const m=!v('nom')?['nom',X.f.en]:!/^\S+@\S+\.\S+$/.test(v('cor'))?['cor',X.f.ee]:!$('ac').checked?['ac',X.f.ea]:0;if(m){dice(m[1],1);$(m[0]).focus();return}
b.disabled=true;dice(X.f.se);let ok=false;const d={nombre:v('nom'),email:v('cor'),telefono:v('tel'),otro:v('otr'),mensaje:v('msg'),web:v('web'),acepta:'1',idioma:L,t:Math.round((Date.now()-t0)/1000)};
if(n>=N)Object.assign(d,{c_de:r.de==='XX'?'Otro país':nes.of(r.de),c_a:r.a,c_ed:r.ed,c_fe:r.fe,c_ac:r.ac,c_dr:r.de2,c_via:via()});
try{if(window.PREVIA){await new Promise(s=>setTimeout(s,600));ok=true}else{const q=await fetch('/enviar.php',{method:'POST',body:new URLSearchParams(d)});ok=q.ok&&(await q.json()).ok===true}}catch{}
b.disabled=false;if(ok){try{sessionStorage.removeItem('caso')}catch{}F.hidden=true;const g=$('gr');g.hidden=false;g.focus();g.scrollIntoView({block:'center'})}else dice(X.f.er,1)});
pinta()}
/* la web recoge sola la última versión publicada */
if(!window.PREVIA)setTimeout(()=>{fetch('/actualizar.php',{method:'POST',keepalive:true}).catch(()=>{})},4000)}
