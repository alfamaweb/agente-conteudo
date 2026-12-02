/* Adaptador WordPress: lê o esquema do cliente e grava as respostas pela API REST do plugin (banco compartilhado do WordPress). */
let SLUG="mdc", SITE="", IMG={}, PAGES=[], CFG={equipe:"a equipe que enviou este mapa",email:"",whatsapp:"",prazo:"",cor:"",assunto:"",boasVindas:""};
const ADAPTER=(function(){
  const M=window.MDC||{}; const base=String(M.rest||"").replace(/\/$/,"");
  let timers={}, pending=0, enviado=false, queue=Promise.resolve();
  async function api(path,opts){
    opts=opts||{}; const headers={"X-MDC-Codigo":M.code||""}; let body=opts.body;
    if(opts.json!==undefined){headers["Content-Type"]="application/json"; body=JSON.stringify(opts.json);}
    const r=await fetch(base+path,{method:opts.method||"GET",headers,body,credentials:"omit"});
    if(!r.ok) throw new Error("http "+r.status);
    return r.json();
  }
  function warn(){ try{ if(typeof toast==="function") toast("Sem conexão com o site. Suas últimas alterações podem não ter sido salvas."); }catch(e){} }
  function send(chave,tipo,valor){ pending++; queue=queue.then(()=>api("/set",{method:"POST",json:{chave,tipo,valor}})).catch(warn).then(()=>{pending--;}); }
  const debounce=(k,fn,ms)=>{clearTimeout(timers[k]); pending++; timers[k]=setTimeout(()=>{pending--; fn();},ms);};
  const toLocal=st=>({S:{v:st.v||{},c:st.c||{},l:st.l||{}},files:st.f||{}});
  const clean=o=>{const r={}; Object.keys(o||{}).forEach(k=>{const v=o[k]; if(v&&typeof v==="object"){ if((v.t||"").length||(v.u||"").length) r[k]={t:v.t||"",u:v.u||""}; } else if(v) r[k]=v;}); return r;};
  const sigLocal=()=>JSON.stringify({v:clean(S.v),c:S.c,l:S.l,f:Object.keys(FILES).sort()});
  const sigServer=st=>JSON.stringify({v:clean(st.v),c:st.c||{},l:st.l||{},f:Object.keys(st.f||{}).sort()});
  return {
    mode:"wp",
    async load(){
      const sc=await api("/schema");
      SLUG=sc.slug||"mdc"; SITE=sc.site||""; PAGES=sc.pages||[]; IMG=sc.shots||{}; CFG=Object.assign(CFG,sc.config||{});
      const st=await api("/state"); enviado=st.status==="enviado"; return toLocal(st);
    },
    enviado(){return enviado;},
    setValue(k,v){debounce("v"+k,()=>send(k,"v",{t:v.t||"",u:v.u||""}),600);},
    delValue(k){clearTimeout(timers["v"+k]); send(k,"v",null);},
    setCount(fk,n){send(fk,"c",n);},
    setLater(fk,b){send(fk,"l",b?1:0);},
    replaceAll(){},
    async putFile(id,file,ctx){
      const fd=new FormData(); fd.append("chave",id); fd.append("arquivo",file,file.name);
      pending++; try{ const rec=await api("/upload",{method:"POST",body:fd}); return rec; } finally{ pending--; }
    },
    async delFile(id){ try{ await api("/delete-file",{method:"POST",json:{chave:id}}); }catch(e){warn();} },
    async submit(){ const r=await api("/submit",{method:"POST",json:{}}); enviado=!!r.ok; return !!r.ok; },
    onStart(){
      setInterval(async()=>{
        try{ if(pending>0||document.hidden) return; const st=await api("/state"); enviado=st.status==="enviado";
          if(sigServer(st)!==sigLocal()) applyState(toLocal(st)); }catch(e){}
      },25000);
    }
  };
})();
