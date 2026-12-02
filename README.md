# Agente de Conteúdo (Alfama Web)

Gera os textos do site de um cliente a partir do **mapa de conteúdo** (o `pacote-<cliente>.zip` criado pela skill `mapa-de-conteudo-site`). Cada texto sai do tamanho certo para o espaço do layout, sem inventar dados, e pode ser revisado, ajustado e aprovado na tela.

Feito em **Laravel 13 (PHP 8.3)** com **MariaDB**, telas em Blade + Alpine.js e Tailwind.

## Como funciona

1. **Início:** cada `.zip` colocado na pasta `mapas/` vira um cliente. Também dá para enviar o `.zip` pela tela.
2. **Sua empresa:** cadastro da empresa (ramo, público, tom de voz, objetivo). O agente faz um resumo, que a pessoa confere.
3. **Perguntas:** o agente pergunta só o que o site precisa, uma página do site por vez. Dados que não podem ser inventados (números, endereços, links) são pedidos aqui.
4. **Textos:** o agente escreve parte por parte em segundo plano. Na tela dá para editar, pedir "mais curto / mais simples / outra versão", ver a prévia em cima do layout, enviar as imagens e aprovar. No fim, baixar o Word, a planilha, o JSON do mapa e o zip das imagens.

A equipe da Alfama entra com e-mail e senha. O cliente não tem login: faz tudo sozinho pelo link "Enviar para o cliente" (gerar um link novo derruba o anterior). Quando ele clica em "Enviar para a Alfama", o aviso aparece na tela inicial.

## Rodar no computador (Windows com Laragon)

1. Instale o **Laragon** (traz PHP 8.3, Composer, Node e MySQL; o MariaDB pode ser adicionado no menu **Ferramentas → Quick add**). Clique em **Iniciar tudo** para ligar o banco.
2. No `php.ini` do Laragon, aponte `curl.cainfo` e `openssl.cafile` para `C:\laragon\etc\ssl\cacert.pem` (necessário para falar com a IA).
3. Dê dois cliques em **`instalar.bat`**. Ele instala tudo, cria as tabelas no banco `agente_conteudo` e pede o e-mail e a senha do seu usuário.
4. No arquivo `.env`, preencha `LLM_API_KEY` (ou use `LLM_PROVIDER=demo` para testar sem IA).
5. Dê dois cliques em **`rodar.bat`**. Abrem duas janelas (telas e escrita dos textos) e o navegador em http://localhost:8000.

Para criar outro usuário da equipe ou trocar uma senha: `php artisan agente:usuario email@alfamaweb.com.br`.

### Sem os scripts (qualquer sistema)

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # ajuste DB_* no .env
php artisan migrate && npm run build
php artisan agente:usuario seu@email.com
php artisan serve                       # telas em http://localhost:8000
php artisan queue:work --timeout=3600   # escreve os textos em segundo plano
```

Sem o `queue:work` rodando, a geração não começa e a tela avisa depois de alguns segundos.

## Provedor de IA (`.env`)

| `LLM_PROVIDER` | Uso |
|---|---|
| `openai-compat` | Gemini, Groq, OpenRouter… (`LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`). No plano gratuito, use só dados fictícios. |
| `demo` | Textos de exemplo, sem IA. Bom para testar as telas. |
| `anthropic` | Claude. Só roda com `LIBERAR_GASTO=1`, porque gera custo. |

Preços por modelo (para o relatório de custo) ficam em `config/agente/precos.json`.

## Onde ficam os dados

- **Banco MariaDB** (`agente_conteudo`): clientes, cadastro da empresa, tipos dos campos, perguntas, respostas, partes geradas, edições, aprovações, link do cliente, usuários e a fila de geração.
- `storage/app/projetos/<cliente>/`: o pacote do mapa, os prints do layout e as imagens enviadas (não vão para o git).
- `mapas/`: pacotes dos clientes que viram clientes sozinhos (não vão para o git).
- `PROJETOS_DIR` e `MAPAS_DIR` no `.env` trocam essas pastas.

| Tabela | Guarda |
|---|---|
| `projetos` | cliente, etapa, mapa de conteúdo, link do cliente e envio |
| `perfis` | cadastro da empresa e resumo |
| `classificacoes` | se cada campo é escrito pelo agente ou informado pelo cliente |
| `perguntas` e `respostas` | perguntas do site e o que foi respondido |
| `geracoes` e `secoes_geradas` | andamento da geração e os textos de cada parte |
| `edicoes` e `aprovacoes` | ajustes feitos na tela e partes aprovadas |
| `imagens` | imagens enviadas pelo agente |

## Código

- `app/Motor`: regras do agente, sem tela. Leitura do mapa, classificação dos campos, perguntas, geração por seção (com correção de tamanho e checagem de dados inventados), ajustes e exportação.
- `app/Models` e `database/migrations`: tabelas do banco.
- `app/Servidor`: fluxo de cada cliente, mapas da pasta, geração em segundo plano, edições, link do cliente e imagens.
- `app/Http/Controllers`: as telas da Alfama (`/p/<cliente>`) e do cliente (`/c/<cliente>`), que são as mesmas.
- `resources/views` e `resources/js`: telas.

## Testes

```bash
php artisan test
```

Os testes usam o provedor `demo`, um banco temporário em memória e o mapa de exemplo em `tests/fixtures/pacote-iel.zip`. Nenhuma API é chamada e não precisa do MariaDB ligado.

## Publicar

Qualquer hospedagem com PHP 8.3 serve. Além do site, é preciso manter o `php artisan queue:work` rodando (Supervisor) ou, em hospedagem compartilhada, agendar no cron:

```
* * * * * cd /caminho/agente-conteudo && php artisan queue:work --stop-when-empty --timeout=3600
```

No servidor, crie o banco `agente_conteudo` no MariaDB (pode ser o mesmo servidor de banco dos sites WordPress), preencha os `DB_*` no `.env`, rode `php artisan migrate` e crie os usuários com `php artisan agente:usuario`.
