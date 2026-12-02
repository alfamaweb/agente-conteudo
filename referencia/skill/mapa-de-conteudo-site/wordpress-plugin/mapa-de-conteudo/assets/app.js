const $=s=>document.querySelector(s);
const isWP=()=>ADAPTER.mode==="wp";
const el=(t,c,h)=>{const e=document.createElement(t); if(c) e.className=c; if(h!=null) e.innerHTML=h; return e;};
const esc=s=>String(s).replace(/[&<>"]/g,m=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[m]));
const KIND={I:"Imagem",T:"Texto",B:"Botão",C:"Ícone",L:"Dado",A:"Automático"};
const slug=s=>String(s).normalize("NFD").replace(/[̀-ͯ]/g,"").toLowerCase().replace(/[^a-z0-9]+/g,"-").replace(/^-+|-+$/g,"").slice(0,28).replace(/-+$/,"");

/* ---------- Quantidade, medidas e chaves ---------- */
function qtyInfo(q){
  const s=String(q).toLowerCase(), m=s.match(/\d+/), n=m?parseInt(m[0],10):1;
  const flex=(/\bpor\b|quant|at[eé]\s/.test(s)) && !/escolhid/.test(s);
  const upto=/at[eé]\s*\d+/.test(s)?n:null;
  return {flex, max: flex?(upto||Infinity):n, init: flex?1:n};
}
function parseDims(str){const m=String(str||"").match(/(\d+)\s*[×x]\s*(\d+)/); return m?{w:+m[1],h:+m[2]}:null;}
const fkey=(p,si,fi)=>`${p.id}.${si+1}.${fi+1}`;
const ikey=(p,si,fi,i)=>`${fkey(p,si,fi)}.${i+1}`;

/* ---------- Estado em memória; a persistência é do ADAPTER (arquivo local ou WordPress) ---------- */
let S={v:{},c:{},l:{}}; const FILES={};
function count(p,si,fi,f){const k=fkey(p,si,fi), q=qtyInfo(f.q); let n=S.c[k]; if(!n) n=q.init; return Math.max(q.flex?1:q.init,Math.min(n,q.max));}

/* ---------- Validação ---------- */
const RE={url:/^https?:\/\/[^\s.]+\.[^\s]{2,}$/i, mail:/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/, tel:/^\(\d{2}\)\s?\d{4,5}-\d{4}$/, date:/^\d{2}\/\d{2}\/\d{4}$/};
function kindOfL(f){const d=(f.n+" "+f.desc).toLowerCase(); if(/\(00\) 0000-0000/.test(f.desc)) return "tel"; if(/e-mail válido|endereço de e-mail/.test(d)) return "mail"; if(/00\/00\/0000/.test(f.desc)) return "date"; if(f.lk&&f.lk.t==="ext") return "url"; if(/\burl\b|youtube/i.test(f.desc)) return "url"; return "txt";}
const LMSG={tel:"use o formato (00) 0000-0000",mail:"informe um e-mail válido",date:"use o formato 00/00/0000",url:"informe o endereço completo, começando com https://"};
function lenStatus(txt,min,max){const n=(txt||"").trim().length; if(!n) return {st:"empty",n}; if(n<min||n>max) return {st:"warn",n,msg:`${n} caracteres: use de ${min} a ${max}`}; return {st:"ok",n};}
function fileState(k,slot){return FILES[k+"|"+slot];}
function slotsOf(f){
  if(f.k!=="I"&&f.k!=="C") return [];
  const m=String(f.m||"").toLowerCase();
  if(/n[ãa]o aparece/.test(m)) return [{id:"c",lbl:"Arquivo",dims:parseDims(f.d)}];
  if(/mesmo/.test(m)||!parseDims(f.m)) return [{id:"c",lbl:"Arquivo (computador e celular)",dims:parseDims(f.d)}];
  return [{id:"c",lbl:"Para o computador",dims:parseDims(f.d)},{id:"m",lbl:"Para o celular",dims:parseDims(f.m)}];
}
function itemStatus(p,si,fi,f,i){
  const k=ikey(p,si,fi,i), v=S.v[k]||{};
  if(f.k==="T"){const r=lenStatus(v.t,f.min,f.max); return {st:r.st,msg:r.msg};}
  if(f.k==="B"){const r=lenStatus(v.t,f.min,f.max), u=(v.u||"").trim();
    const isInt=f.lk&&f.lk.t==="int"; const linkOk=isInt?u.length>0:RE.url.test(u);
    if(r.st==="empty"&&!u) return {st:"empty"};
    if(r.st==="ok"&&linkOk) return {st:"ok"};
    return {st:"warn",msg:r.st!=="ok"?(r.msg||"falta o texto do botão"):(isInt?"informe a página de destino":LMSG.url)};}
  if(f.k==="L"){const t=(v.t||"").trim(); if(!t) return {st:"empty"}; const kd=kindOfL(f); if(kd==="txt") return {st:"ok"}; return RE[kd].test(t)?{st:"ok"}:{st:"warn",msg:LMSG[kd]};}
  if(f.k==="I"||f.k==="C"){const sl=slotsOf(f); let have=0,bad=0; sl.forEach(s=>{const x=fileState(k,s.id); if(x){have++; if(x.st==="warn") bad++;}});
    if(!have) return {st:"empty"}; if(have<sl.length||bad) return {st:"warn",msg:have<sl.length?"falta enviar o outro arquivo":"revise o arquivo"}; return {st:"ok"};}
  return {st:"ok"};
}
function fieldItems(p,si,fi,f){const n=count(p,si,fi,f), out=[]; const later=!!S.l[fkey(p,si,fi)]; for(let i=0;i<n;i++) out.push(later?{st:"later"}:itemStatus(p,si,fi,f,i)); return out;}
function pageStats(p){let t=0,ok=0,warn=0,later=0; p.secoes.forEach((s,si)=>s.campos.forEach((f,fi)=>{if(f.k==="A")return; fieldItems(p,si,fi,f).forEach(x=>{if(x.st==="later"){later++;return;} t++; if(x.st==="ok")ok++; if(x.st==="warn")warn++;});})); return {t,ok,warn,later};}
function allStats(){let t=0,ok=0,warn=0,later=0; PAGES.forEach(p=>{const s=pageStats(p); t+=s.t; ok+=s.ok; warn+=s.warn; later+=s.later;}); return {t,ok,warn,later};}
/* ---------- Trava de etapas: só avança quem preencheu tudo (ou marcou "enviar depois") ---------- */
let BLOCK="";
function pagePending(p){ const out=[]; p.secoes.forEach((s,si)=>s.campos.forEach((f,fi)=>{ if(f.k==="A") return; const its=fieldItems(p,si,fi,f); const bad=its.filter(x=>x.st!=="ok"&&x.st!=="later"); if(bad.length) out.push({si,fi,f,s,n:bad.length,warn:bad.some(x=>x.st==="warn")}); })); return out; }
function firstOpenPage(upTo){ for(let i=0;i<upTo;i++){ const pd=pagePending(PAGES[i]); if(pd.length) return {p:PAGES[i],pd}; } return null; }
function gateFor(id){ if(id==="inicio") return null; const idx=id==="enviar"?PAGES.length:PAGES.findIndex(p=>p.id===id); return idx<=0?null:firstOpenPage(idx); }
function pendText(pd){ const n=pd.reduce((a,x)=>a+x.n,0); return n===1?"1 item":n+" itens"; }
function goPending(p,pd){ const x=pd[0]; const c=document.querySelector(`#main .field[data-f="${x.si}-${x.fi}"]`); if(c){ c.scrollIntoView({block:"center"}); c.classList.add("pendhl"); setTimeout(()=>c.classList.remove("pendhl"),2500); } }
function lines2(max){const n=Math.max(1,Math.ceil(max/55)); return n===1?"cerca de 1 linha":`até cerca de ${n} linhas`;}
function instr(f){
  if(f.k==="T") return `Escreva o texto com <strong>de ${f.min} a ${f.max} caracteres</strong> (${lines2(f.max)}).`;
  if(f.k==="B") return `Escreva o texto do botão (<strong>de ${f.min} a ${f.max} caracteres</strong>) e diga para onde ele leva.`;
  if(f.k==="I") return `Escolha o arquivo da imagem. Ele precisa estar em <strong>WebP</strong> e no <strong>tamanho pedido</strong> abaixo.`;
  if(f.k==="C") return `Escolha o arquivo do ícone, em <strong>SVG</strong> ou <strong>PNG com fundo transparente</strong>, no tamanho pedido abaixo.`;
  if(f.k==="L") return `Preencha com a informação pedida abaixo.`;
  return "";
}

/* ---------- Arquivos de imagem ---------- */
function stdName(p,si,fi,f,i,slot,file){
  const ext=((file.name.match(/\.([a-z0-9]+)$/i)||[])[1]||"webp").toLowerCase();
  const suf=slot==="m"?"celular":(slotsOf(f).length>1?"computador":"unico");
  return `${p.id}-${slug(p.secoes[si].nome)}-${slug(f.n)}-${i+1}-${suf}.${ext}`;
}
async function inspect(file){
  if(/\.svg$/i.test(file.name)||file.type==="image/svg+xml") return {w:0,h:0,svg:true};
  try{const bm=await createImageBitmap(file); const r={w:bm.width,h:bm.height}; bm.close&&bm.close(); return r;}catch(e){return null;}
}
function judge(f,slotDims,file,info){
  const msgs=[]; const name=file.name.toLowerCase(), kb=file.size/1024;
  if(f.k==="I"){
    if(!(/\.webp$/.test(name)||file.type==="image/webp")) msgs.push("o formato precisa ser WebP");
    const lim=(slotDims&&slotDims.w>=2000)?500:300; if(kb>lim) msgs.push(`peso ${Math.round(kb)} KB; o máximo é ${lim} KB`);
    if(!info) msgs.push("não foi possível ler a imagem"); else if(slotDims&&(info.w!==slotDims.w||info.h!==slotDims.h)) msgs.push(`tamanho ${info.w} × ${info.h} px; o pedido é ${slotDims.w} × ${slotDims.h} px`);
  } else {
    const svg=/\.svg$/.test(name)||file.type==="image/svg+xml", png=/\.png$/.test(name)||file.type==="image/png";
    const mul=f.x?1:2;
    if(f.png&&!png) msgs.push("envie em PNG");
    else if(!svg&&!png) msgs.push("envie em SVG ou PNG com fundo transparente");
    else if(png&&info&&slotDims&&(info.w!==slotDims.w*mul||info.h!==slotDims.h*mul)) msgs.push(mul===1?`PNG de ${info.w} × ${info.h} px; o pedido é ${slotDims.w} × ${slotDims.h} px`:`PNG de ${info.w} × ${info.h} px; o pedido é ${slotDims.w*2} × ${slotDims.h*2} px (dobro de ${slotDims.w} × ${slotDims.h})`);
  }
  return msgs;
}

/* ---------- Telas ---------- */
let cur="inicio";
function shotEl(p,s){
  const x=s.x||0, w=s.w||p.W, y=s.y, h=s.h;
  const box=el("div","shotbox"), d=el("div","shot");
  d.setAttribute("role","img"); d.setAttribute("aria-label","Trecho do site: "+s.nome);
  d.style.aspectRatio=`${w} / ${h}`; d.style.backgroundImage=`url("${IMG[p.img]}")`; d.style.backgroundSize=`${p.W/w*100}% auto`;
  const px=p.W===w?0:Math.max(0,Math.min(100,x/(p.W-w)*100)), py=p.H===h?0:Math.max(0,Math.min(100,y/(p.H-h)*100));
  d.style.backgroundPosition=`${px}% ${py}%`; box.append(d); return box;
}
function linkHtml(lk){ if(!lk) return "endereço (URL) de destino"; return `<span class="chip ${lk.t}">${lk.t==="int"?"Interno":"Externo"}</span> ${lk.t==="int"?"abre uma página do próprio site: ":"abre outro site: "}${esc(lk.d)}`; }
function specLines(f){
  const li=(a,b)=>`<li><span>${a}</span><strong>${b}</strong></li>`; let o="";
  if(f.k==="T") o+=li("Tamanho",`de ${f.min} a ${f.max} caracteres`)+li("Quantidade",esc(f.q));
  if(f.k==="B") o+=li("Texto do botão",`de ${f.min} a ${f.max} caracteres`)+li("Link",linkHtml(f.lk))+li("Quantidade",esc(f.q));
  if(f.k==="I"||f.k==="C") o+=li("Quantidade",esc(f.q))+li("Tamanho no computador",esc(f.d))+li("Tamanho no celular",esc(f.m))+li("Formato",esc(f.f));
  if(f.k==="L") o+=li("Quantidade",esc(f.q))+li("O que enviar",esc(f.desc))+(f.lk?li("Tipo de link",linkHtml(f.lk)):"");
  if(f.k==="A") o+=li("Como funciona",esc(f.desc));
  return o;
}
function setCounter(c,r){c.textContent=r.st==="empty"?"0 caracteres":(r.msg||`${r.n} caracteres`); c.className="counter "+(r.st==="ok"?"ok":(r.st==="warn"?"warn":""));}
function refreshField(card,p,si,fi,f){
  const sts=fieldItems(p,si,fi,f); const ok=sts.filter(x=>x.st==="ok").length, wn=sts.some(x=>x.st==="warn");
const lt=!!S.l[fkey(p,si,fi)]; card.classList.toggle("lateon",lt);
  card.classList.toggle("ok",!lt&&ok===sts.length&&sts.length>0); card.classList.toggle("warn",!lt&&wn);
  card.querySelector(".st").textContent=lt?"Enviar depois":(wn?"Revisar":(ok===sts.length?"Pronto":`${ok}/${sts.length}`));
  sts.forEach((x,i)=>{const it=card.querySelector(`[data-i="${i}"]`); if(it){it.classList.toggle("good",x.st==="ok"); it.classList.toggle("bad",x.st==="warn");}});
  updSummary();
}
function textItem(p,si,fi,f,i,card){
  const k=ikey(p,si,fi,i), v=S.v[k]||(S.v[k]={}); const d=el("div","item"); d.dataset.i=i;
  const n=count(p,si,fi,f); if(n>1||qtyInfo(f.q).flex) d.append(el("div","ih",`Item ${i+1}`+(qtyInfo(f.q).flex?"":` de ${n}`)));
  const mk=(prop,max,ph)=>{const long=(prop==="t")&&max>70; const inp=el(long?"textarea":"input","inp"); if(!long) inp.type="text"; inp.value=v[prop]||""; inp.placeholder=ph||""; inp.id=k+"."+prop; return inp;};
  if(f.k==="T"){ d.append(el("label","lb","Seu texto")); d.lastChild.htmlFor=k+".t"; const inp=mk("t",f.max,f.ex?("Ex.: "+f.ex):""); const c=el("div","counter");
    inp.addEventListener("input",()=>{v.t=inp.value; ADAPTER.setValue(k,v); setCounter(c,lenStatus(v.t,f.min,f.max)); refreshField(card,p,si,fi,f);});
    d.append(inp,c); setCounter(c,lenStatus(v.t,f.min,f.max));
  }
  if(f.k==="B"){ d.append(el("label","lb","Texto do botão")); d.lastChild.htmlFor=k+".t"; const inp=mk("t",0,f.ex?("Ex.: "+f.ex):""); const c=el("div","counter");
    inp.addEventListener("input",()=>{v.t=inp.value; ADAPTER.setValue(k,v); setCounter(c,lenStatus(v.t,f.min,f.max)); refreshField(card,p,si,fi,f);});
    d.append(inp,c); setCounter(c,lenStatus(v.t,f.min,f.max));
    const isInt=f.lk&&f.lk.t==="int"; d.append(el("label","lb",isInt?"Página do site para onde o botão leva":"Endereço do link (https://…)")); d.lastChild.htmlFor=k+".u";
    const u=mk("u",0,isInt?"Ex.: nome da página":"https://"); if(!isInt) u.type="url";
    if(isInt){u.setAttribute("list","pgs");}
    u.addEventListener("input",()=>{v.u=u.value; ADAPTER.setValue(k,v); refreshField(card,p,si,fi,f);}); d.append(u);
  }
  if(f.k==="L"){ const kd=kindOfL(f); d.append(el("label","lb",f.desc)); d.lastChild.htmlFor=k+".t"; const inp=mk("t",0,f.ex?("Ex.: "+f.ex):""); if(kd==="mail")inp.type="email"; if(kd==="url")inp.type="url"; if(kd==="tel")inp.type="tel";
    const c=el("div","counter"); const upd=()=>{const t=(v.t||"").trim(); if(!t||kd==="txt"){c.textContent="";c.className="counter";} else if(RE[kd].test(t)){c.textContent="formato correto";c.className="counter ok";} else {c.textContent=LMSG[kd];c.className="counter warn";}};
    inp.addEventListener("input",()=>{v.t=inp.value; ADAPTER.setValue(k,v); upd(); refreshField(card,p,si,fi,f);}); d.append(inp,c); upd();
  }
  return d;
}
function fileItem(p,si,fi,f,i,card){
  const k=ikey(p,si,fi,i); const d=el("div","item"); d.dataset.i=i; const n=count(p,si,fi,f);
  if(n>1||qtyInfo(f.q).flex) d.append(el("div","ih",`Item ${i+1}`+(qtyInfo(f.q).flex?"":` de ${n}`)));
  const wrap=el("div","slots"); d.append(wrap);
  slotsOf(f).forEach(s=>{
    const sl=el("div","slot"); const id=k+"|"+s.id; const req=s.dims?`${s.dims.w} × ${s.dims.h} px`+(f.k==="C"?" (em PNG, o dobro)":""):"";
    sl.innerHTML=`<div class="lbl">${esc(s.lbl)}</div><div class="req">Pedido: ${esc(req)} · ${f.k==="I"?"WebP":"SVG ou PNG transparente"}</div>`;
    const inp=el("input"); inp.type="file"; inp.accept=f.k==="I"?"image/webp,.webp":"image/svg+xml,image/png,.svg,.png"; inp.setAttribute("aria-label",`${f.n}, ${s.lbl}`);
    const out=el("div"); const rm=el("button","btn","Remover"); rm.type="button"; rm.hidden=true; rm.style.marginTop="6px";
    sl.append(inp,out,rm);
    const draw=()=>{const x=FILES[id]; out.innerHTML=""; sl.className="slot"+(x?(x.st==="ok"?" good":" bad"):""); rm.hidden=!x;
      if(x){ if(x.url){const im=el("img","pv"); im.src=x.url; im.alt="Prévia de "+x.name; out.append(im);} out.append(el("div","msg "+(x.st==="ok"?"ok":"warn"),esc(x.name)+" · "+(x.st==="ok"?"dentro do pedido":esc(x.msgs.join("; "))))); }
      refreshField(card,p,si,fi,f);};
    inp.addEventListener("change",async()=>{const file=inp.files[0]; if(!file) return; const info=await inspect(file); const msgs=judge(f,s.dims,file,info);
      out.innerHTML='<div class="msg">Enviando…</div>'; inp.disabled=true;
      try{ const rec=await ADAPTER.putFile(id,file,{info,msgs,std:stdName(p,si,fi,f,i,s.id,file),slot:s.id}); if(FILES[id]&&FILES[id].url&&FILES[id].blob) URL.revokeObjectURL(FILES[id].url); FILES[id]=rec; }
      catch(e){ out.innerHTML='<div class="msg warn">Não foi possível enviar o arquivo. Tente de novo.</div>'; inp.disabled=false; inp.value=""; return; }
      inp.disabled=false; inp.value=""; draw();});
    rm.addEventListener("click",()=>{if(FILES[id]&&FILES[id].blob&&FILES[id].url) URL.revokeObjectURL(FILES[id].url); delete FILES[id]; ADAPTER.delFile(id); draw();});
    wrap.append(sl); draw();
  });
  return d;
}
function fieldEl(p,si,fi,f){
  const card=el("div","field t-"+f.k); card.dataset.f=si+"-"+fi;
  card.innerHTML=`<div class="name"><span class="pill">${KIND[f.k]}</span><span>${esc(f.n)}</span><span class="st"></span></div>`+(f.k==="A"?"":`<div class="do">${instr(f)}</div>`)+`<ul class="spec">${specLines(f)}</ul>`+(f.tip?`<div class="tip">${esc(f.tip)}</div>`:"");
  if(f.k==="A"){card.querySelector(".st").remove(); return card;}
  const lat=el("label","laterbox"); const cbx=el("input"); cbx.type="checkbox"; cbx.checked=!!S.l[fkey(p,si,fi)]; lat.append(cbx,document.createTextNode(" Ainda não tenho este item (vou enviar depois)"));
  cbx.addEventListener("change",()=>{ if(cbx.checked) S.l[fkey(p,si,fi)]=true; else delete S.l[fkey(p,si,fi)]; ADAPTER.setLater(fkey(p,si,fi),cbx.checked); refreshField(card,p,si,fi,f);});
  card.append(lat);
  const items=el("div","items"); card.append(items);
  const draw=()=>{items.innerHTML=""; const n=count(p,si,fi,f); for(let i=0;i<n;i++) items.append((f.k==="I"||f.k==="C")?fileItem(p,si,fi,f,i,card):textItem(p,si,fi,f,i,card));
    const q=qtyInfo(f.q); const old=card.querySelector(".add"); if(old) old.remove();
    if(q.flex){const ad=el("div","add"); const plus=el("button","btn","+ Adicionar outro"); plus.type="button"; const minus=el("button","btn","Remover o último"); minus.type="button"; minus.disabled=n<=1; plus.disabled=n>=q.max;
      plus.addEventListener("click",()=>{S.c[fkey(p,si,fi)]=n+1; ADAPTER.setCount(fkey(p,si,fi),n+1); draw();}); minus.addEventListener("click",()=>{const k=ikey(p,si,fi,n-1); delete S.v[k]; ADAPTER.delValue(k); ["c","m"].forEach(sid=>{const id=k+"|"+sid; if(FILES[id]){delete FILES[id]; ADAPTER.delFile(id);}}); S.c[fkey(p,si,fi)]=n-1; ADAPTER.setCount(fkey(p,si,fi),n-1); draw();});
      ad.append(plus,minus); card.append(ad);}
    refreshField(card,p,si,fi,f);};
  draw(); return card;
}
function renderIntro(){
  const m=$("#main"); m.innerHTML="";
  const box=el("section","intro");
  box.innerHTML=`
  <h3>Em 3 passos</h3>
  <div class="steps">
    <div class="step"><b class="n">1</b><p><strong>Comece pela primeira página</strong> e siga a ordem da barra acima. Cada página tem várias seções, uma abaixo da outra. Para abrir a página seguinte, termine a atual: preencha tudo ou marque <em>Ainda não tenho este item</em> no que ficar para depois.</p></div>
    <div class="step"><b class="n">2</b><p><strong>Preencha cada campo.</strong> À esquerda você vê o pedaço do site que será preenchido. À direita está o que escrever ou enviar, com a instrução em cada campo.</p></div>
    <div class="step"><b class="n">3</b><p>${isWP()?`<strong>Finalize</strong> na aba <a href="#enviar" data-go="enviar">Enviar para a equipe</a>. O que você preenche é <strong>salvo automaticamente</strong> e a equipe já consegue ver.${CFG.prazo?` Prazo: <strong>${esc(CFG.prazo)}</strong>.`:""}`:`<strong>Baixe o pacote</strong> no botão azul no alto da página e <strong>envie o arquivo ZIP para ${esc(CFG.equipe)}</strong>${CFG.email?` (${esc(CFG.email)})`:""}. A aba <a href="#enviar" data-go="enviar">Enviar para a equipe</a> mostra o passo a passo.${CFG.prazo?` Prazo: <strong>${esc(CFG.prazo)}</strong>.`:""}`}</p></div>
  </div>
  <h3>O que significam as cores</h3>
  <ul>
    <li><strong style="color:var(--ok)">Verde:</strong> está certo, pode seguir.</li>
    <li><strong style="color:var(--warn)">Vermelho:</strong> falta algo ou passou do limite. A página explica o que ajustar.</li>
    <li><strong>Não tem o item agora?</strong> Marque “Ainda não tenho este item” e siga em frente. A equipe verá que ficou para depois.</li>
    <li><strong>Não precisa terminar de uma vez.</strong> O que você preenche fica salvo neste computador. Volte quando quiser.</li>
  </ul>
  <h3>O que você vai enviar</h3>
  <div class="grid2">
    <div class="mini"><b>Textos</b>Escreva dentro dos limites de caracteres. Os espaços contam. Como referência, 100 caracteres ocupam cerca de 2 linhas.</div>
    <div class="mini"><b>Imagens</b>Envie em WebP, com o tamanho exato indicado. Quando houver duas medidas, envie dois arquivos: um para computador e outro para celular.</div>
    <div class="mini"><b>Ícones</b>Envie em SVG (o melhor) ou em PNG com fundo transparente, no tamanho indicado.</div>
    <div class="mini"><b>Links</b>Cada botão tem uma marca: <span class="chip int">Interno</span> abre outra página do próprio site (diga qual) e <span class="chip ext">Externo</span> abre outro site (envie o endereço completo, começando com https://).</div>
  </div>
  <h3>Para não errar</h3>
  <ol>
    <li><strong>Não passe do máximo nem fique abaixo do mínimo.</strong> Texto grande demais quebra o desenho. Texto curto demais deixa o bloco vazio.</li>
    <li><strong>Respeite os tamanhos das imagens.</strong> Os valores já estão no dobro do tamanho mostrado no site, para a foto ficar nítida em telas de alta qualidade.</li>
    <li><strong>Não coloque texto dentro das imagens.</strong> Títulos e botões são escritos pelo site, por cima da foto.</li>
    <li><strong>Deixe o assunto principal no centro da foto.</strong> As pontas podem ser cortadas em telas diferentes.</li>
    <li><strong>Peso dos arquivos:</strong> até 300 KB por imagem (500 KB nas imagens de topo). Cor em sRGB.</li>
    <li><strong>Quando estiver escrito “mesmo arquivo”,</strong> envie uma imagem só.</li>
  </ol>
  <h3>O que vem no pacote</h3>
  <ul>
    <li><code>respostas.csv</code>: uma planilha com uma linha por campo (página, seção, campo, texto, link, nome do arquivo e situação). Serve para cadastrar o conteúdo no WordPress.</li>
    <li><code>respostas.json</code>: o mesmo conteúdo em formato de dados. Você pode carregá-lo de volta aqui para continuar depois.</li>
    <li><code>imagens/</code>: as imagens e ícones já renomeados no padrão <code>pagina-secao-campo-numero-computador.webp</code>.</li>
  </ul>
  <h3>Glossário</h3>
  <div class="tblwrap"><table class="rule"><tbody>
    <tr><th>Palavra curta acima do título</th><td>Rótulo pequeno que aparece em cima de um título, como “PARA EMPRESA”.</td></tr>
    <tr><th>Card</th><td>Bloco com imagem, título e texto, repetido em uma lista.</td></tr>
    <tr><th>Painel</th><td>Cada faixa vertical de um banner.</td></tr>
    <tr><th>Chamada no fim da página</th><td>Faixa com título, frase curta e botão, que convida o visitante a falar com a empresa.</td></tr>
    <tr><th>Quantos precisar</th><td>Item que você pode repetir quantas vezes quiser; use “+ Adicionar outro”.</td></tr>
    <tr><th>Automático</th><td>O site preenche sozinho. Não precisa enviar nada.</td></tr>
  </tbody></table></div>`;
  m.append(box);
  box.querySelectorAll("[data-go]").forEach(a=>a.addEventListener("click",e=>{e.preventDefault(); select(a.dataset.go);}));
}
function waLink(){const d=String(CFG.whatsapp||"").replace(/\D/g,""); if(!d) return ""; return `https://wa.me/${d}?text=${encodeURIComponent("Olá! Estou enviando o mapa de conteúdo preenchido ("+SITE+").")}`;}
function mailLink(){if(!CFG.email) return ""; return `mailto:${CFG.email}?subject=${encodeURIComponent(CFG.assunto||("Mapa de Conteúdo "+SITE+" preenchido"))}&body=${encodeURIComponent("Olá! Segue em anexo o pacote do mapa de conteúdo preenchido.")}`;}
function renderSend(){
  const m=$("#main"); m.innerHTML=""; const a=allStats();
  const box=el("section","intro sendbox"); m.append(box);
  box.append(el("h2","page","Enviar para a equipe"));
  box.append(el("p","lead",`Terminou, ou quer enviar o que já preencheu? É rápido: são dois passos.${CFG.prazo?` Prazo combinado: <strong>${esc(CFG.prazo)}</strong>.`:""}`));
  const st=el("div",null,`<strong>Situação:</strong> ${a.ok} de ${a.t} campos prontos · ${a.warn} para revisar · ${a.later} para enviar depois.`); box.append(st);
  const pend=PAGES.map(p=>({p,s:pageStats(p)})).filter(x=>x.s.warn>0||x.s.ok<x.s.t);
  if(pend.length){ box.append(el("h3",null,"O que ainda falta")); pend.forEach(({p,s})=>{const r=el("div","pg"); r.append(el("span","t",`<strong>${esc(p.nome)}</strong>: ${s.ok} de ${s.t} prontos${s.warn?`, <span style="color:var(--warn)">${s.warn} para revisar</span>`:""}${s.later?`, ${s.later} para depois`:""}`)); const b=el("button","btn","Abrir"); b.type="button"; b.addEventListener("click",()=>select(p.id)); r.append(b); box.append(r);}); box.append(el("p",null,"Você pode enviar mesmo com itens faltando: o que ficou em branco aparece na planilha como “vazio”, e depois você completa e envia de novo.")); }
  else box.append(el("p",null,"<strong>Tudo certo!</strong> Todos os campos estão preenchidos."));
  if(isWP()){ renderSendWP(box); return; }
  box.append(el("h3",null,"Passo 1: baixe o pacote"));
  const b1=el("button","btn primary big","Baixar pacote (ZIP)"); b1.type="button"; b1.addEventListener("click",exportZip); box.append(b1);
  box.append(el("p",null,"O arquivo é salvo no seu computador (pasta Downloads). Ele leva suas respostas, a planilha e as imagens."));
  box.append(el("h3",null,`Passo 2: envie o arquivo para ${esc(CFG.equipe)}`));
  const row=el("div","mail");
  if(CFG.email){ row.append(el("code",null,esc(CFG.email))); const cp=el("button","btn","Copiar e-mail"); cp.type="button"; cp.addEventListener("click",async()=>{try{await navigator.clipboard.writeText(CFG.email); toast("E-mail copiado.");}catch(e){toast("Não foi possível copiar. Selecione o endereço e copie.");}}); row.append(cp); const ml=el("a","btn","Abrir e-mail"); ml.href=mailLink(); ml.target="_blank"; ml.rel="noopener"; row.append(ml); }
  const wl=waLink(); if(wl){ const w=el("a","btn","Enviar pelo WhatsApp"); w.href=wl; w.target="_blank"; w.rel="noopener"; row.append(w); }
  if(!CFG.email&&!wl) row.append(el("span",null,"Envie o arquivo pelo mesmo canal em que você recebeu este mapa (e-mail, WhatsApp ou Drive)."));
  box.append(row);
  box.append(el("p",null,"<strong>Lembrete:</strong> o e-mail ou a conversa abre <em>sem o arquivo</em>. Anexe o ZIP que você acabou de baixar."));
}
function renderSendWP(box){
  box.append(el("h3",null,"Passo 1: finalize"));
  const fin=el("button","btn primary big","Finalizar e avisar a equipe"); fin.type="button";
  const msg=el("p",null,ADAPTER.enviado&&ADAPTER.enviado()?"<strong>Você já finalizou.</strong> Se mudar algo, finalize de novo para avisar a equipe.":"Ao finalizar, "+esc(CFG.equipe)+" recebe um aviso. Você ainda pode voltar e ajustar depois.");
  fin.addEventListener("click",async()=>{fin.disabled=true; try{const ok=await ADAPTER.submit(); toast(ok?"Pronto! A equipe foi avisada.":"Não foi possível avisar a equipe agora. Tente de novo."); if(ok) msg.innerHTML="<strong>Pronto! A equipe foi avisada.</strong>";}catch(e){toast("Não foi possível avisar a equipe agora. Tente de novo.");} fin.disabled=false;});
  box.append(fin,msg);
  box.append(el("h3",null,"Quer uma cópia?"));
  const b1=el("button","btn","Baixar cópia (ZIP)"); b1.type="button"; b1.addEventListener("click",exportZip); box.append(b1);
  box.append(el("p",null,"A cópia leva suas respostas, a planilha e as imagens. É opcional: o que você preencheu já está salvo no site."));
}
function renderPage(p){
  const m=$("#main"); m.innerHTML="";
  if(BLOCK){ m.append(el("div","blockbox",BLOCK)); BLOCK=""; }
  m.append(el("h2","page",esc(p.nome)));
  m.append(el("p","lead",esc(p.lead||"Tudo o que enviar para esta página, seção por seção.")));
  const ov=el("section","overview"); const H=p.H, th=el("div","thumb");
  if(!p.crop){ const im=el("img"); im.src=IMG[p.img]; im.alt="Visão geral da página "+p.nome; th.append(im); }
  const list=el("ol","ovlist");
  p.secoes.forEach((s,i)=>{ const n=i+1;
    if(s.y!=null && !p.crop){ const mk=el("div","mk",`<b>${n}</b>`); mk.style.top=(s.y/H*100)+"%"; mk.style.height=(s.h/H*100)+"%"; if(s.x){mk.style.left=(s.x/p.W*100)+"%";mk.style.right="auto";mk.style.width=(s.w/p.W*100)+"%";} th.append(mk); }
    const cnt=s.campos.filter(c=>c.k!=="A").length; const li=el("li"); const a=el("a",null,`<b>${n}</b><span>${esc(s.nome)}</span><small>${cnt===1?"1 item":cnt+" itens"}</small>`); a.href="#s"+n; a.addEventListener("click",e=>{e.preventDefault();document.getElementById("sec-"+n).scrollIntoView({block:"start"});}); li.append(a); list.append(li);
  });
  if(p.crop){ th.append(shotEl(p,{nome:"Rodapé",x:0,w:p.W,y:p.crop[0],h:p.crop[1]-p.crop[0]})); }
  ov.append(th); ov.append(list); m.append(ov);
  p.secoes.forEach((s,si)=>{
    const row=el("section","row"); row.id="sec-"+(si+1);
    const left=el("div"); if(s.y!=null){ const sb=shotEl(p,s); sb.append(el("span","num",String(si+1))); left.append(sb); }
    const card=el("article","card"); card.append(el("header",null,`<span class="n">${si+1}</span>${esc(s.nome)}`));
    s.campos.forEach((f,fi)=>card.append(fieldEl(p,si,fi,f)));
    row.append(left,card); m.append(row);
  });
  const nx=el("section","nextbox"), pi=PAGES.indexOf(p), last=pi===PAGES.length-1;
  const info=el("p",null,""); const btn=el("button","btn primary",last?"Ir para Enviar para a equipe":"Próxima página: "+esc(PAGES[pi+1].nome)); btn.type="button";
  const refresh=()=>{ const pd=pagePending(p); info.innerHTML=pd.length?"<strong>Antes de continuar:</strong> faltam "+pendText(pd)+" nesta página. Preencha ou marque \"Ainda não tenho este item\".":"<strong>Esta página está completa.</strong>"; nx.classList.toggle("done",!pd.length); };
  refresh(); nx._refresh=refresh;
  btn.addEventListener("click",()=>{ const pd=pagePending(p); if(pd.length){ refresh(); goPending(p,pd); toast("Faltam "+pendText(pd)+" nesta página."); return; } select(last?"enviar":PAGES[pi+1].id); try{history.replaceState(null,"","#"+cur);}catch(e){} });
  nx.append(info,btn); m.append(nx);
}
function updSummary(){
  const a=allStats(); const pc=a.t?Math.round(a.ok/a.t*100):0;
  $("#pc").textContent=pc+"%"; $("#pt").textContent=`${a.ok} de ${a.t} campos`; $("#pw").textContent=(a.warn===1?"1 para revisar":`${a.warn} para revisar`)+(a.later?` · ${a.later} para enviar depois`:""); $("#pbar").style.width=pc+"%";
  PAGES.forEach(p=>{const s=pageStats(p); const c=document.querySelector(`[data-tab="${p.id}"] .cnt`); if(c) c.textContent=`${s.ok+s.later}/${s.t+s.later}`;});
  document.querySelectorAll("#tabs button").forEach(b=>{ const lk=!!gateFor(b.dataset.tab); b.classList.toggle("locked",lk); b.title=lk?"Termine as páginas anteriores para abrir esta":""; });
  const nb=document.querySelector("#main .nextbox"); if(nb&&nb._refresh) nb._refresh();
}
function select(id,keepScroll){
  const g=gateFor(id);
  if(g){ BLOCK="<strong>Ainda não dá para abrir essa etapa.</strong> Primeiro termine a página <strong>"+esc(g.p.nome)+"</strong> (faltam "+pendText(g.pd)+"). Preencha o que falta ou marque <em>Ainda não tenho este item</em>."; id=g.p.id; }
  cur=id; document.querySelectorAll("#tabs button").forEach(b=>b.setAttribute("aria-selected",String(b.dataset.tab===id)));
  if(id==="inicio") renderIntro(); else if(id==="enviar") renderSend(); else renderPage(PAGES.find(p=>p.id===id));
  updSummary(); if(!keepScroll) window.scrollTo({top:0});
}

/* ---------- Exportação ---------- */
function buildRows(){
  const out=[];
  PAGES.forEach(p=>p.secoes.forEach((s,si)=>s.campos.forEach((f,fi)=>{ if(f.k==="A") return; const n=count(p,si,fi,f);
    for(let i=0;i<n;i++){ const k=ikey(p,si,fi,i), v=S.v[k]||{}, st=itemStatus(p,si,fi,f,i), lt=!!S.l[fkey(p,si,fi)];
      const r={chave:k,pagina:p.nome,secao:s.nome,campo:f.n,tipo:KIND[f.k],item:i+1,valor:"",tipo_de_link:"",destino:"",arquivo_computador:"",arquivo_celular:"",situacao:lt?"a enviar depois":(st.st==="ok"?"ok":(st.st==="warn"?"revisar: "+(st.msg||""):"vazio"))};
      if(f.k==="T"||f.k==="L") r.valor=(v.t||"").trim();
      if(f.k==="B"){ r.valor=(v.t||"").trim(); r.tipo_de_link=f.lk?(f.lk.t==="int"?"interno":"externo"):""; r.destino=(v.u||"").trim(); }
      if(f.k==="L"&&f.lk){ r.tipo_de_link=f.lk.t==="int"?"interno":"externo"; r.destino=r.valor; }
      if(f.k==="I"||f.k==="C"){ slotsOf(f).forEach(sl=>{const x=fileState(k,sl.id); if(x){ const nm="imagens/"+x.std; if(sl.id==="m") r.arquivo_celular=nm; else r.arquivo_computador=nm; }}); }
      out.push(r); } })));
  return out;
}
const COLS=["chave","pagina","secao","campo","tipo","item","valor","tipo_de_link","destino","arquivo_computador","arquivo_celular","situacao"];
function csvText(rows){const q=s=>'"'+String(s).replace(/"/g,'""').replace(/\r?\n/g," ")+'"'; return "﻿"+COLS.join(";")+"\r\n"+rows.map(r=>COLS.map(c=>q(r[c]==null?"":r[c])).join(";")).join("\r\n");}
function jsonText(rows){return JSON.stringify({site:SITE,gerado_em:new Date().toISOString(),versao:1,respostas:S,linhas:rows},null,2);}
function toast(t){const e=$("#toast"); if(e) e.textContent=t;}
async function saveFile(name,blob){
  try{ if(window.claude&&window.claude.use){ const d=await window.claude.use("downloads"); if(d){ await d.save({filename:name,data:blob}); return true; } } }catch(e){ if(e&&e.code==="declined") return false; }
  try{ const a=document.createElement("a"); a.href=URL.createObjectURL(blob); a.download=name; document.body.append(a); a.click(); setTimeout(()=>{URL.revokeObjectURL(a.href); a.remove();},1500); return true; }catch(e){ return false; }
}
function pendNote(){const a=allStats(); return (a.warn?` Atenção: ${a.warn} ${a.warn===1?"campo precisa":"campos precisam"} de revisão.`:"")+(a.later?` ${a.later} ${a.later===1?"item ficou":"itens ficaram"} para enviar depois.`:"");}
async function exportCsv(){const rows=buildRows(); const ok=await saveFile(`mapa-${SLUG}-respostas.csv`,new Blob([csvText(rows)],{type:"text/csv"})); toast(ok?"Planilha gerada."+pendNote():"Não foi possível baixar. Use Copiar respostas.");}
async function exportZip(){
  const rows=buildRows();
  if(typeof JSZip==="undefined"){ await saveFile(`mapa-${SLUG}-respostas.json`,new Blob([jsonText(rows)],{type:"application/json"})); toast("O gerador de ZIP não carregou (sem internet?). Baixei só o arquivo de respostas; envie as imagens à parte."); return; }
  const z=new JSZip(); z.file("respostas.csv",csvText(rows)); z.file("respostas.json",jsonText(rows)); let n=0;
  for(const id of Object.keys(FILES)){const x=FILES[id]; if(!x) continue; let b=x.blob; if(!b&&x.url){try{b=await (await fetch(x.url)).blob();}catch(e){}} if(b){z.file("imagens/"+x.std,b); n++;}}
  const blob=await z.generateAsync({type:"blob"}); const ok=await saveFile(`mapa-${SLUG}-pacote.zip`,blob);
  toast(ok?`Pacote gerado com ${rows.length} linhas e ${n} arquivos.`+pendNote():"Não foi possível baixar. Use Copiar respostas.");
}
async function copyAll(){const t=csvText(buildRows()).replace("﻿",""); try{await navigator.clipboard.writeText(t); toast("Respostas copiadas. Cole em uma planilha ou em um e-mail.");}catch(e){toast("Não foi possível copiar automaticamente. Use Baixar planilha (CSV).");}}
async function loadJson(file){
  try{const d=JSON.parse(await file.text()); if(!d.respostas) throw new Error("x"); S=Object.assign({v:{},c:{},l:{}},d.respostas); ADAPTER.replaceAll(S); select(cur); toast("Respostas carregadas. As imagens não vêm no arquivo: envie-as de novo.");}catch(e){toast("Arquivo inválido. Carregue o respostas.json do pacote.");}
}

async function startApp(){
  const st=await ADAPTER.load(); S=Object.assign({v:{},c:{},l:{}},st.S||{}); Object.keys(st.files||{}).forEach(k=>{FILES[k]=st.files[k];});
  const WPM=ADAPTER.mode==="wp";
  const tabs=$("#tabs");
  const add=(id,label,cnt)=>{const b=el("button",null,esc(label)+(cnt?`<span class="cnt"></span>`:""));b.type="button";b.dataset.tab=id;b.setAttribute("role","tab");b.addEventListener("click",()=>{select(id); try{history.replaceState(null,"","#"+cur);}catch(e){}});tabs.append(b);};
  if(CFG.cor && !(window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches)){ const r=document.documentElement.style; r.setProperty("--brand",CFG.cor); r.setProperty("--brand-soft",`color-mix(in srgb, ${CFG.cor} 12%, white)`); r.setProperty("--c-img",CFG.cor); }
  const sn=$("#sendnote"); sn.innerHTML=isWP()?`<strong>Suas respostas são salvas automaticamente</strong> e ${esc(CFG.equipe)} já consegue acompanhar. Quando terminar, abra a aba <a href="#enviar" id="goSend">Enviar para a equipe</a> e clique em Finalizar.${CFG.prazo?` · Prazo: <strong>${esc(CFG.prazo)}</strong>`:""}${CFG.boasVindas?`<br>${esc(CFG.boasVindas)}`:""}`:`<strong>Terminou?</strong> Baixe o pacote (botão azul) e envie o arquivo ZIP para ${esc(CFG.equipe)}${CFG.email?` (<strong>${esc(CFG.email)}</strong>)`:""}. <a href="#enviar" id="goSend">Ver como enviar</a>${CFG.prazo?` · Prazo: <strong>${esc(CFG.prazo)}</strong>`:""}.`+(CFG.boasVindas?`<br>${esc(CFG.boasVindas)}`:"");
  add("inicio","Antes de começar"); PAGES.forEach(p=>add(p.id,p.nome,true)); add("enviar","Enviar para a equipe");
  $("#goSend").addEventListener("click",e=>{e.preventDefault(); select("enviar");});
  const dl=el("datalist"); dl.id="pgs"; dl.innerHTML=PAGES.map(p=>`<option value="${esc(p.nome)}">`).join(""); document.body.append(dl);
  $("#bZip").addEventListener("click",exportZip); $("#bCsv").addEventListener("click",exportCsv); $("#bCopy").addEventListener("click",copyAll);
  if(WPM){ $("#bLoad").hidden=true; $("#bZip").textContent="Baixar cópia (ZIP)"; const ft=document.querySelector("footer"); if(ft) ft.innerHTML="Os tamanhos de imagem estão em pixels, já no dobro do tamanho exibido, para a imagem ficar nítida. Tudo o que você preenche é salvo automaticamente no site e pode ser continuado depois, no mesmo link."; }
  $("#bLoad").addEventListener("click",()=>$("#fLoad").click()); $("#fLoad").addEventListener("change",e=>{if(e.target.files[0]) loadJson(e.target.files[0]); e.target.value="";});
  const h=(location.hash||"").replace("#","");
  select(PAGES.some(p=>p.id===h)||h==="inicio"||h==="enviar"?h:"inicio");
  if(ADAPTER.onStart) ADAPTER.onStart();
}
/* Aplica um estado novo vindo do servidor (outra pessoa preencheu) sem atrapalhar quem está digitando */
function applyState(st){ const a=document.activeElement; if(a&&/^(INPUT|TEXTAREA)$/.test(a.tagName)&&$("#main").contains(a)) return false;
  S=Object.assign({v:{},c:{},l:{}},st.S||{}); Object.keys(FILES).forEach(k=>delete FILES[k]); Object.keys(st.files||{}).forEach(k=>{FILES[k]=st.files[k];}); select(cur,true); return true; }
