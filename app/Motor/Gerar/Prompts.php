<?php

namespace App\Motor\Gerar;

/** Regras fixas de redação e montagem do pedido de cada seção. */
final class Prompts
{
    public const REGRAS_REDACAO = <<<'TXT'
Você escreve os textos de um site para uma empresa, em português do Brasil, com linguagem simples e no tom de voz informado.
Regras que não podem falhar:
1. Respeite o mínimo e o máximo de caracteres de cada campo, contando espaços e pontuação.
2. NUNCA crie números, anos, quantidades, datas, nomes de pessoas ou empresas, telefones, e-mails, endereços, preços, prêmios ou depoimentos que não estejam nas informações dadas. Se faltar uma informação, escreva sem ela.
   Escreva os números com algarismos, do jeito que aparecem nas informações (52 mil m², 40%, 1,8 km), nunca por extenso.
3. O texto de exemplo de cada campo serve só como referência de estrutura e tamanho. Não copie nem parafraseie o exemplo: ele é de outro site.
4. Título, texto e botão da mesma seção falam da mesma coisa.
5. Não repita frases das seções já escritas.
6. Sem termos técnicos (nada de "hero", "CTA", "SEO").
7. Em "porque", explique em uma frase curta por que escreveu assim, para o dono da empresa entender.
8. Quando a empresa atende uma cidade ou região, cite-a de forma natural nos títulos e textos principais, sem repetir em todos os campos.
Responda só com o JSON pedido.
TXT;

    private static function ehBotaoInterno(array $f): bool
    {
        return $f['k'] === 'B' && ($f['lk']['t'] ?? null) === 'int';
    }

    /**
     * @param  array  $p  pagina{nome,lead?}, secao, contexto[{pergunta,resposta}], fatos[{nome,valor}], itens[{ikey,campo}], imagens[{ikey,campo}], paginasValidas, jaEscrito, palavraChave{ikey,busca,regiao}?
     */
    public static function secao(array $p): string
    {
        $l = [];
        $l[] = "Página: {$p['pagina']['nome']}".(! empty($p['pagina']['lead']) ? " ({$p['pagina']['lead']})" : '');
        $l[] = "Seção: {$p['secao']}";
        if ($p['contexto']) {
            array_push($l, '', 'O que o cliente contou sobre esta página:');
            foreach ($p['contexto'] as $c) {
                $l[] = "- {$c['pergunta']} {$c['resposta']}";
            }
        }
        if ($p['fatos']) {
            array_push($l, '', 'Dados informados pelo cliente nesta seção (pode usar, exatamente como estão):');
            foreach ($p['fatos'] as $f) {
                $l[] = "- {$f['nome']}: {$f['valor']}";
            }
        }
        array_push($l, '', 'Campos para escrever (um texto por chave):');
        foreach ($p['itens'] as $i) {
            $f = $i['campo']['campo'];
            $destino = self::ehBotaoInterno($f) ? " | botão: informe em \"destino\" o nome exato de uma página do site ({$f['lk']['d']})" : '';
            $l[] = "- chave {$i['ikey']} | {$f['n']} | mínimo {$f['min']} e máximo {$f['max']} caracteres".(! empty($f['tip']) ? " | dica: {$f['tip']}" : '')
                .$destino.' | exemplo (só referência de tamanho, não copiar): "'.($f['ex'] ?? '').'"';
        }
        if (array_filter($p['itens'], fn ($i) => self::ehBotaoInterno($i['campo']['campo']))) {
            array_push($l, '', 'Páginas do site (para o destino dos botões): '.implode(', ', $p['paginasValidas']));
        }
        if ($p['imagens']) {
            array_push($l, '', 'Imagens desta seção: em "sugestoesImagem", sugira em uma frase o que fotografar ou usar (sem marcas nem pessoas reais identificáveis):');
            foreach ($p['imagens'] as $i) {
                $l[] = "- chave {$i['ikey']} | {$i['campo']['campo']['n']}";
            }
        }
        if (! empty($p['palavraChave'])) {
            $k = $p['palavraChave'];
            array_push($l, '', "Como as pessoas procuram esta página no Google: \"{$k['busca']}\".",
                "Use essa busca de forma natural no campo chave {$k['ikey']} (pode flexionar as palavras) e, se couber, no primeiro texto da seção. Não repita a busca nos outros campos.");
        }
        if ($p['jaEscrito']) {
            array_push($l, '', 'Já escrito em outras seções (não repita):');
            foreach ($p['jaEscrito'] as $t) {
                $l[] = "- {$t}";
            }
        }

        return implode("\n", $l);
    }

    /** @param array $itens [{ikey, campo, texto, n}] */
    public static function correcao(array $itens): string
    {
        return implode("\n", [
            'Estes textos precisam de ajuste. Reescreva só eles, mantendo o sentido e as regras:',
            ...array_map(fn ($i) => "- chave {$i['ikey']} | {$i['campo']['campo']['n']} | tem {$i['n']} caracteres, precisa ficar entre {$i['campo']['campo']['min']} e {$i['campo']['campo']['max']}"
                .(isset($i['busca']) ? " | precisa conter a busca \"{$i['busca']}\" de forma natural" : '')." | texto atual: \"{$i['texto']}\"", $itens),
        ]);
    }
}
