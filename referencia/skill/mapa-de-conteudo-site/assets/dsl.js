/* Construtores de campo */
const T=(n,q,min,max,ex,tip)=>({k:"T",n,q,min,max,ex,tip});
const B=(n,q,min,max,ex,lk)=>({k:"B",n,q,min,max,ex,lk});
const I=(n,q,d,m,f,tip)=>({k:"I",n,q,d,m,f,tip});
const C=(n,q,d,m,f)=>({k:"C",n,q,d,m,f});
const L=(n,q,desc,ex,lk)=>({k:"L",n,q,desc,ex,lk});
const INT=d=>({t:"int",d}), EXT=d=>({t:"ext",d});
const A=(n,desc)=>({k:"A",n,desc});
const TOPO_IMG=(d,m)=>I("Imagem de fundo do topo",1,d,m,"WebP","O texto fica à esquerda, sobre um escurecimento da foto. Evite detalhes importantes nesse lado.");
const ICO="SVG ou PNG com fundo transparente";
const FAVICON=()=>Object.assign(C("Favicon do site (ícone da aba do navegador)","1 arquivo","512 × 512 px","mesmo arquivo","PNG quadrado, 512 × 512 px"),{x:1,png:1}); // tamanho exato, sem dobro
const W=(f,wp)=>Object.assign(f,{wp}); // destino no WordPress (opcional): W(T(...),{alvo:"acf",post:"page:home",campo:"titulo"})
