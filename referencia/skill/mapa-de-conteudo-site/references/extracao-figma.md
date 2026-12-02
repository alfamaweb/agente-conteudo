# Receitas de leitura do Figma (somente leitura)

Use o MCP do Figma (`create_session` com a fileKey, depois `use_figma` / `get_screenshot`). Carregue a skill `figma-use` antes do primeiro `use_figma`. Sempre `return` os dados; troque de página no máximo uma vez por chamada.

## 1. Descobrir páginas e telas
```js
return figma.root.children.map(p => p.id+' '+p.name);   // achar "Desktop" e "Mobile"
```
Telas = filhos diretos da página (`Screen/Desktop/...`, `Screen/Mobile/...`).

## 2. Seções de uma tela (posição vertical para os recortes)
```js
const s = await figma.getNodeByIdAsync('ID_TELA'); const sy = s.absoluteBoundingBox.y;
const rows=[]; const walk=(n,d)=>{ if(!n.visible) return;
  if(d>0) rows.push('  '.repeat(d-1)+n.name+' y='+Math.round(n.absoluteBoundingBox.y-sy)+' h='+Math.round(n.height));
  if('children' in n && d<2) n.children.forEach(c=>walk(c,d+1)); };
walk(s,0); return {w:Math.round(s.width),h:Math.round(s.height),rows};
```
Ignore `Header`/`Footer`; o rodapé entra só em "Em todas as páginas" (recorte da região do rodapé). Seções laterais (barra lateral, coluna) usam `x` e `w`.

## 3. Textos com número de caracteres
```js
// por tela: seção | tamanho da fonte | nº de caracteres | início do texto (sem duplicados)
const walk=(n,sec)=>{ if(!n.visible) return; if(/Header|Footer/.test(n.name)) return;
  let sc=sec; if(/^Section|^Content/i.test(n.name)) sc=n.name.slice(0,18);
  if(n.type==='TEXT'){ const t=n.characters.replace(/\s*\n\s*/g,' ').trim();
    if(t) lines.push(sc+'|'+n.fontSize+'|'+t.length+'|'+t.slice(0,26)); }
  if('children' in n) n.children.forEach(c=>walk(c,sc)); };
```
Fonte grande = título; 14–16 = texto/botão. Itens repetidos: manter só o primeiro.

## 4. Imagens (fills de imagem visíveis, tamanho, caminho)
```js
const hasImg = n => 'fills' in n && Array.isArray(n.fills) && n.fills.some(f=>f.type==='IMAGE' && f.visible!==false);
s.findAll(hasImg)  // para cada: name, width x height, ancestrais visíveis, escala (scaleMode)
```
Excluir logos (`Logo`, `brand`), mapas, miniaturas de vídeo. Verifique ocultos pela cadeia de ancestrais e imagem coberta por sólido:
```js
const i=f.findIndex(p=>p.type==='IMAGE'&&p.visible!==false);
const coberta=f.slice(i+1).some(p=>p.visible!==false&&p.type==='SOLID'&&(p.opacity===undefined||p.opacity>=0.9));
```

## 5. Ícones
Nós com nome `icon|ícone|artwork|symbol`, tamanho entre 32 e 96 px, fora de header/footer/botões. Agregue por (tela, caminho, tamanho) com contagem. Não colher cor.

## 6. Carrosséis
Procure nós `carousel|slider|slide|track|dots|pagination` visíveis e conte pontos (`Dot`, 8×8) e setas; um carrossel de verdade tem pontos/setas. Veja também `Contador "1 / 7"`.

## 7. Botões e links (destino)
```js
if('reactions' in n && n.reactions.length){ const a=n.reactions[0].actions?.[0] ?? n.reactions[0].action;
  // a.type==='URL' -> externo (a.url) ; a.type==='NODE' -> interno (getNodeByIdAsync(a.destinationId).name)
}
```
Ignore reações de hover/teclado de navegação; use as de clique em botões.

## 8. Capturas para o mapa
`get_screenshot` da tela (nodeId com `:`), `maxDimension = altura * 1000 / 1600` para ficar com ~1000 px de largura. Baixe a URL com `curl -s -f -L -o <id>.png "<url>"` (a URL é de curta duração). Nomeie o arquivo com o mesmo `img` usado em `pages.js`.
Nós com id de instância (`I123:456;…`) não aceitam `get_screenshot`; use `await node.screenshot()` dentro de `use_figma`.
