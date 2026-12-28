/* Solicitud del cliente. T: textos del idioma; CFG: precios y datos; Docs: documentos. */
{
const $=i=>document.getElementById(i),{pais,UE,OBY,esc}=Docs,L=document.documentElement.lang,fo=$('fo');
$('logo').src=LOGO;
/* Países con apostilla donde el documento se usa con más frecuencia; para el resto, consulta previa */
const USO=[...UE.filter(c=>c!=='PL'),'GB','US','CA','NO','CH','IS','UA','CO','MX','AR','CL','PE','BR','AU','NZ','IL','JP','TR'],EUR=[...UE,'GB','NO','CH','IS','LI','UA','MD','RS','BA','ME','MK','AL','AD','MC','SM'];
const ord=a=>a.map(c=>[c,pais(c,L)]).sort((x,y)=>x[1].localeCompare(y[1],L)).map(([c,n])=>`<option value="${c}">${n}</option>`).join(''),el=`<option value="">${T.elija}</option>`;
$('pais').innerHTML=el+ord(USO)+`<option value="XX">${T.otro_pais}</option>`;const todos=el+ord(Object.keys(OBY));for(const i of['nacionalidad','paisNac','paisDoc','paisRes'])$(i).innerHTML=todos;
const hoyD=new Date,iso=d=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,0)}-${String(d.getDate()).padStart(2,0)}`,HOY=iso(hoyD);
const CAMPOS=[...fo.querySelectorAll('.q input,.q select')].map(e=>e.id),RAD=['servicio','acto','formato','tipoK','tieneP','tipoDoc','pago'],arch={},t0=Date.now();
let paso=0;
const rad=n=>fo.querySelector(`[name=${n}]:checked`)?.value||'',vis=e=>!e.closest('[hidden]:not([data-p])');
const datos=()=>{const d={lang:L};CAMPOS.forEach(i=>d[i]=vis($(i))?$(i).value.trim().replace(/\s+/g,' '):'');RAD.forEach(r=>d[r]=rad(r));d.apostilla=$('apostilla').checked?1:0;d.trad=$('trad').checked?1:0;d.mens=$('mens').checked&&UE.includes(d.paisRes)?1:0;d.tienePesel=d.tieneP;if(d.servicio!=='usc')d.acto=d.formato=d.relacion='';if(d.servicio==='krs'){d.formato=d.tipoK;d.tienePesel=d.tipoDoc=d.tieneP=''}
 if(d.servicio==='usc'&&d.relacion==='tit'){if(!d.aNombre)d.aNombre=[d.nombre,d.apellidoNac||d.apellidos].filter(Boolean).join(' ');if(d.acto==='nac')d.aFecha=d.fecha}return d};
const precio=d=>d.formato==='tra'?CFG.precio.krs_tra:CFG.precio[d.servicio]+(d.apostilla?CFG.precio[d.servicio==='krs'?'ap_krs':'apostilla']:0)+(d.trad?CFG.precio.trad:0)+(d.mens?CFG.precio.mens:0)+(d.paisRes&&!EUR.includes(d.paisRes)?CFG.precio.lejos:0);
const euros=n=>L==='en'?`€${n}`:`${n} €`;
const sinAp=d=>UE.includes(d.pais)&&(d.servicio==='usc'||d.nacionalidad==='PL');
function ajusta(){const usc=rad('servicio')==='usc',krs=rad('servicio')==='krs',tra=krs&&rad('tipoK')==='tra';$('pais').closest('.q').hidden=tra;$('bKrs').hidden=$('bSoc').hidden=!krs;$('bDoc').hidden=krs;$('vista').parentNode.style.visibility=krs?'hidden':'';$('prog').children[2].hidden=krs;for(const i of['nacionalidad','apellidoNac','fecha','sexo','lugar','paisNac'])$(i).closest('.q').hidden=krs;$('tieneP_si').closest('fieldset').hidden=krs;$('apPr').textContent='+'+euros(CFG.precio[krs?'ap_krs':'apostilla']);$('pzNota').hidden=krs;
 $('bUsc').hidden=$('bActa').hidden=!usc;$('bKrk').hidden=usc||krs;$('cPesel').hidden=rad('tieneP')!=='si'||krs;$('cCony').hidden=rad('acto')!=='mat';
 const tit=$('relacion').value==='tit';$('cANom').hidden=tit&&rad('acto')==='nac';$('cAFec').hidden=tit&&rad('acto')==='nac';$('rAviso').hidden=$('relacion').value!=='otr'||!usc;
 let d=datos();const cons=d.pais==='XX';$('bOpc').hidden=!tra&&(!d.pais||(!d.nacionalidad&&!krs)||cons);$('apostilla').closest('.op').hidden=tra;if(tra)$('apostilla').checked=false;$('consulta').hidden=!cons;
 $('apTx').textContent=sinAp(d)?T.ap_no:T.ap_si;$('bTrad').hidden=krs||d.pais!=='ES'||(usc&&d.formato==='wie');if($('bTrad').hidden)$('trad').checked=false;$('bMens').hidden=tra||!UE.includes(d.paisRes);if($('bMens').hidden)$('mens').checked=false;d=datos();
 $('plazo').textContent=tra?T.pz_tra:krs?T.pz_krs:usc?T.pz_usc:UE.includes(d.nacionalidad)&&d.nacionalidad!=='PL'?T.pz_ue:T.pz_krk;$('total').textContent=euros(precio(d));
 if(paso<3)$('sig').textContent=T.seguir;else $('sig').textContent=T.enviar.replace('{x}',precio(d));
 if(!krs)$('vista').innerHTML=Docs.svg(paso===3?Docs.poder(d,HOY,L):Docs.oficial(d),T.vista)}
const err=(e,t)=>{(e.closest('.q,.sube')||e.closest('.ck').parentNode).querySelector('.er').textContent=t||'';e.setAttribute('aria-invalid',!!t);return!t};
function campo(e){if(!vis(e))return err(e,'');const v=e.value.trim(),d=datos();
 if(e.id==='pesel'){const r=Docs.pesel(v);return err(e,r.e?T.er_pesel:(d.fecha&&d.fecha!==r.fecha)||(d.sexo&&d.sexo!==r.sexo)?T.er_cruce:'')}
 if(e.dataset.r===undefined)return true;if(!v)return err(e,T.er_falta);
 if(e.id==='email')return err(e,/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)?'':T.er_mail);
 if(e.id==='fecha')return err(e,new Date(v+'T00:00')>new Date(hoyD.getFullYear()-18,hoyD.getMonth(),hoyD.getDate())?T.er_edad:'');
 if(e.id==='aFecha')return err(e,v>HOY?T.er_falta:+v.slice(0,4)<hoyD.getFullYear()-(rad('acto')==='nac'?100:80)?T.er_antiguo:'');
 if(e.id==='relacion'&&v==='otr')return err(e,T.er_acepta);if(e.id==='pais'&&v==='XX')return err(e,T.er_acepta);
 return err(e,'')}
function valida(){const p=fo.querySelector(`.pan[data-p="${paso}"]`);let pr=null;p.querySelectorAll('.q input,.q select').forEach(e=>{if(!campo(e))pr??=e});
 if(paso===2&&!err($('d1'),arch.d1?'':T.er_doc))pr??=$('d1');if(paso===3)for(const i of['c1','c2'])if(!err($(i),$(i).checked?'':T.er_acepta))pr??=$(i);pr?.focus();return!pr}
function ver(n){paso=n;fo.querySelectorAll('.pan[data-p]').forEach(p=>p.hidden=+p.dataset.p!==n);[...$('prog').children].forEach((l,i)=>l.className=i<n?'ok':i===n?'on':'');$('atras').style.visibility=n?'visible':'hidden';
 if(n===3){const d=datos();$('res').innerHTML=[[T.e1,d.servicio==='krk'?T.krk:d.servicio==='krs'?`${T.krs}: ${T[d.formato]}`:`${T[d.acto]}: ${T[d.formato]}`],...(d.servicio==='krs'?[[T.h_soc,d.empresa+(d.numKRS?`, ${d.numKRS}`:'')]]:[]),...(d.servicio==='usc'?[[T.h_acta,`${d.aNombre}${d.aConyuge?' / '+d.aConyuge:''}, ${d.aLugar}`]]:[]),...(d.formato==='tra'?[]:[[T.pais_uso,pais(d.pais,L)],[T.apostilla,d.apostilla?T.si:sinAp(d)?T.no:T.no_rec]]),...(d.trad?[[T.trad,T.si]]:[]),...(d.mens?[[T.mens,T.si]]:[]),[T.nombre,`${d.nombre} ${d.apellidos}`],[T.h_dom,`${d.calle}, ${d.cp} ${d.ciudad}, ${pais(d.paisRes,L)}`],[T.email,d.email],[T.total,euros(precio(d))]].map(([a,b])=>`<dt>${esc(a)}</dt><dd>${esc(b)}</dd>`).join('')}
 ajusta();if(!CFG.cerrada)$('solicitud').scrollIntoView();else scrollTo(0,$('solicitud').offsetTop)}
/* las fotos se reducen antes de enviarlas */
async function reduce(f){if(f.type==='application/pdf')return f.size<=5e6?f:null;if(!/^image\/(jpeg|png|webp|heic|heif)$/.test(f.type))return null;try{const b=await createImageBitmap(f),k=Math.min(1,2200/Math.max(b.width,b.height)),c=document.createElement('canvas');c.width=b.width*k;c.height=b.height*k;const x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(b,0,0,c.width,c.height);return await new Promise(r=>c.toBlob(r,'image/jpeg',.85))}catch{return f.size<=5e6&&/jpeg|png/.test(f.type)?f:null}}
for(const i of['d1','d2','d3'])$(i).addEventListener('change',async e=>{const f=e.target.files[0],r=f&&await reduce(f);arch[i]=r||null;$(i).closest('.sube').classList.toggle('ya',!!r);err($(i),f&&!r?T.er_peso:'')});
fo.addEventListener('input',e=>{const i=e.target.id;
 if(i==='pesel'){const r=Docs.pesel(e.target.value);if(!r.e){if(!$('fecha').value)$('fecha').value=r.fecha;if(!$('sexo').value)$('sexo').value=r.sexo}}
 if(e.target.getAttribute('aria-invalid')==='true'&&e.target.matches('.q *'))campo(e.target);ajusta()});
fo.addEventListener('change',e=>{if(e.target.matches('.q input,.q select'))campo(e.target);if(['fecha','sexo'].includes(e.target.id)&&$('pesel').value)campo($('pesel'));ajusta()});
$('atras').onclick=()=>ver(paso===3&&rad('servicio')==='krs'?1:paso-1);
fo.onsubmit=async e=>{e.preventDefault();if(!valida())return;if(paso<3)return ver(paso===1&&rad('servicio')==='krs'?3:paso+1);const b=$('sig');b.disabled=true;b.textContent=T.enviando;$('msg').textContent='';
 try{const d=datos(),q=new FormData;q.append('datos',JSON.stringify(d));q.append('plazo',$('plazo').textContent);q.append('web',$('web').value);q.append('c1',$('c1').checked?1:0);q.append('c2',$('c2').checked?1:0);if(CFG.cerrada)q.append('prueba',location.hash.slice(1));q.append('t',Math.round((Date.now()-t0)/1000));
  const K=d.servicio==='krs';if(!K&&!CFG.demo&&!Docs.apoderada(await Api('apoderada',{})))throw 0;
  if(!K){q.append('oficial',new Blob([await Docs.pdf(Docs.oficial(d),d.servicio==='krk'?'Zapytanie KRK':'Wniosek o odpis')],{type:'application/pdf'}),'oficial.pdf');q.append('poder',new Blob([await Docs.pdf(Docs.poder(d,HOY,L),'Pełnomocnictwo')],{type:'application/pdf'}),'poder.pdf');
  for(const i of['d1','d2','d3'])if(arch[i])q.append(i,arch[i],i+(arch[i].type==='application/pdf'?'.pdf':'.jpg'))}
  const r=await Api('nueva',q,d);if(!r.ok)throw 0;location.href=CFG.expediente+'#'+r.clave}catch(x){$('msg').textContent=T.er_env;b.disabled=false;ajusta()}};
if(CFG.cerrada&&!location.hash.startsWith('#prueba-')){$('sig').disabled=true;$('msg').textContent=T.pronto}
{const h=location.hash.match(/^#pedir-(krk|krs|nac|mat|def)$/);if(h){const k=h[1];const s=k==='krk'||k==='krs'?k:'usc';$('servicio_'+s).checked=true;if(s==='usc')$('acto_'+k).checked=true;$('solicitud').scrollIntoView()}}
Docs.listo.then(()=>{$('hojaHero').innerHTML=Docs.svg(Docs.formulario({...CFG.muestra,pesel:'XXXXXXXXXXX'}),T.krk);if(CFG.demo){for(const k in CFG.muestra)if($(k)&&k!=='nacionalidad'&&k!=='pais'&&$(k).matches('.q *'))$(k).value=CFG.muestra[k]}ajusta()});
}
