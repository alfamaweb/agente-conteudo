=== Mapa de Conteúdo ===
Contributors: alfamaweb
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Formulário online para o cliente enviar textos, links e imagens do site, com respostas salvas no próprio WordPress.

== Como usar ==
1. Instale e ative o plugin (Plugins > Adicionar novo > Enviar plugin).
2. Em Mapa de Conteúdo > Painel, importe o pacote do cliente (pacote-<cliente>.zip).
3. Copie o link do cliente e envie. Não precisa de login; quem tem o link preenche.
4. Acompanhe em Respostas, baixe a planilha (CSV) ou use Aplicar no site (simular antes).

== Segurança ==
* O acesso é por um código longo no link. "Gerar novo código" invalida o link antigo.
* Toda rota da API exige o código. Arquivos enviados passam por conferência de tipo, peso e medidas; SVG é limpo.
* O plugin não grava nada fora da própria tabela e da pasta uploads/mapa-de-conteudo, exceto quando você usa Aplicar no site.
* Desinstalar o plugin apaga a tabela, as opções e os arquivos enviados.
