/* Adaptador local: o arquivo .html do cliente guarda tudo no navegador (texto em localStorage, imagens em IndexedDB). */
const ADAPTER=(function(){
  let DB=null, t=null;
  const persist=()=>{clearTimeout(t); t=setTimeout(()=>{try{localStorage.setItem(SLUG+":resp",JSON.stringify(S));}catch(e){}},250);};
  const openDB=()=>new Promise(res=>{try{const r=indexedDB.open("mapa-"+SLUG,1); r.onupgradeneeded=()=>r.result.createObjectStore("f"); r.onsuccess=()=>{DB=r.result;res(true);}; r.onerror=()=>res(false);}catch(e){res(false);}});
  const put=(k,v)=>{try{if(DB) DB.transaction("f","readwrite").objectStore("f").put(v,k);}catch(e){}};
  const del=k=>{try{if(DB) DB.transaction("f","readwrite").objectStore("f").delete(k);}catch(e){}};
  const all=()=>new Promise(res=>{try{if(!DB) return res([]); const out=[]; const rq=DB.transaction("f").objectStore("f").openCursor(); rq.onsuccess=()=>{const c=rq.result; if(c){out.push([c.key,c.value]); c.continue();} else res(out);}; rq.onerror=()=>res([]);}catch(e){res([]);}});
  return {
    mode:"local",
    async load(){
      let s={v:{},c:{},l:{}}; try{const r=localStorage.getItem(SLUG+":resp"); if(r) s=Object.assign(s,JSON.parse(r));}catch(e){}
      const files={}; if(await openDB()){ (await all()).forEach(([k,v])=>{files[k]=Object.assign({},v,{url:URL.createObjectURL(v.blob)});}); }
      return {S:s,files};
    },
    setValue(){persist();}, delValue(){persist();}, setCount(){persist();}, setLater(){persist();}, replaceAll(){persist();},
    async putFile(id,file,ctx){
      const rec={name:file.name,size:file.size,w:ctx.info?ctx.info.w:0,h:ctx.info?ctx.info.h:0,type:file.type,blob:file,msgs:ctx.msgs,st:ctx.msgs.length?"warn":"ok",url:URL.createObjectURL(file),std:ctx.std};
      put(id,{blob:file,name:file.name,size:file.size,w:rec.w,h:rec.h,type:file.type,msgs:ctx.msgs,st:rec.st,std:rec.std});
      return rec;
    },
    delFile(id){del(id);},
    async submit(){return false;}
  };
})();
