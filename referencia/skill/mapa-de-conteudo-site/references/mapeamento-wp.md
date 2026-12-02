# Destinos no WordPress (`W()`) — "Aplicar no site"

O formulário online funciona sem nenhum destino: o cliente preenche e a equipe baixa a planilha (CSV). Os destinos são **opcionais** e servem só para o botão **Mapa de Conteúdo › Aplicar no site**, que grava as respostas direto nos campos do WordPress.

Como definir, no `pages.js`:

```js
W(T("Título","1",30,55,"Terra de Oportunidades"), {alvo:"acf", post:"front", campo:"titulo_banner"})
```

`W(campo, destino)` não muda nada para o cliente (o destino é removido do que ele recebe).

## Chaves do destino

| Chave | Valores | Observação |
|---|---|---|
| `alvo` | `acf`, `meta`, `option`, `post`, `thumbnail` | O que será gravado e onde |
| `post` | `front` (página inicial), `page:slug`, `<tipo>:slug` (ex.: `curso:engenharia`), `post:123` (ID), `option` | Onde gravar. Sem `post`, vale `option` |
| `campo` | nome do campo ACF, meta, opção ou `post_title` / `post_content` / `post_excerpt` | `{n}` vira 1, 2, 3… e `{i}` vira 0, 1, 2… para campos repetidos |
| `campo_link` | nome do campo que recebe o endereço do botão | O texto vai em `campo`, o endereço em `campo_link` |
| `repeater` + `sub` | nome do repeater ACF e subcampo | Todos os itens viram linhas do repeater |
| `formato` | `id` (padrão) ou `url` | Para imagens: grava o ID do anexo ou a URL |
| `grupo` | nome livre | Cria/atualiza **um post por item** (cada item "1 por …" vira um post) |
| `tipo_post`, `status` | ex.: `curso`, `draft` | Só com `grupo`. Status padrão: `draft` |

Dentro de um `grupo`, `campo` aceita: `post_title`, `post_content`, `post_excerpt`, `thumbnail`, `meta:nome`, `acf:nome`, `tax:taxonomia`.

## Segurança e comportamento

- A **simulação** sempre vem antes e não altera nada. Aplicar exige marcar a confirmação (e é recomendado ter um backup).
- Imagens enviadas pelo cliente entram na Biblioteca de mídia uma única vez (aplicar de novo reaproveita o anexo).
- Itens marcados "ainda não tenho" e campos vazios são ignorados.
- Opções críticas do WordPress (endereço do site, e-mail do admin, plugins ativos etc.) não podem ser alvo.
- Posts criados por `grupo` ficam marcados com `_mdc_chave`, então aplicar de novo **atualiza** em vez de duplicar.
- Sem ACF ativo, `acf` grava como meta (ou opção).

## O que perguntar antes de mapear

Os nomes dos campos dependem de como o tema/site do cliente foi montado. Peça ao desenvolvedor: tipo de post de cada listagem, nomes dos campos ACF e se a página inicial é a "front page". Campos sem destino definido ficam só na planilha.
