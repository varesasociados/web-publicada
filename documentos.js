/* Documentos que se generan solos: formulario del KRK, solicitud al Registro Civil y poder en el idioma del cliente y en polaco.
   Cada documento es una lista de trazos en puntos (A4, 595 x 842). La misma lista
   se dibuja en pantalla (SVG) y en el PDF, para que siempre coincidan. */
{
const OBY={AL:'albańskie',AM:'ormiańskie',AR:'argentyńskie',AT:'austriackie',AU:'australijskie',AZ:'azerbejdżańskie',BA:'bośniackie',BD:'banglijskie',BE:'belgijskie',BG:'bułgarskie',BO:'boliwijskie',BR:'brazylijskie',BY:'białoruskie',CA:'kanadyjskie',CH:'szwajcarskie',CL:'chilijskie',CM:'kameruńskie',CN:'chińskie',CO:'kolumbijskie',CR:'kostarykańskie',CU:'kubańskie',CY:'cypryjskie',CZ:'czeskie',DE:'niemieckie',DK:'duńskie',DO:'dominikańskie',DZ:'algierskie',EC:'ekwadorskie',EE:'estońskie',EG:'egipskie',ES:'hiszpańskie',ET:'etiopskie',FI:'fińskie',FR:'francuskie',GB:'brytyjskie',GE:'gruzińskie',GH:'ghańskie',GR:'greckie',GT:'gwatemalskie',HN:'honduraskie',HR:'chorwackie',HU:'węgierskie',ID:'indonezyjskie',IE:'irlandzkie',IL:'izraelskie',IN:'indyjskie',IQ:'irackie',IR:'irańskie',IS:'islandzkie',IT:'włoskie',JP:'japońskie',KE:'kenijskie',KG:'kirgiskie',KR:'południowokoreańskie',KZ:'kazachskie',LB:'libańskie',LK:'lankijskie',LT:'litewskie',LU:'luksemburskie',LV:'łotewskie',MA:'marokańskie',MD:'mołdawskie',ME:'czarnogórskie',MK:'północnomacedońskie',MT:'maltańskie',MX:'meksykańskie',NG:'nigeryjskie',NI:'nikaraguańskie',NL:'holenderskie',NO:'norweskie',NP:'nepalskie',NZ:'nowozelandzkie',PA:'panamskie',PE:'peruwiańskie',PH:'filipińskie',PK:'pakistańskie',PL:'polskie',PT:'portugalskie',PY:'paragwajskie',RO:'rumuńskie',RS:'serbskie',RU:'rosyjskie',SE:'szwedzkie',SI:'słoweńskie',SK:'słowackie',SN:'senegalskie',SV:'salwadorskie',SY:'syryjskie',TH:'tajskie',TN:'tunezyjskie',TR:'tureckie',UA:'ukraińskie',US:'amerykańskie',UY:'urugwajskie',UZ:'uzbeckie',VE:'wenezuelskie',VN:'wietnamskie',ZA:'południowoafrykańskie'};
const UE='AT BE BG CY CZ DE DK EE ES FI FR GR HR HU IE IT LT LU LV MT NL PL PT RO SE SI SK'.split(' ');
const dn={};const pais=(c,l='pl')=>{if(!c)return'';dn[l]??=new Intl.DisplayNames([l],{type:'region'});return dn[l].of(c)};
const FAM={s:'DocS',sb:'DocSB',c:'DocC',cb:'DocCB'};
const bytes=b=>Uint8Array.from(atob(b),c=>c.charCodeAt(0));
const listo=Promise.all(Object.keys(FAM).map(async k=>{const f=new FontFace(FAM[k],bytes(FUENTES[k]).buffer);await f.load();document.fonts.add(f)}));
const cx=document.createElement('canvas').getContext('2d');
const ancho=(t,f,s)=>{cx.font=`100px ${FAM[f]}`;cx.fontKerning='none';return cx.measureText(t).width*s/100};
const partir=(t,f,s,w)=>{const r=[];let l='';for(const p of t.split(' ')){const n=l?l+' '+p:p;if(l&&ancho(n,f,s)>w){r.push(l);l=p}else l=n}r.push(l);return r};
class Hoja{constructor(){this.o=[]}
 t(x,y,s,f,t,{al='i',max=0}={}){t=String(t??'');if(!t)return;let w=ancho(t,f,s);if(max&&w>max){s*=max/w;w=max}this.o.push({k:'t',x:al==='c'?x-w/2:al==='d'?x-w:x,y,s,f,t})}
 l(x1,y1,x2,y2,g=.7,p=0){this.o.push({k:'l',x1,y1,x2,y2,g,p})}
 r(x,y,w,h,g=.7){this.o.push({k:'r',x,y,w,h,g})}
 i(x,y,w,h){this.o.push({k:'i',x,y,w,h})}}
const f3=s=>(s||'').split('-').map(Number),fPunto=s=>{const[a,m,d]=f3(s);return d?`${String(d).padStart(2,0)}.${String(m).padStart(2,0)}.${a}`:''};
const larga=(s,l)=>{const[a,m,d]=f3(s);return d?new Intl.DateTimeFormat(l==='en'?'en-GB':l,{dateStyle:'long',timeZone:'UTC'}).format(Date.UTC(a,m-1,d))+(l==='pl'?' r.':''):'…'};
const M=s=>(s||'').toUpperCase();
/* ---------- Formulario del KRK ---------- */
function formulario(d){const h=new Hoja,C={al:'c'};
 const dir=[M(d.nombre),M(d.apellidos),M(d.calle),M([d.cp,d.ciudad].filter(Boolean).join(' ')),[M(d.provincia),M(pais(d.paisRes))].filter(Boolean).join(', ')].filter(Boolean);
 dir.forEach((t,i)=>h.t(34,34+i*13.5,10.5,'c',t,{max:i<2?170:146}));
 h.t(300,56,11,'sb','MINISTERSTWO SPRAWIEDLIWOŚCI',C);h.t(300,68.5,11,'sb','BIURO INFORMACYJNE',C);h.t(300,81,11,'sb','KRAJOWEGO REJESTRU KARNEGO',C);
 h.l(186,74,186,150);h.l(36,150,186,150);h.l(418,74,418,150);h.l(418,150,560,150);
 ['Nazwa i adres podmiotu kierującego','zapytanie oraz numer urządzenia','służącego do automatycznego','odbioru informacji'].forEach((t,i)=>h.t(111,114+i*9.4,8,'s',t,C));
 h.t(425,80,9,'s','Data wpływu');h.t(489,143,8,'s','miejsce na znaki opłaty sądowej*)',C);
 h.t(44,175,9.5,'s','Data wystawienia');h.l(118,175,196,175,.6,1);
 h.t(290,198,11.5,'sb','ZAPYTANIE O UDZIELENIE INFORMACJI O OSOBIE**)',C);
 for(let i=0;i<11;i++){h.r(404+i*13.9,210,13.9,16);h.t(411+i*13.9,222.3,11.5,'c',(d.pesel||'')[i],C)}
 h.t(480,236,9,'s','Numer PESEL',C);
 h.t(475,257,11,'c',d.tienePesel==='no'?M(d.numero):'',C);h.l(400,259.5,550,259.5,.6,1);
 h.t(475,269,8,'s','numer paszportu albo innego dokumentu',C);h.t(475,278.5,8,'s','stwierdzającego tożsamość***)',C);
 const campo=(x,y,et,v,fin)=>{h.t(x,y,9.5,'s',et);const a=x+ancho(et,'s',9.5)+4;h.l(a,y+1.5,fin,y+1.5,.6,1);h.t(a+8,y-.8,11.5,'c',v,{max:fin-a-12})};
 campo(41,294,'1. Nazwisko rodowe',M(d.apellidoNac||d.apellidos),558);
 campo(41,312,'2. Nazwisko (w tym przybrane)',M(d.apellidos),558);
 campo(41,330,'3. Imiona',M(d.nombre),558);
 campo(41,348,'4. Imię ojca',M(d.padre),240);campo(246,348,'5. Imię matki',M(d.madre),558);
 campo(41,366,'6. Data urodzenia',fPunto(d.fecha),240);campo(246,366,'7. Nazwisko rodowe matki',M(d.madreNac),558);
 campo(41,384,'8. Miejsce urodzenia',M(d.lugar),285);campo(291,384,'9. Obywatelstwo',M(OBY[d.nacionalidad]),558);
 campo(41,402,'10. Miejsce zamieszkania',M([pais(d.paisRes),d.ciudad].filter(Boolean).join(', ')),558);
 h.t(41,426,9.5,'s','11. Wskazanie postępowania, w związku z którym zachodzi potrzeba uzyskania informacji o osobie');
 h.l(54,450,558,450,.6,1);h.l(54,474,558,474,.6,1);
 h.t(41,497,9.5,'s','12. Rodzaj danych, które mają być przedmiotem informacji o osobie:****)');
 h.r(50,512,7,7);h.l(48,510,59,521,1.2);h.l(59,510,48,521,1.2);h.t(64,519,9.5,'sb','1. Kartoteka karna');
 h.r(318,512,7,7);h.t(332,519,9.5,'sb','2. Kartoteka nieletnich');h.r(50,534,7,7);h.t(64,541,9.5,'sb','3. Kartoteka osób pozbawionych wolności oraz poszukiwanych listem gończym');
 campo(41,564,'13. Zakres danych, które mają być przedmiotem informacji o osobie','',558);
 h.l(415,628,528,628,.6,1);h.t(471,638,8,'s','(podpis osoby uprawnionej)',C);
 [['*)','Jeżeli zapytanie podlega opłacie i jest ona wnoszona znakami opłaty sądowej.'],['**)','Dane osobowe należy podać na podstawie dokumentów stwierdzających tożsamość.'],['***)','Należy wypełnić w przypadku, gdy zapytanie dotyczy osoby nieposiadającej numeru PESEL.'],['****)','W punkcie 12 należy wstawić X w odpowiednim kwadracie.']].forEach(([a,b],i)=>{h.t(39,755+i*9.3,7.8,'s',a);h.t(62,755+i*9.3,7.8,'s',b)});
 h.t(39,792.5,7.8,'sb','Pouczenie');
 partir('Uzyskanie bez uprawnienia informacji o osobie z Krajowego Rejestru Karnego jest zagrożone grzywną, karą ograniczenia wolności albo karą pozbawienia wolności do lat 2 (art. 25 ustawy z dnia 24 maja 2000 r. o Krajowym Rejestrze Karnym).','sb',7.8,522).forEach((t,i)=>h.t(39,802+i*9.3,7.8,'sb',t));
 return h.o}
/* ---------- Solicitud al Registro Civil (en polaco) ---------- */
let AP=null; // la persona apoderada la da el servidor solo al generar los PDF; en la vista previa queda en blanco
const ACTO={nac:'aktu urodzenia',mat:'aktu małżeństwa',def:'aktu zgonu'},FORMA={wie:'odpis skrócony wielojęzyczny',skr:'odpis skrócony',zup:'odpis zupełny'},REL={tit:'akt dotyczy wnioskodawcy',con:'małżonek',asc:'zstępny (akt rodzica, dziadka lub babci)',des:'wstępny (akt dziecka lub wnuka)',her:'brat / siostra'};
const persona=d=>{const n=d.acto==='nac'&&d.relacion==='tit'?[d.nombre,d.apellidoNac||d.apellidos].join(' '):d.aNombre;return[n,d.acto==='mat'?d.aConyuge:''].filter(Boolean).join(' / ')};
function wniosek(d){const h=new Hoja,X=62,W=471,S=11;let y=66;
 const linea=(et,v)=>{h.t(X,y,S,'s',et);const a=X+ancho(et,'s',S)+6;h.t(a,y,S,'sb',v,{max:533-a});h.l(a,y+3,533,y+3,.5,1);y+=22},par=(t,f='s',g=8)=>{partir(t,f,S,W).forEach(l=>{h.t(X,y,S,f,l);y+=15});y+=g},tit=t=>{y+=8;h.t(X,y,S+.5,'sb',t);y+=22};
 h.t(533,y,S,'s','Warszawa, dnia ..............................',{al:'d'});y+=34;h.t(533,y,12,'sb','Urząd Stanu Cywilnego m.st. Warszawy',{al:'d'});y+=44;
 h.t(297,y,14,'sb','WNIOSEK O WYDANIE ODPISU AKTU STANU CYWILNEGO',{al:'c'});y+=26;
 tit('Wnioskodawca');linea('Imię i nazwisko:',[d.nombre,d.apellidos].filter(Boolean).join(' '));linea('Adres:',[d.calle,[d.cp,d.ciudad].filter(Boolean).join(' '),pais(d.paisRes)].filter(Boolean).join(', '));linea('Dokument tożsamości:',`${d.tipoDoc==='dni'?'dowód osobisty':'paszport'} nr ${d.numero||'…'} (${pais(d.paisDoc)||'…'})`);if(d.pesel)linea('PESEL:',d.pesel);
 linea('Pełnomocnik:',AP?`adw. ${AP.ap}, ${AP.num}`:'……………………');
 tit('Dokument');linea('Rodzaj:',`${FORMA[d.formato]||''} ${ACTO[d.acto]||''}`);linea(d.acto==='mat'?'Małżonkowie:':'Imię i nazwisko:',persona(d));linea({nac:'Data urodzenia:',mat:'Data zawarcia małżeństwa:',def:'Data zgonu:'}[d.acto]||'Data:',fPunto(d.aFecha));linea('Miejsce zdarzenia:',d.aLugar);linea('Uprawnienie wnioskodawcy:',REL[d.relacion]||'');linea('Cel:',`przedłożenie za granicą${d.pais&&d.pais!=='XX'?` (${pais(d.pais)})`:''}`);
 tit('Załączniki');['1. Pełnomocnictwo','2. Dowód uiszczenia opłaty skarbowej od pełnomocnictwa (17 zł)',`3. Dowód uiszczenia opłaty skarbowej za odpis (${d.formato==='zup'?33:22} zł)`].forEach(t=>par(t,'s',1));
 y=Math.max(y+60,740);h.l(343,y,533,y,.6,1);h.t(438,y+12,9,'s','podpis pełnomocnika',{al:'c'});return h.o}
/* ---------- Poder: idioma del cliente y polaco ---------- */
function poder(d,hoy,L){let h,S=9.8;for(;S>7.6;S-=.3){h=hojaPoder(d,hoy,L,S);if(h.fin<694)break}return h.o}
function hojaPoder(d,hoy,L,S){const h=new Hoja,solo=L==='pl',X1=solo?80:62,X2=307,W=solo?435:226,I=S*1.29,nn=v=>v||'…',T=PODERES;
 h.i(62,32,158,158*173/820);const n=nn([d.nombre,d.apellidos].filter(Boolean).join(' '));
 const rel=(t,o)=>t.replace(/\{(\w+)\}/g,(_,k)=>o[k]??'…'),doc=l=>rel(T[d.tipoDoc==='dni'?'dni':'pas'][l],{x:nn(d.numero),y:(d.autoridad?d.autoridad+', ':'')+nn(pais(d.paisDoc,l))});
 const cols=k=>solo?[k('pl')]:[k(L),k('pl')];let y=104;
 const fila=(k,{n:neg=0,g=7}={})=>{const f=neg?'cb':'c',C=cols(k).map(t=>partir(t,f,S,W));C.forEach((c,i)=>c.forEach((t,j)=>h.t(neg?(i?X2:X1)+W/2:(i?X2:X1),y+j*I,S,f,t,{al:neg?'c':'i'})));y+=Math.max(...C.map(c=>c.length))*I+g};
 fila(l=>T.tit[l],{n:1,g:9});
 fila(l=>rel(T[d.sexo==='m'?'yo_m':'yo_f'][l],{n,doc:doc(l),f:larga(d.fecha,l),l:[nn(d.lugar),nn(pais(d.paisNac,l))].join(', '),p:(d.padre&&d.madre?rel(T.padres[l],{a:d.padre,b:d.madre}):'')+(d.pesel?`, PESEL ${d.pesel}`:'')}),{g:9});
 fila(l=>T.otorgo[l],{n:1,g:9});fila(l=>rel(T.favor[l],AP||{ap:'……………………',ap_pl:'……………………',num:'……………'}));
 fila(l=>d.servicio==='usc'?rel(T.usc[l],{acta:rel(T['a_'+(d.acto||'nac')][l],{q:nn(persona(d)),f:larga(d.aFecha,l),l:nn(d.aLugar)})}):T.krk[l]);
 fila(l=>T.facult[l]);fila(l=>T.apo[l]);fila(l=>T.amplio[l],{g:11});fila(l=>rel(T.fecha[l],{c:nn(d.ciudad),f:larga(hoy,l)}));
 h.fin=y+46;const yf=Math.max(y+46,690);const et=solo?T.firma.pl:`${T.firma[L]} / ${T.firma.pl}`;h.t(X1,yf-1,S,'cb',et+':');h.l(X1+140,yf,X1+400,yf,.8);h.t(X1+270,yf+11,8.5,'c',n,{al:'c'});
 h.l(62,768,533,768,.8);[L==='es'?'Varés & Asociados  •  Abogados en Polonia  •  Adwokaci w Hiszpanii':'Varés & Asociados','ul. Prosta 69c lok. 321, 00-838 Warszawa, Polska  •  Tel: '+(L==='es'?'+34 636 111 444':'+48 884 098 620'),'info@abogadosenpolonia.com  •  www.abogadosenpolonia.com'].forEach((t,i)=>h.t(297,780+i*11,8.5,'c',t,{al:'c'}));
 return h}
const esc=s=>String(s).replace(/[&<>"']/g,c=>`&#${c.charCodeAt(0)};`);
const svg=(o,t)=>`<svg viewBox="0 0 595 842" role="img" aria-label="${esc(t)}" style="display:block;width:100%;background:#fff">`+o.map(e=>e.k==='t'?`<text x="${e.x.toFixed(1)}" y="${e.y.toFixed(1)}" font-size="${e.s.toFixed(2)}" font-family="${FAM[e.f]}" fill="#111" style="font-kerning:none">${esc(e.t)}</text>`:e.k==='l'?`<line x1="${e.x1}" y1="${e.y1}" x2="${e.x2}" y2="${e.y2}" stroke="#111" stroke-width="${e.g}"${e.p?' stroke-dasharray="1 1.6"':''}/>`:e.k==='r'?`<rect x="${e.x}" y="${e.y}" width="${e.w}" height="${e.h}" fill="none" stroke="#111" stroke-width="${e.g}"/>`:`<image href="${LOGO}" x="${e.x}" y="${e.y}" width="${e.w}" height="${e.h}"/>`).join('')+'</svg>';
async function pdf(o,titulo){const{PDFDocument,rgb}=PDFLib,D=await PDFDocument.create();D.registerFontkit(fontkit);D.setTitle(titulo);D.setAuthor('Varés & Asociados');
 const F={};for(const k of new Set(o.filter(e=>e.k==='t').map(e=>e.f)))F[k]=await D.embedFont(bytes(FUENTES[k]),{subset:false});
 const L=o.some(e=>e.k==='i')&&await D.embedPng(LOGO),p=D.addPage([595,842]),ink=rgb(.07,.07,.07);
 for(const e of o)if(e.k==='t')p.drawText(e.t,{x:e.x,y:842-e.y,size:e.s,font:F[e.f],color:ink});else if(e.k==='l')p.drawLine({start:{x:e.x1,y:842-e.y1},end:{x:e.x2,y:842-e.y2},thickness:e.g,color:ink,...(e.p?{dashArray:[1,1.6]}:{})});else if(e.k==='r')p.drawRectangle({x:e.x,y:842-e.y-e.h,width:e.w,height:e.h,borderWidth:e.g,borderColor:ink});else p.drawImage(L,{x:e.x,y:842-e.y-e.h,width:e.w,height:e.h});
 return D.save()}
/* PESEL: longitud, dígito de control, fecha de nacimiento y sexo */
function pesel(p){if(!/^\d{11}$/.test(p))return{e:'El PESEL tiene 11 cifras.'};const n=[...p].map(Number),s=[1,3,7,9,1,3,7,9,1,3].reduce((a,w,i)=>a+w*n[i],0);if((10-s%10)%10!==n[10])return{e:'Este PESEL no es válido: revise las cifras.'};
 let m=+p.slice(2,4);const sig={0:1900,1:2000,2:2100,3:2200,4:1800}[Math.floor(m/20)];m%=20;return{fecha:`${sig+ +p.slice(0,2)}-${String(m).padStart(2,0)}-${p.slice(4,6)}`,sexo:n[9]%2?'m':'f'}}
window.Docs={apoderada:x=>{AP=x&&x.ap&&x.num?x:null;return!!AP},OBY,UE,pais,listo,formulario,wniosek,poder,svg,pdf,pesel,esc,oficial:d=>d.servicio==='usc'?wniosek(d):formulario(d)};
}
