# Gerador de Conteúdo (Alfama Web)

Gera os textos do site de um cliente a partir do **mapa de conteúdo** (o `pacote-<cliente>.zip` criado pela skill `mapa-de-conteudo-site`). Cada texto sai do tamanho certo para o espaço do layout, sem inventar dados, e pode ser revisado, ajustado e aprovado na tela.

**O que ele gera são os textos.** As imagens são do cliente: o Gerador indica o que usar em cada espaço, recebe as fotos e entrega tudo junto no pacote para o WordPress. Ele não cria imagens.

Feito em **Laravel 13 (PHP 8.3)** com **MariaDB**, telas em Blade + Alpine.js e Tailwind. Não usa Node.

**Vai colocar no servidor?** Vá direto para [Publicar no servidor](#publicar-no-servidor).

## Como funciona

1. **Início:** cada `.zip` colocado na pasta `mapas/` vira um cliente. Também dá para enviar o `.zip` pela tela.
2. **Sua empresa:** cadastro da empresa (ramo, público, tom de voz, objetivo). O Gerador faz um resumo, que a pessoa confere.
3. **Perguntas:** o Gerador monta as perguntas na fila (a tela mostra "Preparando as perguntas…" e atualiza sozinha) e pergunta só o que o site precisa, uma página do site por vez. Dados que não podem ser inventados (números, endereços, links) são pedidos aqui.
4. **Conteúdo:** o Gerador escreve parte por parte em segundo plano. Na tela dá para editar, pedir "mais curto / mais simples / outra versão", ver a prévia em cima do layout, enviar as imagens e aprovar. No fim, baixar o Word, a planilha, o JSON do mapa e o zip das imagens.

A equipe da Alfama entra com a conta Google do domínio (veja **Login com Google** abaixo). O cliente não tem login: faz tudo sozinho pelo link "Enviar para o cliente" (gerar um link novo derruba o anterior). Quando ele clica em "Enviar para a Alfama", o aviso aparece na tela inicial.

**Tutorial:** cada tela do cliente tem um tutorial guiado que destaca as partes da tela com uma explicação curta. Ele abre sozinho na primeira vez que o cliente entra em cada tela e, depois, pelo botão **Como usar** no topo (a equipe também vê o botão). Os passos ficam em `resources/views/components/tutorial.blade.php`, e cada passo aponta para um elemento marcado com `data-tutorial="..."` na tela.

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

O jeito normal é pela tela **Configurações da IA** (menu da equipe): qualquer pessoa da equipe escolhe o provedor numa lista fechada (Gemini, Claude, OpenAI, OpenRouter ou Groq), o modelo e a chave, e define o orçamento de tokens por mês e o limite de pedidos por dia. Antes de salvar, o Gerador faz um pedido curto à IA; se a chave ou o modelo não funcionarem, nada muda. A chave fica criptografada no banco (tabela `configuracoes`), a tela mostra só o final dela e cada troca fica registrada com quem fez.

A tela não aceita endereço de API digitado: assim ninguém consegue, por engano ou com uma conta invadida, mandar os dados dos clientes para um servidor desconhecido. Um provedor fora da lista só entra pelo `.env` (feito pela infra) ou incluindo o endereço em `ConfigIA::URLS`.

O que está salvo na tela vale mais que o `.env`. Enquanto a tela estiver vazia, vale o `.env`:

| `LLM_PROVIDER` | Uso |
|---|---|
| `openai-compat` | Gemini, Groq, OpenRouter… (`LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`). No plano gratuito, use só dados fictícios. |
| `demo` | Textos de exemplo, sem IA. Bom para testar as telas. |
| `anthropic` | Claude. Só roda com `LIBERAR_GASTO=1`, porque gera custo. |

Preços por modelo (para o relatório de custo) ficam em `config/agente/precos.json`.

**A `APP_KEY` precisa estar no backup.** É com ela que as chaves da IA são criptografadas; se ela mudar ou se perder, as chaves salvas param de funcionar e precisam ser coladas de novo na tela.

### Chave da IA por cliente

Todos os clientes usam a mesma chave, a das **Configurações** (ou do `.env`, se a tela estiver vazia). A tela de **Enviar para o cliente** não pede chave. O código ainda aceita uma chave só de um cliente (`POST /p/{slug}/chave`, guardada criptografada com a `APP_KEY` e fora do orçamento da Alfama), caso isso volte a ser preciso.

### Ajuda pelo WhatsApp

Os botões **Ajuda** e **WhatsApp** (no topo, no menu lateral e na tela de entrada) abrem uma conversa com o número de `CONTATO_WHATSAPP` (padrão `557996879010`), já com a mensagem "Estou usando o Gerador de Conteúdo e estou com dificuldade" e o nome do cliente, quando a pessoa está dentro de um.

## Login com Google

Com `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` no `.env`, a tela de entrada mostra só **Entrar com Google** e aceita apenas contas verificadas do domínio `GOOGLE_DOMINIO` (padrão `alfamaweb.com.br`). Quem entra pela primeira vez vira usuário automaticamente. Sem essas variáveis (no computador de quem desenvolve), vale e-mail e senha criados com `php artisan agente:usuario`.

Para criar as credenciais, no Google Cloud Console da conta da Alfama:

1. **APIs e serviços › Tela de consentimento OAuth:** tipo **Interno** (só contas da organização).
2. **Credenciais › Criar credenciais › ID do cliente OAuth:** tipo **Aplicativo da Web**, com os URIs de redirecionamento `https://<endereço do Gerador>/entrar/google/retorno` e, para testar no computador, `http://localhost:8000/entrar/google/retorno`.
3. Copie o ID e a chave secreta para o `.env`.

## Prévia no layout

Na tela de textos, o texto novo aparece no print do layout no lugar do texto atual. A cor do fundo e a das letras são lidas do próprio print.
Quando o mapa traz a posição do campo (`pos`/`posItens`), ela é usada direto. Quando não traz, a tela manda o recorte da seção uma única vez para a IA (rota `posicoes`), que acha onde está o texto de exemplo de cada campo. O resultado fica em `storage/app/projetos/<slug>/posicoes-v2.json`; apagar a entrada de uma seção faz a busca de novo.

## Biblioteca de ícones

Nos campos de ícone do mapa (tipo `C` ou com "ícone" no nome), além de enviar uma imagem, dá para escolher um ícone na biblioteca. Ela fica em `public/biblioteca-icones/` (catálogo estático com 1.667 ícones em 6 estilos, desenhos Phosphor e Tabler, licença MIT nos arquivos `LICENSE-*`) e abre numa janela dentro da tela de textos. O ícone escolhido é salvo como SVG na imagem do campo, então segue no Word, no pacote do WordPress e no zip de imagens como qualquer outra imagem. Para atualizar a biblioteca, troque o conteúdo da pasta pelo `site/` de um catálogo novo, mantendo o bloco `<style>` e o `<script>` do modo `embed` no `index.html`.

## Onde ficam os dados

- **Banco MariaDB** (`agente_conteudo`): clientes, cadastro da empresa, tipos dos campos, perguntas, respostas, partes geradas, edições, aprovações, link do cliente, usuários e a fila de geração.
- `storage/app/projetos/<cliente>/`: o pacote do mapa, os prints do layout e as imagens enviadas (não vão para o git).
- `mapas/`: pacotes dos clientes que viram clientes sozinhos (não vão para o git).
- `PROJETOS_DIR` e `MAPAS_DIR` no `.env` trocam essas pastas.

| Tabela | Guarda |
|---|---|
| `projetos` | cliente, etapa, mapa de conteúdo, link do cliente, envio, chave da IA do cliente e andamento das perguntas |
| `perfis` | cadastro da empresa e resumo |
| `classificacoes` | se cada campo é escrito pelo Gerador ou informado pelo cliente |
| `perguntas` e `respostas` | perguntas do site e o que foi respondido |
| `geracoes` e `secoes_geradas` | andamento da geração e os textos de cada parte |
| `edicoes` e `aprovacoes` | ajustes feitos na tela e partes aprovadas |
| `imagens` | imagens enviadas pelo cliente ou pela equipe |
| `versoes_campo` | quantas versões novas o cliente pediu em cada campo |
| `consumo_ia` | cada chamada à IA: cliente, quem pediu, chave usada, tokens e custo |
| `configuracoes` e `configuracoes_registro` | provedor, modelo, chave e orçamento da IA definidos na tela, e quem mudou o quê |

## Código

- `app/Motor`: regras do Gerador, sem tela. Leitura do mapa, classificação dos campos, perguntas, geração por seção (com correção de tamanho e checagem de dados inventados), ajustes e exportação.
- `app/Models` e `database/migrations`: tabelas do banco.
- `app/Jobs`: o que roda na fila (montar as perguntas e escrever o conteúdo).
- `wordpress-plugin/mapa-de-conteudo`: o plugin Mapa de Conteúdo, que recebe no WordPress o pacote gerado pelo Gerador.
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
2. No WordPress do cliente, com o plugin **Mapa de Conteúdo 1.1** ou mais novo (o código está em `wordpress-plugin/mapa-de-conteudo`; para instalar, compacte essa pasta em .zip e envie em **Plugins › Adicionar novo**), abra **Mapa de Conteúdo › Painel › Importar conteúdo do Gerador** e envie o zip. Os textos e imagens substituem as respostas dos mesmos campos.
3. Confira em **Respostas** e use **Aplicar no site**.

O plugin confere as imagens com as mesmas regras do formulário do cliente (formato, peso de até 3 MB e medidas) e lista o que não entrou.

## Publicar no servidor

### O que o servidor precisa

- **PHP 8.3** com as extensões `pdo_mysql`, `mbstring`, `xml`, `zip`, `curl`, `openssl`, `fileinfo` e `ctype`, e o **Composer**. Não precisa de Node: o CSS e o JavaScript já vêm prontos no repositório.
- **MariaDB ou MySQL** (o projeto é testado com MariaDB 11.4), com um banco `agente_conteudo` e um usuário só dele. Pode ser o mesmo servidor de banco dos sites WordPress.
- **Supervisor**, para manter a fila ligada.
- Um **subdomínio com HTTPS** (ex.: `agente.alfamaweb.com.br`) com a raiz em `public/`.
- `upload_max_filesize` e `post_max_size` de pelo menos **20M** no PHP: os mapas chegam a 4 MB e as imagens dos clientes a 15 MB.
- Saída para a internet (HTTPS) para falar com a API da IA e com o Google no login.

### Instalar

```bash
cd /var/www
git clone https://github.com/alfamaweb/agente-conteudo.git
cd agente-conteudo
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

No `.env`, preencha:

- `APP_URL=https://agente.alfamaweb.com.br` (o endereço final, com https: o login do Google usa esse valor), `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`.
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. Deixe `DB_INICIAR` vazio: ele só serve no Windows.
- `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` (veja **Login com Google**).
- A chave da IA **não** precisa ir no `.env`: a equipe coloca pela tela **Configurações da IA** depois que o Gerador estiver no ar.

Depois:

```bash
php artisan migrate --force
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
```

Aponte o site para `public/`. No nginx, o essencial:

```nginx
server {
    server_name agente.alfamaweb.com.br;
    root /var/www/agente-conteudo/public;
    index index.php;
    client_max_body_size 20M;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
}
```

No Apache, o `public/.htaccess` do Laravel já resolve: basta o `DocumentRoot` em `public/` com `AllowOverride All`.

Por fim, a fila: copie `deploy/supervisor-agente.conf` para `/etc/supervisor/conf.d/`, ajuste o caminho e o usuário e rode `supervisorctl reread && supervisorctl update`. Ele sobe 3 processos, ou seja, até três clientes gerando conteúdo ao mesmo tempo (ajuste `numprocs` se precisar). Sem a fila, as perguntas e o conteúdo não são gerados.

Não precisa criar usuários: com o login do Google, quem é do domínio entra direto.

Em hospedagem compartilhada sem Supervisor, agende no cron (gerações longas podem ser cortadas pela hospedagem):

```
* * * * * cd /caminho/agente-conteudo && php artisan queue:work --stop-when-empty --timeout=3600
```

### Atualizar para uma versão nova

```bash
cd /var/www/agente-conteudo
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

O `queue:restart` faz a fila terminar o que está fazendo e voltar com o código novo (o Supervisor religa sozinho).

### Backup

Backup diário do banco (`mysqldump agente_conteudo`) e da pasta `storage/app/projetos` (mapas, prints do layout e imagens enviadas). Guarde também a `APP_KEY` do `.env` num lugar seguro: é com ela que as chaves da IA são criptografadas, e sem ela as chaves salvas param de funcionar. Os três juntos restauram tudo.

O log fica em `storage/logs`, um arquivo por dia, guardado por `LOG_DAILY_DAYS` dias (padrão 14).

### Segurança

- A equipe entra com Google, só contas do domínio. Sem Google configurado, entra com e-mail e senha, com até 10 tentativas por minuto.
- O link do cliente vence em `VALIDADE_LINK_DIAS` dias (padrão 30). Gerar um link novo invalida o anterior.
- O cliente tem limite de uso da IA: `LIMITE_IA_CLIENTE_MINUTO` (padrão 6) e `LIMITE_IA_CLIENTE_DIA` (padrão 150) pedidos por cliente.
- Sessões e cache ficam no banco (`SESSION_DRIVER=database`, `CACHE_STORE=database`).
- As chaves da IA (da Alfama e dos clientes) ficam criptografadas no banco e nunca voltam inteiras para a tela.
- Toda chamada à IA fica registrada na tabela `consumo_ia` (cliente, quem pediu, tokens e custo). A tela **Uso da IA** mostra o gasto do mês por cliente. Com orçamento de tokens ou limite de pedidos definido em **Configurações da IA**, o Gerador pausa ao chegar no limite.
