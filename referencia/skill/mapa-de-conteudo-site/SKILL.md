---
name: mapa-de-conteudo-site
description: Cria o mapa de conteúdo de um site a partir do layout no Figma, no padrão do IEL - página visual para enviar ao cliente com páginas, seções, recorte da tela, textos com mínimo e máximo de caracteres, imagens e ícones (tamanho e formato), links internos e externos. Use quando pedirem "mapa de conteúdo", "conteúdo a ser criado", "o que o cliente precisa enviar", "limites de caracteres do site", "guia de conteúdo por página/seção" ou quando houver um link do Figma de site pedindo o levantamento do conteúdo para cadastro.
---

# Mapa de conteúdo de site

Gera uma página HTML única (publicada como Artifact e/ou arquivo `.html`) em que cada **seção** do site aparece como uma linha: à esquerda o **recorte da tela do layout**, à direita o **card do que o cliente deve enviar**, já com os **campos para ele preencher ali mesmo**. Cada item mostra etiqueta (Imagem, Texto, Botão, Ícone, Dado, Automático), uma instrução em linguagem simples, quantidade e especificação.

**Preenchimento pelo cliente (para cadastrar no WordPress depois):**
- Textos: campo com contador de caracteres, verde dentro de mín./máx. e vermelho fora.
- Botões e links: texto + destino (endereço `https://…` se externo; nome da página se interno), validados.
- Telefone, e-mail, data: validados pelo formato.
- Imagens e ícones: o cliente escolhe o arquivo; a página confere formato (WebP; SVG/PNG para ícones), peso e tamanho em pixels, mostra prévia e explica o que ajustar.
- Itens repetíveis ("1 por …", "quantos precisar", "até N"): botões "+ Adicionar outro" / "Remover o último".
- "Ainda não tenho este item": deixa o campo para depois sem travar o resto.
- **Trava de etapas:** a página seguinte (e a aba Enviar) só abre quando a atual está completa: cada item preenchido e válido ou marcado "Ainda não tenho este item". Botão "Próxima página" no fim de cada página rola até o primeiro item pendente; abas travadas ficam com cadeado.
- Progresso salvo no navegador (texto em localStorage, imagens em IndexedDB); botão **Carregar respostas** retoma um `respostas.json`.
- **Baixar pacote (ZIP)**: `respostas.csv` (uma linha por campo: chave, página, seção, campo, tipo, item, valor, tipo_de_link, destino, arquivo_computador, arquivo_celular, situação; separador `;`, UTF-8 com BOM), `respostas.json` e `imagens/` já renomeadas (`pagina-secao-campo-numero-computador.webp`). Também **Baixar planilha (CSV)** e **Copiar respostas**. O CSV é a base para importar no WordPress (por exemplo, com WP All Import, ACF ou um script próprio): a coluna `chave` é estável e identifica cada campo.

O padrão completo está em `references/regras.md`. Receitas de leitura do Figma em `references/extracao-figma.md`. Um mapa pronto, usado como modelo, em `references/exemplo-pages-iel.js`.

## Fluxo

1. **Entradas.** Peça (ou leia da conversa): link do Figma do site (com as telas desktop e mobile) e o nome do cliente. Extraia `fileKey` e `node-id` da URL.
2. **Sessão e leitura.** `create_session` com a fileKey; carregue a skill `figma-use`; liste as páginas (Desktop, Mobile) e as telas. Só leitura: nunca altere o arquivo do Figma.
3. **Levantar por tela** (veja `references/extracao-figma.md`): seções (nome, `y`, altura, e `x`/largura se for lateral), textos com número de caracteres, imagens visíveis, ícones, carrosséis, botões e destinos de link, itens ocultos. Compare desktop e mobile.
4. **Decidir as especificações** com `references/regras.md`: limites de caracteres (mínimo 60% do texto do layout e **máximo nunca acima do texto do layout**, de 5 em 5, para não quebrar o layout), imagens no dobro do tamanho do layout, formato WebP, ícones em SVG ou PNG transparente sem cor, vídeo só com link do YouTube, tipo de link interno/externo, itens automáticos, itens fixos que ficam de fora.
5. **Escrever `pages.js`** (formato abaixo) em uma pasta de trabalho do projeto, uma entrada por página do site (e uma aba "Em todas as páginas" para rodapé e barra superior). Use nomes de página e seção em português, em linguagem simples.
6. **Capturar as telas** (`get_screenshot`, ~1000 px de largura) e salvar como `<id>.png` na mesma pasta; o `<id>` é o valor de `img` na página.
7. **Montar:** 
   `powershell -File "<skill>\scripts\build.ps1" -Dir <pasta> -SiteName "Cliente" -SiteSlug "cliente"` gera `<pasta>\index.html` (requer Windows PowerShell; em outro sistema, aplique o mesmo template e embuta as imagens como `data:image/jpeg;base64`).
   Depois: `node "<skill>\scripts\check.js" <pasta>\index.html` (valida a sintaxe e, com `npm install jsdom@22.1.0`, renderiza todas as abas, simula digitação e exportação, e avisa de imagem ausente, seção fora da tela ou limite inválido).
8. **Entregar.** O **arquivo `.html`** é o meio principal para o cliente: copie `index.html` para a pasta Documentos como `Mapa-de-Conteudo-<Cliente>.html` (2 a 4 MB, abre sem login; os downloads funcionam direto no navegador; o ZIP usa JSZip da internet, e sem internet baixa só o JSON). Para revisão interna, publique também com a ferramenta Artifact, **declarando `capabilities: {"downloads": true}`** para os botões de baixar funcionarem dentro do claude.ai (título "Mapa de Conteúdo <Cliente>", ícone `map`, descrição de uma frase). O Artifact é privado: o compartilhamento é pelo botão Compartilhar do dono e o cliente precisaria de acesso; por isso prefira enviar o arquivo.
9. **Conferir** no navegador (se houver Claude in Chrome: abrir o link, ver a Home e uma página com barra lateral) e **avisar o que é estimado**: posição de recortes laterais, destinos de link sugeridos (não definidos no protótipo), carrosséis não confirmados, páginas ocultas que ficaram de fora.

## Formulário online no WordPress do cliente (plugin)

Além do arquivo `.html`, a skill traz um plugin (`wordpress-plugin/mapa-de-conteudo/`) que hospeda o **mesmo formulário** dentro do WordPress do cliente, com banco compartilhado: o cliente abre um link (com código, sem login), preenche e tudo fica salvo no site (tabela própria + uploads/mapa-de-conteudo). O formulário é o mesmo código (`assets/app.js` + `app.css`); só muda o adaptador (`adapter-local.js` = navegador, `adapter-wp.js` = API REST do plugin).

**Gerar os dois arquivos** (plugin + pacote do cliente):
`powershell -File "<skill>\scripts\package.ps1" -Dir <pasta> -SiteName "Cliente" -SiteSlug "cliente" -OutDir <saida>` → `mapa-de-conteudo-plugin.zip` (instalar uma vez por site) e `pacote-<slug>.zip` (schema.json + capturas; importar em Mapa de Conteúdo › Painel). O `schema.json` vem do mesmo `pages.js` + `config.json` (`scripts/export-schema.js`, que valida ids e tipos).

**Teste sem WordPress:** `node scripts/check-wp.js <schema.json>` (de uma pasta com jsdom@22.1.0) roda o formulário em modo WP contra um servidor REST falso: carrega, grava, recarrega, finaliza, recusa código errado. `php -l` nos arquivos do plugin e comparação de quantidade/slots PHP × JS já foram feitos (0 diferenças no IEL). **Nunca foi testado dentro de um WordPress real** por quem escreveu: teste em staging/Local antes de entregar ao cliente.

**Aplicar no site (opcional):** campos podem ter destino no WordPress com `W(T(...), {alvo:"acf", post:"front", campo:"..."})`. Formato completo em `references/mapeamento-wp.md`. Sem `W()` o campo vai só para a planilha.

Instalação para a equipe: Plugins › Adicionar novo › Enviar plugin › ativar › Mapa de Conteúdo › importar o pacote › copiar o link do cliente. Não use login/senha do cliente por conta própria: instale em staging ou deixe o responsável instalar.

## Personalização por cliente (`config.json`)

Cada cliente tem o seu conteúdo (`pages.js`) e a sua configuração (`config.json`, na mesma pasta; modelo em `references/exemplo-config.json`). O formulário, as regras e o visual são sempre os mesmos do template.

| Chave | O que faz |
|---|---|
| `equipe` | Nome de quem recebe, usado nas instruções ("envie o ZIP para a equipe da Agência X") |
| `email` | Endereço que aparece no aviso do topo e na aba "Enviar para a equipe", com botões Copiar e Abrir e-mail |
| `whatsapp` | Número com DDI e DDD (só dígitos) para o botão "Enviar pelo WhatsApp" |
| `prazo` | Prazo mostrado ao cliente (texto livre) |
| `cor` | Cor principal do cliente em hex (vale no tema claro) |
| `assunto` | Assunto do e-mail pré-preenchido |
| `boasVindas` | Frase curta de acolhimento no aviso do topo |

Sem `config.json`, o build avisa e a instrução fica genérica ("envie para a equipe que enviou este mapa"). Pergunte ao usuário e-mail, WhatsApp e prazo do cliente antes de gerar a versão final.

A instrução de envio aparece em três lugares: aviso no topo de todas as abas, passo 3 da tela "Antes de começar" e aba "Enviar para a equipe" (situação, o que falta por página, botão de baixar o pacote e como enviar). Lembrete que a aba já dá ao cliente: o e-mail abre sem o arquivo, é preciso anexar o ZIP.

Mensagem sugerida para mandar junto do arquivo: "Olá! Segue o mapa de conteúdo do site. Abra o arquivo no navegador, preencha aos poucos (fica salvo) e, no fim, clique em Baixar pacote (ZIP) e me envie o arquivo. A aba Enviar para a equipe explica."

## Formato de `pages.js`

Um arquivo com `const PAGES=[ … ];`. Construtores já definidos no template:

| Construtor | Uso |
|---|---|
| `T(nome, qtd, min, max, exemplo, dica?)` | Texto com limite de caracteres |
| `B(nome, qtd, min, max, exemplo, INT(..)\|EXT(..))` | Botão (texto + tipo de link) |
| `I(nome, qtd, "W × H px", "W × H px" ou "mesmo arquivo", "WebP", dica?)` | Imagem |
| `C(nome, qtd, desktop, celular, ICO)` | Ícone (sem cor) |
| `L(nome, qtd, "formato/descrição", exemplo?, INT\|EXT?)` | Dado: telefone, e-mail, data, link, vídeo |
| `A(nome, "como funciona")` | Automático (o site preenche) |
| `TOPO_IMG("3200 × 1060 px","780 × 1040 px")` | Imagem de fundo do topo (atalho) |
| `FAVICON()` | Favicon do site: PNG com tamanho exato de 512 × 512 px (sem o dobro dos ícones). Entra uma vez, na aba "Em todas as páginas", numa seção com `y:null` |

Página: `{ id, nome, img, W:1600, H:<altura da tela>, lead?, crop?:[y0,y1], secoes:[ {nome, y, h, x?, w?, campos:[…]} ] }`. `y`, `h`, `x`, `w` são coordenadas na tela do Figma (largura `W`); `x`/`w` só para seções laterais. `crop` é para a aba que mostra só um trecho (rodapé). Seção com `y:null` não tem recorte.

Exemplo de seção:
```js
{nome:"Banner principal",y:142,h:744,campos:[
  I("Imagem de cada painel","4 imagens","1182 × 1296 px","mesmo arquivo","WebP","Foto vertical, assunto no centro."),
  T("Título (painel aberto)","4",20,40,"Sua empresa. Novas possibilidades."),
  B("Botão (painel aberto)","4",15,30,"Conheça nossas soluções",INT("a página que o painel apresenta"))]}
```

## Regras que não podem falhar

- Todo texto tem **mínimo e máximo de caracteres**; telefone, e-mail, data e URL têm **formato**.
- Toda imagem tem **quantidade, tamanho no computador, tamanho no celular e formato**; todo ícone tem **quantidade, tamanho e formato (sem cor)**.
- Todo botão/link diz se é **interno** (qual página) ou **externo** (endereço completo).
- Quantidade de itens de cadastro é "1 por …"; itens fixos do layout (logo, menu, textos de interface) não entram.
- Vídeo = link do YouTube, sem capa; mapa do Google não é imagem.
- Conferir telas ocultas, topos com imagem coberta por cor sólida e carrosséis (só existem com setas/pontos).
- Linguagem para leigo. Sem jargão (hero, CTA, eyebrow).

## Versão em documento (opcional)

Se pedirem Word/PDF, crie também um Claude Doc com uma tabela por página: colunas **Seção | Campo | Quantidade | Especificação**, uma linha por campo (ex.: `Mín. 20 · máx. 40 caracteres`, `WebP · 1182 × 1296 · mobile: mesmo arquivo`, `Interno: Contato`). O mapa visual continua sendo a versão principal.
