# Regras do mapa de conteúdo

Padrão criado no projeto do IEL e aprovado pela equipe. Siga as regras abaixo para qualquer site.

## 1. O que entra e o que não entra

Entra: tudo que o cliente cadastra ou envia (textos, imagens, ícones, links, telefones, e-mails, datas, vídeos).

Fica de fora, porque é fixo do layout:
- logos, favicon, menu, itens de navegação do rodapé, ícones das redes sociais (de redes sociais entra só o **link**);
- textos de interface ("Leia mais", "Todas as notícias", paginação, rótulos de formulário fixos);
- imagens de parceiros e logos de programas (são logos);
- mapas do Google (iframe) e vídeos (a capa vem do YouTube): para vídeo, pedir só o **link do YouTube**; para mapa, nada ou o link de incorporação.

Itens repetidos aparecem **uma vez** (card de notícia, vaga, curso, unidade). Quantidade vinda de cadastro: "1 por notícia cadastrada" (nunca o número que aparece no layout). Quantidade fixa do layout: o número (ex.: "4 painéis", "3 cards").

Itens que o site preenche sozinho entram como **Automático** (últimas notícias, paginação, índice do artigo, data de publicação, lista do mapa do site), com uma linha explicando.

## 2. Textos: mínimo e máximo de caracteres

Medir o comprimento real de cada texto no Figma (`node.characters.length`, com espaços). Cálculo:
- **mínimo** = 60% do texto do layout, arredondado ao múltiplo de 5 mais próximo (nunca menos que 5);
- **máximo** = no máximo o tamanho do texto do layout (100%), arredondado **para baixo** ao múltiplo de 5. Nunca sugerir máximo acima do que cabe no layout: o texto do cliente não pode quebrar a altura nem a linha do design. Se o texto real do layout não for múltiplo de 5, o máximo fica no próprio comprimento do texto do layout.

Ajustes:
- Campos curtos (rótulo, botão, destaque numérico): mínimo 5, máximo na regra.
- Grupo de itens com tamanhos muito diferentes no layout (ex.: textos de cards de 40 a 226 caracteres): usar uma **faixa única** que cubra o grupo (mín. do menor, máx. do maior), e avisar.
- Parágrafo de artigo/página longa: faixa recomendada (ex.: 120 a 480), porque a coluna não quebra o desenho.
- Página legal: título e texto por seção, com limites por seção.
- Telefone, e-mail, data, URL: dar o **formato**, não limite de caracteres. Telefone `(00) 0000-0000`; data `00/00/0000`; e-mail válido; URL começando com `https://`.
- Texto em duas linhas no layout (quebra manual): contar sem a quebra.

## 3. Imagens

- Tamanho = **2x** do tamanho exibido no layout (para telas de alta densidade). Largura mobile 358 -> 716; 342 -> 684.
- Desktop e mobile: se a proporção é parecida (diferença pequena), "mesmo arquivo" com a medida maior; se muda (ex.: horizontal no desktop, vertical no mobile), duas medidas e a dica "envie as duas versões".
- Formato: **WebP** para fotos e banners; WebP com fundo transparente para recortes de pessoas; peso até 300 KB (topo/banners largos até 500 KB); perfil sRGB.
- Sem texto dentro da imagem (títulos e botões são do site). Exceção: banner publicitário pronto (anotar).
- Assunto principal no centro (as pontas podem ser cortadas); nos topos com texto à esquerda sobre escurecimento, evitar detalhes à esquerda.
- Banner de topo padrão: se a maioria das páginas tem a mesma altura, definir uma medida padrão e listar exceções por página.
- **Capa única de notícia**: a mesma imagem alimenta card, destaque e lista; usar uma medida (a maior proporção) e avisar que o site corta. Imagem de dentro do artigo é **campo separado**.
- Foto de curso/card repetido: uma medida única para todos os cards do mesmo tipo.
- Foto de pessoa (autor, presidente, depoente): quadrada, rosto no centro; o site faz o recorte redondo.
- Imagem que não aparece no mobile: dizer "não aparece no celular".
- Nunca pedir imagem para algo que o Figma mostra coberto por cor sólida opaca, oculto, ou que o site não usa (conferir com a equipe).

## 4. Ícones

Quantidade, tamanho (desktop e mobile) e formato: **SVG** (preferido) ou **PNG com fundo transparente** (em PNG, dobro do tamanho). **Não informar cor.** Dizer o tamanho do ícone, não o da área onde ele fica (ex.: ícone 52 × 52 dentro de área 64 × 64).

## 5. Links e botões

Todo botão e todo link entram com o texto (limite de caracteres) e o **tipo de link**:
- **Interno**: abre outra página do próprio site; informar qual página.
- **Externo**: abre outro site; pedir o endereço completo (`https://…`).

Como decidir: usar as reações do protótipo do Figma (`URL` = externo, `NODE` = interno com a tela de destino); quando não houver, decidir pela lógica do botão (contato, soluções, institucional = interno; vagas, formulários, portais, Observatório, redes = externo) e marcar como sugerido.

## 6. Conferências antes de entregar (anti-erro)

1. Telas ocultas no Figma (`visible=false`): não incluir.
2. Fundo de topo com imagem coberta por sólido opaco: topo sem imagem.
3. Carrosséis: só há carrossel de imagens se existirem setas/pontos de paginação (contar os pontos); nome de camada com "carousel" não basta. Quantidade "1 por slide (o layout mostra N)".
4. Banner com painéis que abrem ao clicar: no celular qualquer painel abre; medida igual à do painel aberto.
5. Cards com tamanhos diferentes no mobile por causa do texto: uma medida única segura (a maior).
6. Comparar medidas mobile com o frame mobile, não por dedução do desktop.
7. Linguagem leiga: "palavra curta acima do título" no lugar de "etiqueta/eyebrow"; "topo da página" no lugar de "hero"; "chamada no fim da página" no lugar de "CTA".
8. Nomes de página em português, como no menu do site.

## 7. Dica para o cliente (seção "Antes de começar" do template)

Regras simples: respeitar limites e tamanhos; não colocar texto na imagem; assunto no centro; peso dos arquivos; "mesmo arquivo" = enviar uma imagem só; como entregar (uma pasta por página, textos em Word na ordem dos cartões, imagens com nome `pagina-secao-numero-computador.webp` e `…-celular.webp`, lista de links).


## Itens do site inteiro (aba "Em todas as páginas")

Além de rodapé e barra superior, sempre pergunte ao desenvolvedor o que o CMS desenha e inclua, uma vez: **logo do topo** e **logo do rodapé** (ícone C, SVG ou PNG transparente; o PNG vai no dobro) e o **favicon** (`FAVICON()`: PNG 512 × 512 px, tamanho exato). Vídeo do YouTube: a capa vem do YouTube; se o tema tiver imagem de reserva, peça também (WebP).
