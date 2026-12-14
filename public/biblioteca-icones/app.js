(()=>{
const D=window.ICON_INDEX, $=s=>document.querySelector(s);
const FAMS=[['thin','Thin','thin'],['line','Line','light'],['outline','Outline','regular'],['bold','Bold','bold'],['filled','Filled','fill'],['duotone','Duotone','duotone']];
const fileOf=k=>FAMS.find(f=>f[0]===k)[2];
const st=JSON.parse(localStorage.getItem('il.state')||'{}');
const S=Object.assign({fam:'outline',color:'#1f2937',size:40,cont:'none',mode:'soft',bg:'#e0e7ff',finish:'0',stage:'light',cat:'all',con:'',q:'',view:'',fav:[],cols:{}},st);
S.fav=JSON.parse(localStorage.getItem('il.fav')||'[]');S.cols=JSON.parse(localStorage.getItem('il.cols')||'{}');
const save=()=>{localStorage.setItem('il.state',JSON.stringify({...S,fav:0,cols:0,q:'',con:''}));localStorage.setItem('il.fav',JSON.stringify(S.fav));localStorage.setItem('il.cols',JSON.stringify(S.cols))};
const norm=s=>s.normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase();
const catById=Object.fromEntries(D.cats.map(c=>[c.id,c]));
const conLabel=(cid,kid)=>(catById[cid].concepts.find(k=>k.id===kid)||{}).label||kid;
const byName={};D.icons.forEach(i=>{byName[i.n]=i;i.d=norm([i.l,i.n.replace(/-/g,' '),i.t].join(' '));
 i.h=norm([i.l,i.n.replace(/-/g,' '),i.t,...i.at.map(a=>catById[a[0]].label+' '+(catById[a[0]].concepts.find(k=>k.id===a[1])||{}).label+' '+(catById[a[0]].concepts.find(k=>k.id===a[1])||{}).kw)].join(' '))});
const loaded={};window.ICON_DATA=window.ICON_DATA||{};
function need(fams,cb){const todo=[...new Set(fams.map(fileOf))].filter(f=>!(window.ICON_DATA[f]));let n=todo.length;if(!n)return cb();
 todo.forEach(f=>{const s=document.createElement('script');s.src=`data/${f}.js`;s.onload=()=>{if(!--n)cb()};document.head.appendChild(s)})}
// ---------- SVG ----------
function svg(name,o={}){
 const fam=o.fam||S.fam,size=o.size??S.size,color=o.color||S.color,cont=o.cont??S.cont,mode=o.mode||S.mode,bg=o.bg||S.bg,fin=+(o.finish??S.finish);
 const inner=(window.ICON_DATA[fileOf(fam)]||{})[name]||'';
 const solid=cont!=='none'&&mode==='solid';
 const gcol=o.cur?'currentColor':(solid?'#fff':color);
 let g=inner.replace(/currentColor/g,gcol);
 const fo=fin?` stroke="${gcol}" stroke-width="${fin}" stroke-linejoin="round" stroke-linecap="round"`:'';
 const body=`<g fill="${gcol}"${fo}>${g}</g>`;
 let shape='',glyph;
 if(cont==='none'){glyph=body}else{
  const fill=solid?(o.cur?'currentColor':color):bg;
  shape=cont==='circle'?`<circle cx="128" cy="128" r="128" fill="${fill}"/>`:`<rect width="256" height="256" rx="${cont==='rounded'?64:0}" fill="${fill}"/>`;
  const sc=(o.pad??0.58);glyph=`<g transform="translate(${128-128*sc} ${128-128*sc}) scale(${sc})">${body}</g>`}
 const t=o.title?`<title id="t">${o.title.replace(/</g,'&lt;')}</title>`:'';
 const a=o.title?` role="img" aria-labelledby="t"`:` aria-hidden="true"`;
 return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="${size}" height="${size}"${a}>${t}${shape}${glyph}</svg>`;
}
// ---------- filtros ----------
function matches(){
 let list=D.icons;const terms=norm(S.q).split(/\s+/).filter(Boolean);
 if(S.view==='fav')list=list.filter(i=>S.fav.includes(i.n));
 else if(S.view&&S.view.startsWith('col:'))list=list.filter(i=>(S.cols[S.view.slice(4)]||[]).includes(i.n));
 else if(!terms.length){ // sem busca: respeita categoria/conceito
  if(S.cat!=='all')list=list.filter(i=>i.at.some(a=>a[0]===S.cat&&(!S.con||a[1]===S.con)))}
 else if(S.cat!=='all'&&S.scope==='cat')list=list.filter(i=>i.at.some(a=>a[0]===S.cat));
 if(terms.length){list=list.filter(i=>terms.every(t=>i.h.includes(t)));
  const t0=terms[0];list=list.map(i=>[i,(norm(i.l).startsWith(t0)?0:i.n.startsWith(t0)?1:terms.every(t=>i.d.includes(t))?2:3)]).sort((a,b)=>a[1]-b[1]).map(x=>x[0])}
 return list}
// ---------- UI ----------
let list=[],shown=0,sel=new Set(),cur=null;const PAGE=240;
function renderNav(){
 const mk=(id,label,n,on,fn)=>{const b=document.createElement('button');b.className=on?'on':'';b.innerHTML=`<span class="l">${label}</span><em>${n??''}</em>`;b.onclick=fn;return b};
 const nav=$('#catnav');nav.innerHTML='';
 nav.append(mk('all','Todas as categorias',D.icons.length,!S.view&&S.cat==='all',()=>{S.view='';S.cat='all';S.con='';update()}));
 D.cats.forEach(c=>{const n=D.icons.filter(i=>i.at.some(a=>a[0]===c.id)).length;nav.append(mk(c.id,c.label,n,!S.view&&S.cat===c.id,()=>{S.view='';S.cat=c.id;S.con='';update()}))});
 const m=$('#mynav');m.innerHTML='';
 m.append(mk('fav','★ Favoritos',S.fav.length,S.view==='fav',()=>{S.view='fav';update()}));
 Object.keys(S.cols).forEach(k=>m.append(mk(k,k,S.cols[k].length,S.view==='col:'+k,()=>{S.view='col:'+k;update()})));
 const sel=$('#addto');sel.innerHTML='<option value="">Adicionar à coleção…</option><option value="__fav">★ Favoritos</option>'+Object.keys(S.cols).map(k=>`<option>${k}</option>`).join('');
}
function renderChips(){const el=$('#chips');el.innerHTML='';if(S.view||S.cat==='all'||S.q){return}
 const c=catById[S.cat];const all=document.createElement('button');all.textContent='Todos';all.className=S.con?'':'on';all.onclick=()=>{S.con='';update()};el.append(all);
 c.concepts.filter(k=>k.n).forEach(k=>{const b=document.createElement('button');b.textContent=`${k.label} · ${k.n}`;b.className=S.con===k.id?'on':'';b.onclick=()=>{S.con=k.id;update()};el.append(b)})}
function card(i){
 const d=document.createElement('div');d.className='card'+(sel.has(i.n)?' sel':'');d.setAttribute('role','listitem');d.tabIndex=0;
 d.innerHTML=`<button class="ck" aria-label="Selecionar">${sel.has(i.n)?'☑':'☐'}</button><button class="fav ${S.fav.includes(i.n)?'on':''}" aria-label="Favoritar">${S.fav.includes(i.n)?'★':'☆'}</button><div class="ico">${svg(i.n,{cur:false})}</div><span class="nm">${i.l}</span>`;
 d.onclick=e=>{if(e.target.closest('.fav')){toggleFav(i.n);return}if(e.target.closest('.ck')){toggleSel(i.n);return}openDetail(i.n)};
 d.onkeydown=e=>{if(e.key==='Enter')openDetail(i.n)};return d}
function drawMore(){const g=$('#grid');list.slice(shown,shown+PAGE).forEach(i=>g.append(card(i)));shown=Math.min(list.length,shown+PAGE);$('#more').hidden=shown>=list.length}
function update(keepScroll){
 save();renderNav();renderChips();list=matches();shown=0;$('#grid').innerHTML='';
 need([S.fam],()=>{drawMore();
  let where=S.q&&!S.view?'todas as categorias':S.view==='fav'?'Favoritos':S.view?S.view.slice(4):S.cat==='all'?'todas as categorias':catById[S.cat].label+(S.con?' › '+conLabel(S.cat,S.con):'');
  $('#info').textContent=`${list.length} ícone${list.length===1?'':'s'}${S.q?` para “${S.q}” (busca global)`:''} · ${where}`;
  if(cur&&!$('#detail').hidden)renderDetail()})
 $('#grid').className='grid stage-'+S.stage;
}
function refreshCards(){document.querySelectorAll('.card').forEach((c,idx)=>{if(list[idx])c.replaceWith(card(list[idx]))});if(cur&&!$('#detail').hidden)$('#dfav').textContent=S.fav.includes(cur)?'★ Favorito':'☆ Favoritar'}
function toggleFav(n){const k=S.fav.indexOf(n);k<0?S.fav.push(n):S.fav.splice(k,1);save();renderNav();refreshCards();toast(k<0?'Adicionado aos favoritos':'Removido dos favoritos')}
function toggleSel(n){sel.has(n)?sel.delete(n):sel.add(n);$('#selbar').hidden=!sel.size;$('#selcount').textContent=sel.size+' selecionado'+(sel.size>1?'s':'');
 refreshCards()}
// ---------- detalhe ----------
const opts=()=>({title:$('#atitle').value.trim(),cur:$('#cur').checked});
function renderDetail(){
 const i=byName[cur];$('#dtitle').textContent=i.l;
 $('#dpath').textContent=i.at.map(a=>catById[a[0]].label+' › '+conLabel(a[0],a[1])).join('  |  ')+'  ·  '+i.n+(i.fb&&i.fb.includes(S.fam)?'  ·  sem versão '+S.fam+(i.s===2?' (arte única gerada com Magnific)':': usando Outline'):'');
 $('#dprev').className='dprev stage-'+S.stage;$('#dprev').innerHTML=svg(cur,{size:Math.max(96,S.size*2),...opts(),cur:false});
 $('#dfav').textContent=S.fav.includes(cur)?'★ Favorito':'☆ Favoritar';
 need(FAMS.map(f=>f[0]),()=>{
  $('#dcompare').innerHTML='';FAMS.forEach(([k,l])=>{const b=document.createElement('button');b.className=S.fam===k?'on':'';b.innerHTML=svg(cur,{fam:k,size:44,cont:'none'})+l;b.onclick=()=>{S.fam=k;buildSeg();update()};$('#dcompare').append(b)});
  $('#dcont').innerHTML='';[['none','soft','Livre'],['square','soft','Quadrado'],['rounded','soft','Arredondado'],['circle','soft','Círculo'],['square','solid','Quadrado sólido'],['circle','solid','Círculo sólido']].forEach(([c,m,l])=>{const b=document.createElement('button');b.className=(S.cont===c&&(c==='none'||S.mode===m))?'on':'';b.innerHTML=svg(cur,{cont:c,mode:m,size:44})+l;b.onclick=()=>{S.cont=c;S.mode=m;sync();update()};$('#dcont').append(b)});
  $('#dcodeview').value=exportSvg()})}
function exportSvg(){const o=opts();return svg(cur,{...o})}
function openDetail(n){cur=n;$('#detail').hidden=false;renderDetail()}
const toast=m=>{const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(toast.t);toast.t=setTimeout(()=>t.classList.remove('on'),1800)};
const dl=(name,blob)=>{const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000)};
const clip=async t=>{try{await navigator.clipboard.writeText(t)}catch{const x=document.createElement('textarea');x.value=t;document.body.append(x);x.select();document.execCommand('copy');x.remove()}toast('Copiado!')};
function sc(){const o=opts();return `[ico name="${cur}" style="${S.fam}" size="${S.size}" color="${S.color}"${S.cont!=='none'?` container="${S.cont}" mode="${S.mode}" bg="${S.bg}"`:''}${o.title?` title="${o.title}"`:''}]`}
// ---------- controles ----------
function buildSeg(){const s=$('#famseg');s.innerHTML='';FAMS.forEach(([k,l])=>{const b=document.createElement('button');b.textContent=l;b.setAttribute('role','radio');b.setAttribute('aria-checked',S.fam===k);b.onclick=()=>{S.fam=k;buildSeg();update()};s.append(b)})}
function sync(){['color','size','cont','bg','finish','stage'].forEach(k=>$('#'+k).value=S[k]);$('#contmode').value=S.mode;$('#sizeo').textContent=S.size;$('#q').value=S.q}
['color','size','cont','bg','finish','stage'].forEach(k=>$('#'+k).addEventListener('input',e=>{S[k]=e.target.value;if(k==='size')$('#sizeo').textContent=S.size;rerender()}));
$('#contmode').oninput=e=>{S.mode=e.target.value;rerender()};
function rerender(){save();$('#grid').className='grid stage-'+S.stage;document.querySelectorAll('.card').forEach((c,idx)=>{const i=list[idx];if(i)c.querySelector('.ico').innerHTML=svg(i.n)});if(cur&&!$('#detail').hidden)renderDetail()}
$('#q').addEventListener('input',e=>{S.q=e.target.value;update()});
$('#more').onclick=drawMore;
$('#dclose').onclick=()=>$('#detail').hidden=true;
document.addEventListener('keydown',e=>{if(e.key==='Escape')$('#detail').hidden=true;if(e.key==='/'&&document.activeElement.tagName!=='INPUT'){e.preventDefault();$('#q').focus()}});
$('#dcopy').onclick=()=>clip(exportSvg());
$('#ddlsvg').onclick=()=>dl(`${cur}-${S.fam}.svg`,new Blob([svg(cur,{...opts(),cur:false})],{type:'image/svg+xml'}));
$('#ddlpng').onclick=()=>{const px=+$('#pngsize').value;const s=svg(cur,{...opts(),cur:false,size:px});const im=new Image();im.onload=()=>{const c=document.createElement('canvas');c.width=c.height=px;c.getContext('2d').drawImage(im,0,0,px,px);c.toBlob(b=>dl(`${cur}-${S.fam}-${px}.png`,b))};im.src='data:image/svg+xml;charset=utf-8,'+encodeURIComponent(s)};
$('#dfav').onclick=()=>toggleFav(cur);
$('#dcode').onclick=()=>clip(sc());
$('#dins').onclick=()=>{const payload={source:'icon-library',type:'insert',name:cur,family:S.fam,svg:svg(cur,{...opts(),cur:false}),shortcode:sc(),options:{...S,fav:0,cols:0}};
 (window.parent!==window?window.parent:window.opener||window).postMessage(payload,'*');window.dispatchEvent(new CustomEvent('icon-insert',{detail:payload}));
 if(window.parent===window&&!window.opener)clip(sc());else toast('Enviado ao editor')};
['atitle','cur'].forEach(id=>$('#'+id).addEventListener('input',()=>{if(cur)renderDetail()}));
$('#newcol').onsubmit=e=>{e.preventDefault();const v=$('#newcolname').value.trim();if(v&&!S.cols[v]){S.cols[v]=[];$('#newcolname').value='';save();renderNav();toast('Coleção criada')}};
$('#addto').onchange=e=>{const v=e.target.value;if(!v)return;const arr=[...sel];if(v==='__fav')arr.forEach(n=>!S.fav.includes(n)&&S.fav.push(n));else arr.forEach(n=>!S.cols[v].includes(n)&&S.cols[v].push(n));save();toast(`${arr.length} ícone(s) adicionados`);e.target.value='';renderNav()};
$('#selclear').onclick=()=>{sel.clear();$('#selbar').hidden=true;refreshCards()};
const selSvgs=()=>new Promise(r=>need([S.fam],()=>r([...sel].map(n=>[n,svg(n,{cur:true})]))));
$('#selcopy').onclick=async()=>clip((await selSvgs()).map(x=>x[1]).join('\n'));
$('#selsprite').onclick=async()=>{const s=(await selSvgs()).map(([n,x])=>x.replace('<svg xmlns="http://www.w3.org/2000/svg"',`<symbol id="ico-${n}"`).replace(/ width="\d+" height="\d+"/,'').replace(/<\/svg>$/,'</symbol>').replace(/ aria-hidden="true"/,''));dl('icones-sprite.svg',new Blob([`<svg xmlns="http://www.w3.org/2000/svg" style="display:none">${s.join('')}</svg>`],{type:'image/svg+xml'}))};
if(new URLSearchParams(location.search).get('embed'))document.body.classList.add('embed');
window.IconLibrary={svg,state:S,onInsert:fn=>window.addEventListener('icon-insert',e=>fn(e.detail))};
$('#count').textContent=`${D.icons.length} ícones · 6 estilos · ${D.cats.length} categorias`;
buildSeg();sync();renderNav();update();
})();
