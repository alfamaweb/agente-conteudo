# Mapas prontos

Coloque aqui o `pacote-<cliente>.zip` gerado pela skill `mapa-de-conteudo-site`.
Ao abrir a tela inicial do agente, cada pacote vira um projeto pronto para começar, sem anexar nada.

- Rodar de novo não duplica: o agente reconhece o pacote pelo conteúdo.
- Se o mapa do cliente mudar, troque o arquivo: o agente cria um projeto novo "(mapa atualizado)", porque os campos de um mapa já importado ficam travados.
- Os zips desta pasta não vão para o git (são dados de cliente).
- Para usar outra pasta, defina `MAPAS_DIR` no `.env`.

Na skill, dá para gerar o pacote direto aqui:
`package.ps1 -Dir <pasta-do-cliente> -SiteName "Cliente" -SiteSlug cliente -OutDir <caminho>\agente-conteudo\mapas`
