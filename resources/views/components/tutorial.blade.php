@props(['tela', 'auto' => false])
@php
    $passos = [
        'inicio' => [
            [null, 'Bem-vindo ao Gerador de Conteúdo', 'O Gerador escreve os textos do site de cada cliente a partir do mapa de conteúdo, no tamanho certo de cada espaço do layout. Vamos ver como usar?'],
            ['inicio-comece', 'Como funciona', 'São quatro passos: o mapa vira um cliente, o cliente conta sobre a empresa, responde às perguntas e o Gerador escreve. Depois é só revisar, aprovar e baixar.'],
            ['inicio-novo', 'Cadastre um cliente', 'Mapas colocados na pasta aparecem sozinhos. Se não estiver lá, envie aqui o pacote .zip gerado pela skill do Claude a partir do Figma.'],
            ['inicio-clientes', 'Seus clientes', 'Cada linha mostra em que passo o cliente está e quanto já foi aprovado. Clique para continuar de onde parou.'],
            ['inicio-uso', 'Uso da IA', 'Quantos tokens e pedidos o Gerador já usou no mês. Os limites ficam em Configurações.'],
            ['menu-equipe', 'Menu', 'Início, uso da IA e configurações da IA ficam aqui. Dentro de um cliente, o menu também mostra os passos dele.'],
            ['status-ia', 'Situação da IA', 'Mostra se o Gerador está conectado. Se aparecer desconectado ou pausado, confira as Configurações.'],
            ['recolher', 'Mais espaço', 'Recolha o menu lateral para ganhar espaço na tela. Clique de novo para expandir.'],
            ['ajuda', 'Precisa de ajuda?', 'Fale com a equipe pelo WhatsApp: a mensagem já vai pronta. Para ver este tutorial de novo, use o botão "Como usar" no topo.'],
        ],
        'empresa' => [
            [null, 'Bem-vindo ao Gerador de Conteúdo', 'Em três passos você conta sobre a sua empresa, responde algumas perguntas e recebe os textos do seu site prontos, no tamanho certo de cada espaço. Vamos ver como funciona?'],
            ['etapas', 'Seu caminho', 'Aqui você acompanha em que passo está. Dá para voltar a qualquer passo depois: tudo o que você faz fica salvo.'],
            ['empresa-progresso', 'Três partes rápidas', 'São só três partes curtas sobre a empresa. Leva uns 5 minutos.'],
            ['empresa-dados', 'Conte sobre a empresa', 'Escreva do seu jeito, como se explicasse para um cliente. Quanto mais detalhes reais, melhores os textos.'],
            ['empresa-tom', 'Tom de voz', 'Escolha como a empresa fala com os clientes. Os textos vão seguir esse jeito.'],
            ['empresa-objetivo', 'O que o visitante deve fazer', 'Isso define para onde os textos e os botões do site levam quem visita.'],
            ['empresa-salvar', 'Seguir', 'Continue para a próxima parte. Na última, o Gerador lê tudo e monta um resumo da empresa.'],
            ['empresa-resumo', 'Confira o resumo', 'É a base de todos os textos. Corrija o que não estiver certo e siga para as perguntas.'],
            ['empresa-google', 'Como procuram vocês no Google', 'O Gerador sugere o que as pessoas digitariam para achar cada página. Ajuste se quiser: essa busca entra no título principal da página.'],
            ['ajuda', 'Precisa de ajuda?', 'Se travar em alguma parte, fale com a equipe da Alfama Web pelo WhatsApp: a mensagem já vai pronta. Para ver este tutorial de novo, use o botão "Como usar" no topo.'],
        ],
        'perguntas' => [
            ['perguntas-contador', 'Só o que o site precisa', 'O Gerador pergunta apenas o que não dá para inventar, como datas, nomes e links. Aqui você vê quantas perguntas faltam.'],
            ['perguntas-paginas', 'Uma página por vez', 'As perguntas estão separadas pelas páginas do site. O check verde aparece quando uma página está completa.'],
            ['perguntas-pergunta', 'Responda com dados reais', 'Escreva as respostas com as informações da empresa. O Gerador usa exatamente o que você informar.'],
            ['perguntas-depois', 'Não sabe agora?', 'Marque esta opção para enviar depois. O texto é escrito sem essa informação e você completa quando tiver.'],
            ['perguntas-pular', 'Pular uma página', 'Se preferir, pule a página inteira: o Gerador escreve só com o que você contou sobre a empresa.'],
            ['perguntas-botoes', 'Salvar e seguir', 'Salve para continuar outro dia. Na última página, o botão "Gerar o conteúdo" começa a escrever os textos.'],
        ],
        'textos' => [
            ['textos-progresso', 'O Gerador está escrevendo', 'Os textos são escritos parte por parte. Você já pode revisar o que ficou pronto enquanto o resto é escrito.'],
            ['textos-paginas', 'Páginas do site', 'Troque de página aqui. O número mostra quantas partes já foram aprovadas.'],
            ['textos-partes', 'Partes da página', 'Cada página é dividida em partes, na ordem do layout. O check mostra as que você já aprovou.'],
            ['textos-imagem', 'Envie as imagens', 'As imagens são suas: o Gerador mostra o tamanho ideal e o que usar. Arraste o arquivo ou clique para escolher.'],
            ['textos-campo', 'Edite à vontade', 'Você pode mudar qualquer texto. O aviso logo abaixo mostra se ele ainda cabe no espaço do layout.'],
            ['textos-ajustes', 'Peça um ajuste', 'Mais curto, mais simples ou outra versão: o Gerador reescreve só este campo. Cada campo tem um limite de versões novas.'],
            ['textos-layout', 'Veja no layout', 'Os textos aparecem desenhados sobre o layout do site. Clique na imagem para ver maior.'],
            ['textos-qualidade', 'Como está este texto', 'O Gerador confere se tudo cabe, se nenhum dado foi inventado e quais nomes vale conferir.'],
            ['textos-aprovar', 'Aprove cada parte', 'Quando estiver bom, aprove e siga para a próxima parte. Dá para desaprovar depois, se mudar de ideia.'],
            ['textos-enviar', 'Aprovar e usar', 'Quando terminar de revisar, siga para Aprovar e usar: lá você envia o conteúdo para a equipe da Alfama Web. Mesmo depois de enviar, ainda dá para ajustar e enviar de novo.'],
        ],
    ][$tela] ?? [];
@endphp
<script type="application/json" data-tutorial-passos data-tela="{{ $tela }}" data-auto="{{ $auto ? 1 : 0 }}">{!! json_encode(array_map(fn ($p) => ['alvo' => $p[0], 'titulo' => $p[1], 'texto' => $p[2]], $passos), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
