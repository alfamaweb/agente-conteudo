# Agente de Conteúdo (Alfama Web)

Gera os textos do site de um cliente a partir do **mapa de conteúdo** (o `pacote-<cliente>.zip` criado pela skill `mapa-de-conteudo-site`). Cada texto sai do tamanho certo para o espaço do layout, sem inventar dados, e pode ser revisado, ajustado e aprovado na tela.

Feito em **Laravel 13 (PHP 8.3)** com **MariaDB**, telas em Blade + Alpine.js e Tailwind.

## Como funciona

1. **Início:** cada `.zip` colocado na pasta `mapas/` vira um cliente. Também dá para enviar o `.zip` pela tela.
2. **Sua empresa:** cadastro da empresa (ramo, público, tom de voz, objetivo). O agente faz um resumo, que a pessoa confere.
3. **Perguntas:** o agente monta as perguntas na fila (a tela mostra "Preparando as perguntas…" e atualiza sozinha) e pergunta só o que o site precisa, uma página do site por vez. Dados que não podem ser inventados (números, endereços, links) são pedidos aqui.
4. **Textos:** o agente escreve parte por parte em segundo plano. Na tela dá para editar, pedir "mais curto / mais simples / outra versão", ver a prévia em cima do layout, enviar as imagens e aprovar. No fim, baixar o Word, a planilha, o JSON do mapa e o zip das imagens.

A equipe da Alfama entra com a conta Google do domínio (veja **Login com Google** abaixo). O cliente não tem login: faz tudo sozinho pelo link "Enviar para o cliente" (gerar um link novo derruba o anterior). Quando ele clica em "Enviar para a Alfama", o aviso aparece na tela inicial.

## Rodar no computador (Windows com Laragon)

1. Instale o **Laragon** (traz PHP 8.3, Composer e MySQL; o MariaDB pode ser adicionado no menu **Ferramentas → Quick add**). Clique em **Iniciar tudo** para ligar o banco.
2. No `php.ini` do Laragon, aponte `curl.cainfo` e `openssl.cafile` para `C:\laragon\etc\ssl\cacert.pem` (necessário para falar com a IA).
3. Dê dois cliques em **`instalar.bat`**. Ele instala tudo, cria as tabelas no banco `agente_conteudo` e pede o e-mail e a senha do seu usuário.
4. No arquivo `.env`, preencha `LLM_API_KEY` (ou use `LLM_PROVIDER=demo` para testar sem IA).
5. Dê dois cliques em **`rodar.bat`**. Abrem duas janelas (telas e escrita dos textos) e o navegador em http://localhost:8000.
   Se o MariaDB não estiver registrado no Laragon, coloque em `DB_INICIAR` (no `.env`, entre aspas simples) o comando que liga o banco; o `rodar.bat` liga sozinho quando a porta `DB_PORT` estiver fechada.

Para criar outro usuário da equipe ou trocar uma senha: `php artisan agente:usuario email@alfamaweb.com.br`.

### Sem os scripts (qualquer sistema)

```bash
composer install
cp .env.example .env && php artisan key:generate   # ajuste DB_* no .env
php artisan migrate
php artisan agente:usuario seu@email.com
php artisan serve                       # telas em http://localhost:8000
php artisan queue:work --timeout=3600   # escreve os textos em segundo plano
```

Sem o `queue:work` rodando, a geração não começa e a tela avisa depois de alguns segundos.

## Provedor de IA

O jeito normal é pela tela **Configurações da IA** (menu da equipe): qualquer pessoa da equipe escolhe o provedor (Gemini, Claude ou outro compatível com OpenAI), o modelo e a chave, e define o orçamento de tokens por mês e o limite de pedidos por dia. Antes de salvar, o Agente faz um pedido curto à IA; se a chave ou o modelo não funcionarem, nada muda. A chave fica criptografada no banco (tabela `configuracoes`), a tela mostra só o final dela e cada troca fica registrada com quem fez.

O que está salvo na tela vale mais que o `.env`. Enquanto a tela estiver vazia, vale o `.env`:

| `LLM_PROVIDER` | Uso |
|---|---|
| `openai-compat` | Gemini, Groq, OpenRouter… (`LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`). No plano gratuito, use só dados fictícios. |
| `demo` | Textos de exemplo, sem IA. Bom para testar as telas. |
| `anthropic` | Claude. Só roda com `LIBERAR_GASTO=1`, porque gera custo. |

Preços por modelo (para o relatório de custo) ficam em `config/agente/precos.json`.

**A `APP_KEY` precisa estar no backup.** É com ela que as chaves da IA são criptografadas; se ela mudar ou se perder, as chaves salvas param de funcionar e precisam ser coladas de novo na tela.

### Chave da IA por cliente

Por padrão todos os clientes usam a chave do `.env`. Ao gerar o link em **Enviar para o cliente**, a equipe pode colar uma chave só daquele cliente (mesmo provedor e modelo do `.env`). Ela fica guardada criptografada com a `APP_KEY`, nunca volta para a tela e passa a ser usada em tudo o que a IA faz para aquele cliente. O uso dela aparece na tela **Uso da IA**, mas não conta no orçamento nem no limite de pedidos da Alfama. "Voltar para a chave da Alfama" apaga a chave do cliente.

## Login com Google

Com `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` no `.env`, a tela de entrada mostra só **Entrar com Google** e aceita apenas contas verificadas do domínio `GOOGLE_DOMINIO` (padrão `alfamaweb.com.br`). Quem entra pela primeira vez vira usuário automaticamente. Sem essas variáveis (no computador de quem desenvolve), vale e-mail e senha criados com `php artisan agente:usuario`.

Para criar as credenciais, no Google Cloud Console da conta da Alfama:

1. **APIs e serviços › Tela de consentimento OAuth:** tipo **Interno** (só contas da organização).
2. **Credenciais › Criar credenciais › ID do cliente OAuth:** tipo **Aplicativo da Web**, com o URI de redirecionamento `https://<endereço do agente>/entrar/google/retorno`.
3. Copie o ID e a chave secreta para o `.env`.

## Onde ficam os dados

- **Banco MariaDB** (`agente_conteudo`): clientes, cadastro da empresa, tipos dos campos, perguntas, respostas, partes geradas, edições, aprovações, link do cliente, usuários e a fila de geração.
- `storage/app/projetos/<cliente>/`: o pacote do mapa, os prints do layout e as imagens enviadas (não vão para o git).
- `mapas/`: pacotes dos clientes que viram clientes sozinhos (não vão para o git).
- `PROJETOS_DIR` e `MAPAS_DIR` no `.env` trocam essas pastas.

| Tabela | Guarda |
|---|---|
| `projetos` | cliente, etapa, mapa de conteúdo, link do cliente, envio, chave da IA do cliente e andamento das perguntas |
| `perfis` | cadastro da empresa e resumo |
| `classificacoes` | se cada campo é escrito pelo agente ou informado pelo cliente |
| `perguntas` e `respostas` | perguntas do site e o que foi respondido |
| `geracoes` e `secoes_geradas` | andamento da geração e os textos de cada parte |
| `edicoes` e `aprovacoes` | ajustes feitos na tela e partes aprovadas |
| `imagens` | imagens enviadas pelo agente |
| `versoes_campo` | quantas versões novas o cliente pediu em cada campo |
| `consumo_ia` | cada chamada à IA: cliente, quem pediu, chave usada, tokens e custo |
| `configuracoes` e `configuracoes_registro` | provedor, modelo, chave e orçamento da IA definidos na tela, e quem mudou o quê |

## Código

- `app/Motor`: regras do agente, sem tela. Leitura do mapa, classificação dos campos, perguntas, geração por seção (com correção de tamanho e checagem de dados inventados), ajustes e exportação.
- `app/Models` e `database/migrations`: tabelas do banco.
- `app/Jobs`: o que roda na fila (montar as perguntas e escrever o conteúdo).
- `wordpress-plugin/mapa-de-conteudo`: o plugin Mapa de Conteúdo, que recebe no WordPress o pacote gerado pelo agente.
- `app/Servidor`: fluxo de cada cliente, mapas da pasta, geração em segundo plano, edições, link do cliente e imagens.
- `app/Http/Controllers`: as telas da Alfama (`/p/<cliente>`) e do cliente (`/c/<cliente>`), que são as mesmas.
- `resources/views`: telas. `public/js`: o JavaScript das telas (módulos do navegador, com o Alpine em `public/js/vendor`). `resources/css/app.css` → `public/css/app.css`: o CSS.

## CSS e JavaScript (sem Node)

O projeto não usa Node. O JavaScript fica em `public/js` e o navegador carrega os arquivos direto, como módulos; o `<x-recursos />` monta o mapa de importação com a versão de cada arquivo, para o navegador não usar cópia antiga depois de uma atualização. O Alpine está em `public/js/vendor`.

O CSS é feito com Tailwind e o arquivo pronto (`public/css/app.css`) vai no repositório, então o servidor não gera nada. Depois de mudar classes nas telas, gere de novo:

- Windows: dê dois cliques em **`css.bat`** (na primeira vez ele baixa o executável do Tailwind 4.3.5 para `bin/`). Para gerar a cada alteração: `css.bat --watch`.
- Linux ou Mac: baixe o executável do Tailwind 4.3.5 para o seu sistema na página de releases do Tailwind e rode `tailwindcss -i resources/css/app.css -o public/css/app.css --minify`.

## Testes

```bash
php artisan test
```

Os testes usam o provedor `demo`, um banco temporário em memória e o mapa de exemplo em `tests/fixtures/pacote-iel.zip`. Nenhuma API é chamada e não precisa do MariaDB ligado.

No GitHub, os testes rodam sozinhos a cada push e em cada pull request (`.github/workflows/testes.yml`). Um X vermelho ao lado do commit quer dizer que algo quebrou.

## Levar o conteúdo para o WordPress

1. Na tela de conteúdo, baixe o **Pacote para o WordPress** (`<cliente>-pacote-wordpress.zip`). Ele traz o `respostas.json` (textos, quantidades e a lista de imagens), a planilha e as imagens em `arquivos/`.
2. No WordPress do cliente, com o plugin **Mapa de Conteúdo 1.1** ou mais novo (o código está em `wordpress-plugin/mapa-de-conteudo`; para instalar, compacte essa pasta em .zip e envie em **Plugins › Adicionar novo**), abra **Mapa de Conteúdo › Painel › Importar conteúdo do Agente** e envie o zip. Os textos e imagens substituem as respostas dos mesmos campos.
3. Confira em **Respostas** e use **Aplicar no site**.

O plugin confere as imagens com as mesmas regras do formulário do cliente (formato, peso de até 3 MB e medidas) e lista o que não entrou.

## Publicar

Qualquer hospedagem com PHP 8.3 e MariaDB serve (pode ser o mesmo servidor de banco dos sites WordPress).

1. Crie o banco `agente_conteudo`, copie `.env.example` para `.env` e preencha `APP_URL`, os `DB_*` e os `LLM_*`.
2. No `.env` de produção: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` e as variáveis do **Login com Google**. O log fica em `storage/logs`, um arquivo por dia, guardado por `LOG_DAILY_DAYS` dias (padrão 14).
3. Rode `composer install --no-dev`, `php artisan key:generate`, `php artisan migrate --force` e `php artisan optimize`.
4. Não precisa criar usuários: com o login do Google, quem é do domínio entra direto.
5. Sirva só por HTTPS, com a raiz do site apontando para `public/`.
6. Deixe a fila rodando com o Supervisor. O arquivo `deploy/supervisor-agente.conf` sobe 3 processos, ou seja, até três clientes gerando textos ao mesmo tempo. Ajuste `numprocs` se precisar.

Em hospedagem compartilhada sem Supervisor, agende no cron:

```
* * * * * cd /caminho/agente-conteudo && php artisan queue:work --stop-when-empty --timeout=3600
```

### Backup

Faça backup diário do banco (`mysqldump agente_conteudo`) e da pasta `storage/app/projetos` (mapas, capturas e imagens enviadas), e guarde a `APP_KEY` do `.env` num lugar seguro. Os três juntos restauram tudo.

### Segurança

- A equipe entra com Google, só contas do domínio. Sem Google configurado, entra com e-mail e senha, com até 10 tentativas por minuto.
- O link do cliente vence em `VALIDADE_LINK_DIAS` dias (padrão 30). Gerar um link novo invalida o anterior.
- O cliente tem limite de uso da IA: `LIMITE_IA_CLIENTE_MINUTO` (padrão 6) e `LIMITE_IA_CLIENTE_DIA` (padrão 150) pedidos por cliente.
- Sessões e cache ficam no banco (`SESSION_DRIVER=database`, `CACHE_STORE=database`).
- Toda chamada à IA fica registrada na tabela `consumo_ia` (cliente, quem pediu, tokens e custo). A tela **Uso da IA** mostra o gasto do mês por cliente. Com `ORCAMENTO_TOKENS_MES` ou `LIMITE_PEDIDOS_DIA` acima de zero, a IA pausa ao chegar no limite.
