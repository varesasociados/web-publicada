/* Llamadas al servidor. En la propuesta (CFG.demo) todo ocurre en el navegador y no se envía nada. */
const Api=async(a,q,d)=>{if(!CFG.demo){const r=await fetch('/solicitud.php?a='+a,{method:'POST',body:q instanceof FormData?q:new URLSearchParams(q)});if(a==='pdf')return r.ok?r.blob():null;return r.json()}
 const K='pd-demo',L=()=>{try{return JSON.parse(localStorage.getItem(K))}catch{}return window.__d},S=x=>{window.__d=x;try{localStorage.setItem(K,JSON.stringify(x))}catch{}};
 if(a==='consulta'||a==='desistir')return{ok:true};
 const v=k=>q instanceof FormData?q.get(k):q[k];let r=L()||{...CFG.ficha,creado:Date.now()/1e3,estados:{recibida:Date.now()/1e3}};
 if(a==='nueva'){r={...CFG.ficha,ref:d.servicio.toUpperCase()+'-DEMO',empresa:d.empresa,lang:d.lang,sexo:d.sexo,nombre:d.nombre,apellidos:d.apellidos,email:d.email,servicio:d.servicio,trad:!!d.trad,formato:d.formato,precio:d.formato==='tra'?CFG.precio.krs_tra:CFG.precio[d.servicio]+(d.apostilla?CFG.precio[d.servicio==='krs'?'ap_krs':'apostilla']:0)+(d.trad?CFG.precio.trad:0)+(d.mens?CFG.precio.mens:0),mensajeria:!!d.mens,pago:d.pago,d,estados:{recibida:Date.now()/1e3,...(d.servicio==='krs'?{poder:1}:{})},escaneo:0,creado:Date.now()/1e3};S(r);return{ok:true,clave:'demo'}}
 if(a==='firmado'){r.escaneo=Date.now()/1e3;S(r)}if(a==='paso'){r.estados[v('paso')]=Date.now()/1e3;S(r)}
 if(a==='lista'||a==='paso')return{ok:true,lista:[r]};
 if(a==='pdf'){await Docs.listo;const n=new Date,h=`${n.getFullYear()}-${String(n.getMonth()+1).padStart(2,0)}-${String(n.getDate()).padStart(2,0)}`;return new Blob([await Docs.pdf(Docs.poder(r.d||CFG.muestra,h,r.lang),'Pełnomocnictwo')],{type:'application/pdf'})}
 return{ok:true,...r,...CFG.cobro}};
if(!CFG.demo)setTimeout(()=>{fetch('/solicitud.php?a=tic',{method:'POST',keepalive:true}).catch(()=>{});fetch('/actualizar.php',{method:'POST',keepalive:true}).catch(()=>{})},4000);
const baja=async(blob,n)=>{const c=await window.claude?.use?.('downloads');if(c)return c.save({filename:n,data:blob});const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=n;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),6e4)};
