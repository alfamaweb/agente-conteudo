<?php

namespace App\Motor\Exportar;

use App\Motor\IA\Precos;

/** Relatório da geração: situação dos campos, alertas, tokens, custo real e custo estimado se fosse a Claude. */
final class Relatorio
{
    private static function somar(array $usos): array
    {
        $t = ['entrada' => 0, 'saida' => 0, 'cacheLeitura' => 0, 'cacheEscrita' => 0];
        foreach ($usos as $u) {
            foreach ($t as $k => $_) {
                $t[$k] += $u[$k] ?? 0;
            }
        }

        return $t;
    }

    private static function usd(?float $n): string
    {
        return $n === null ? 'sem preço na tabela' : 'US$ '.number_format($n, 4, '.', '');
    }

    /** @return array{markdown: string, resumo: array} */
    public static function gerar(array $resultados, array $campos, array $precos, int $secoesComRedacaoNoSite): array
    {
        $usos = array_merge(...array_map(fn ($r) => $r['uso'], $resultados ?: [['uso' => []]]));
        $estimar = fn (array $us) => Precos::custo($precos, $precos['modeloReferencia'], self::somar($us));
        $custo = fn (array $us) => ['real' => array_sum(array_column($us, 'custoRealUsd')), 'estimadoClaude' => $estimar($us)];
        $todos = array_merge(...array_map(fn ($r) => $r['campos'], $resultados ?: [['campos' => []]]));
        $conta = fn (string $t) => count(array_filter($todos, fn ($c) => $c['situacao']['tipo'] === $t));
        $revisar = array_values(array_filter($todos, fn ($c) => $c['situacao']['tipo'] === 'revisar'));
        $nomes = [];
        foreach ($todos as $c) {
            foreach ($c['alertas'] as $a) {
                $nomes[] = [$c, $a];
            }
        }

        $porPagina = [];
        foreach ($resultados as $x) {
            $pid = explode('.', $x['secaoId'])[0];
            $atual = $porPagina[$pid] ?? ['real' => 0, 'estimadoClaude' => 0];
            $c = $custo($x['uso']);
            $porPagina[$pid] = ['real' => $atual['real'] + $c['real'], 'estimadoClaude' => $atual['estimadoClaude'] === null || $c['estimadoClaude'] === null ? null : $atual['estimadoClaude'] + $c['estimadoClaude']];
        }
        $comIA = array_values(array_filter($resultados, fn ($x) => $x['uso']));
        $media = function (string $k) use ($comIA, $custo) {
            if (! $comIA) {
                return 0;
            }
            $vs = array_map(fn ($x) => $custo($x['uso'])[$k], $comIA);

            return in_array(null, $vs, true) ? null : array_sum($vs) / count($vs);
        };
        $mReal = $media('real') ?? 0;
        $mEst = $media('estimadoClaude');
        $ref = $usos[0] ?? null;
        $resumo = [
            'provedor' => $ref['provedor'] ?? '-', 'modelo' => $ref['modelo'] ?? '-',
            'ok' => $conta('ok'), 'revisar' => count($revisar), 'depois' => $conta('depois'), 'alertasNome' => count($nomes),
            'inventados' => count(array_filter($revisar, fn ($c) => str_starts_with($c['situacao']['motivo'], 'possível fato inventado'))),
            'tokens' => self::somar($usos), 'custoRealUsd' => $custo($usos)['real'], 'custoEstimadoClaudeUsd' => $estimar($usos),
            'modeloReferencia' => $precos['modeloReferencia'], 'precosConferidos' => $precos['conferido'],
            'custoPorPagina' => $porPagina,
            'estimativaSite' => ['real' => $mReal * $secoesComRedacaoNoSite, 'estimadoClaude' => $mEst === null ? null : $mEst * $secoesComRedacaoNoSite],
        ];

        $nomeDe = [];
        foreach ($campos as $c) {
            $nomeDe[$c['fkey']] = "{$c['pagina']['nome']} / {$c['secao']['nome']} / {$c['campo']['n']}";
        }
        $md = ['# Relatório da geração', '', "- Provedor: {$resumo['provedor']} · modelo: {$resumo['modelo']}"];
        $erros = array_filter($resultados, fn ($x) => $x['status'] === 'erro');
        if ($erros) {
            $md[] = '- Seções com erro (gere de novo para tentar): '.implode('; ', array_map(fn ($e) => "{$e['secaoId']} ({$e['erro']})", $erros));
        }
        array_push($md, '', '## Situação dos campos', '', '| ok | revisar | a enviar depois | alertas de nome |', '|---|---|---|---|', "| {$resumo['ok']} | {$resumo['revisar']} | {$resumo['depois']} | {$resumo['alertasNome']} |");
        if ($revisar) {
            array_push($md, '', '## Para revisar', '');
            foreach ($revisar as $c) {
                $md[] = '- '.($nomeDe[$c['fkey']] ?? $c['fkey'])." ({$c['ikey']}): {$c['situacao']['motivo']}".(! empty($c['texto']) ? " — \"{$c['texto']}\"" : '');
            }
        }
        if ($nomes) {
            array_push($md, '', '## Nomes para conferir', '');
            foreach ($nomes as [$c, $a]) {
                $md[] = '- '.($nomeDe[$c['fkey']] ?? $c['fkey'])." ({$c['ikey']}): {$a}";
            }
        }
        $t = $resumo['tokens'];
        array_push($md, '', '## Tokens e custo', '',
            "- Tokens: {$t['entrada']} de entrada, {$t['saida']} de saída, {$t['cacheLeitura']} lidos do cache, {$t['cacheEscrita']} gravados no cache",
            '- Custo real: '.self::usd($resumo['custoRealUsd']),
            "- Custo estimado se fosse a Claude ({$resumo['modeloReferencia']}): ".self::usd($resumo['custoEstimadoClaudeUsd']),
            "- Estimativa do site inteiro ({$secoesComRedacaoNoSite} seções com texto): real ".self::usd($resumo['estimativaSite']['real']).' · se fosse a Claude '.self::usd($resumo['estimativaSite']['estimadoClaude']),
            '', '| Página | Custo real | Estimado Claude |', '|---|---|---|');
        foreach ($porPagina as $pid => $c) {
            $md[] = "| {$pid} | ".self::usd($c['real']).' | '.self::usd($c['estimadoClaude']).' |';
        }
        $md[] = '';
        if (! $precos['conferido']) {
            $md[] = '> Atenção: preços ainda não conferidos em config/agente/precos.json.';
        }
        $md[] = '> A estimativa é aproximada: cada modelo conta tokens de um jeito.';

        return ['markdown' => implode("\n", $md)."\n", 'resumo' => $resumo];
    }
}
