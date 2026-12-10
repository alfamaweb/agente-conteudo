<?php

namespace App\Motor\Perguntas;

use App\Motor\Base\Perfil;
use App\Motor\IA\ClienteIA;
use App\Motor\IA\Esquema;
use App\Motor\IA\Pedido;
use App\Motor\Mapa\Chaves;

/**
 * Camadas 2 e 3: perguntas geradas a partir do mapa, com prioridade e limite (padrão 20).
 * O código decide os grupos, a ordem e o corte; a IA só escreve as perguntas em linguagem simples.
 * Pergunta: id, camada (2|3), paginaId, fkeys, texto, pedeQuantidade.
 */
final class Perguntas
{
    private const SISTEMA = <<<'TXT'
Você prepara perguntas para o dono de uma empresa que vai ganhar um site. Ele não entende de sites.
Para cada página:
- "contexto": até 3 perguntas abertas que ajudem a escrever os textos daquela página. Marque "respondidaPeloPerfil": true quando o perfil já responde a pergunta.
- "grupos": para cada grupo de dados recebido, UMA pergunta simples que peça todos os dados do grupo de uma vez.
Em "paginaId" e "grupoId", repita exatamente o id recebido (o texto logo depois de "Página" ou de "grupo", como "home" ou "home.2").
Linguagem simples, sem termos técnicos (nada de "hero", "CTA", "SEO"). Responda só com o JSON pedido.
TXT;

    /** A IA às vezes devolve o id com o rótulo do pedido ("grupo home.4", "Página home"). */
    private static function id(string $id): string
    {
        return trim(preg_replace('/^\s*(grupo|p[aá]gina)\s+/iu', '', $id));
    }

    private static function ehFato(array $c): bool
    {
        return $c['classificacao'] === 'fato' || $c['destinoFato'];
    }

    private static function ehRedacao(array $c): bool
    {
        return $c['classificacao'] === 'redacao';
    }

    /** Início primeiro, depois as páginas com mais texto a escrever, e "Em todas as páginas" por último. */
    public static function ordemDePrioridade(array $campos): array
    {
        $ordem = [];
        $redacao = [];
        foreach ($campos as $c) {
            if (! self::ehFato($c) && ! self::ehRedacao($c)) {
                continue;
            }
            $pid = $c['pagina']['id'];
            if (! array_key_exists($pid, $redacao)) {
                $redacao[$pid] = 0;
                $ordem[] = $pid;
            }
            if (self::ehRedacao($c)) {
                $redacao[$pid]++;
            }
        }
        $home = in_array('home', $ordem, true) ? 'home' : (array_values(array_filter($ordem, fn ($id) => $id !== 'global'))[0] ?? null);
        $meio = array_values(array_filter($ordem, fn ($id) => $id !== $home && $id !== 'global'));
        usort($meio, fn ($a, $b) => $redacao[$b] <=> $redacao[$a]);

        return [...($home ? [$home] : []), ...$meio, ...(in_array('global', $ordem, true) ? ['global'] : [])];
    }

    private static function gruposDeFato(array $campos): array
    {
        $grupos = [];
        foreach ($campos as $c) {
            if (! self::ehFato($c)) {
                continue;
            }
            $id = Chaves::secaoId($c);
            $grupos[$id] ??= ['grupoId' => $id, 'paginaId' => $c['pagina']['id'], 'campos' => []];
            $grupos[$id]['campos'][] = $c;
        }

        return array_values($grupos);
    }

    private static function descreverPaginas(array $campos, array $paginas, array $grupos): string
    {
        return implode("\n\n", array_map(function ($pid) use ($campos, $grupos) {
            $cs = array_values(array_filter($campos, fn ($c) => $c['pagina']['id'] === $pid));
            $nome = $cs[0]['pagina']['nome'] ?? $pid;
            $red = array_map(fn ($c) => "  - {$c['secao']['nome']}: {$c['campo']['n']}", array_filter($cs, [self::class, 'ehRedacao']));
            $gs = array_map(fn ($g) => "  - grupo {$g['grupoId']} ({$g['campos'][0]['secao']['nome']}): ".implode('; ', array_map(
                fn ($c) => $c['destinoFato'] ? "endereço do link \"{$c['campo']['n']}\"" : $c['campo']['n'], $g['campos'])),
                array_filter($grupos, fn ($g) => $g['paginaId'] === $pid));

            return "Página {$pid} ({$nome})\n Textos a escrever:\n".(implode("\n", $red) ?: '  (nenhum)')."\n Grupos de dados:\n".(implode("\n", $gs) ?: '  (nenhum)');
        }, $paginas));
    }

    /** @return array{perguntas: array, foraDoLimite: array, uso: array} */
    public static function gerar(array $campos, array $perfil, ClienteIA $ia, int $limite = 20): array
    {
        $paginas = self::ordemDePrioridade($campos);
        $grupos = self::gruposDeFato($campos);
        $uso = [];
        $resposta = ['paginas' => []];
        if ($paginas) {
            $esquema = Esquema::obj(['paginas' => Esquema::lista(Esquema::obj([
                'paginaId' => Esquema::str(),
                'contexto' => Esquema::lista(Esquema::obj(['texto' => Esquema::str(), 'respondidaPeloPerfil' => Esquema::bool()])),
                'grupos' => Esquema::lista(Esquema::obj(['grupoId' => Esquema::str(), 'texto' => Esquema::str()])),
            ]))]);
            $usuario = "Perfil da empresa:\n".(! empty($perfil['resumo']) ? "Resumo: {$perfil['resumo']}\n" : '').Perfil::texto($perfil)
                ."\n\nPáginas do site:\n".self::descreverPaginas($campos, $paginas, $grupos);
            $r = $ia->gerarJSON(new Pedido('perguntas', self::SISTEMA, $usuario, $esquema));
            $uso[] = $r['uso'];
            $resposta = $r['dados'];
        }

        $nomes = [];
        foreach ($campos as $c) {
            $nomes[$c['pagina']['id']] ??= $c['pagina']['nome'];
        }
        $chave = fn (string $t) => mb_strtolower(trim(preg_replace('/\s*\(.*\)\s*$/u', '', self::id($t))));
        $todas = [];
        foreach ($paginas as $n => $pid) {
            $daIA = null;
            foreach ($resposta['paginas'] as $x) {
                $k = $chave($x['paginaId']);
                if ($k === mb_strtolower($pid) || $k === mb_strtolower($nomes[$pid] ?? '')) {
                    $daIA = $x;
                    break;
                }
            }
            if (! $daIA && count($resposta['paginas']) === count($paginas)) {
                $daIA = $resposta['paginas'][$n];
            }
            $i = 0;
            $daPagina = array_values(array_filter($grupos, fn ($g) => $g['paginaId'] === $pid));
            $textosIA = $daIA['grupos'] ?? [];
            foreach ($daPagina as $posicao => $g) {
                $i++;
                $texto = '';
                foreach ($textosIA as $x) {
                    if ($chave($x['grupoId']) === mb_strtolower($g['grupoId'])) {
                        $texto = trim($x['texto']);
                        break;
                    }
                }
                if ($texto === '' && count($textosIA) === count($daPagina)) {
                    $texto = trim($textosIA[$posicao]['texto']);
                }
                $todas[] = [
                    'id' => "{$pid}:3:{$i}", 'camada' => 3, 'paginaId' => $pid, 'fkeys' => array_column($g['campos'], 'fkey'),
                    'texto' => $texto !== '' ? $texto : 'Informe, por favor: '.implode(', ', array_map(fn ($c) => $c['campo']['n'], $g['campos'])).'.',
                    'pedeQuantidade' => (bool) array_filter($g['campos'], fn ($c) => Chaves::qtyInfo($c['campo']['q'] ?? null)['flex']),
                ];
            }
            $temRedacao = (bool) array_filter($campos, fn ($c) => $c['pagina']['id'] === $pid && self::ehRedacao($c));
            if ($temRedacao) {
                $ctx = array_slice(array_values(array_filter($daIA['contexto'] ?? [], fn ($x) => ! $x['respondidaPeloPerfil'])), 0, 3);
                foreach ($ctx as $j => $x) {
                    $todas[] = ['id' => "{$pid}:2:".($j + 1), 'camada' => 2, 'paginaId' => $pid, 'fkeys' => [], 'texto' => trim($x['texto']), 'pedeQuantidade' => false];
                }
            }
        }

        return ['perguntas' => array_slice($todas, 0, $limite), 'foraDoLimite' => array_slice($todas, $limite), 'uso' => $uso];
    }

    public static function montarBaseModelo(array $r, array $perfil, array $campos): array
    {
        $porFkey = array_column($campos, null, 'fkey');
        $base = ['perfil' => $perfil, 'contexto' => [], 'fatos' => [], 'enviarDepois' => [], 'quantidades' => [], 'paginasPuladas' => []];
        foreach ($r['perguntas'] as $p) {
            if ($p['camada'] === 2) {
                $base['contexto'][] = ['paginaId' => $p['paginaId'], 'pergunta' => $p['texto'], 'resposta' => ''];

                continue;
            }
            foreach ($p['fkeys'] as $fkey) {
                $c = $porFkey[$fkey] ?? null;
                if (! $c) {
                    continue;
                }
                if (Chaves::qtyInfo($c['campo']['q'] ?? null)['flex']) {
                    $base['quantidades'][$fkey] = 1;
                }
                foreach (Chaves::listarItens($c, $base['quantidades'][$fkey] ?? null) as $ikey) {
                    $base['fatos'][$c['destinoFato'] ? "{$ikey}.u" : $ikey] = '';
                }
            }
        }
        foreach ($r['foraDoLimite'] as $p) {
            if ($p['camada'] !== 3) {
                continue;
            }
            foreach ($p['fkeys'] as $fkey) {
                if (! ($porFkey[$fkey]['destinoFato'] ?? false)) {
                    $base['enviarDepois'][] = $fkey;
                }
            }
        }

        return $base;
    }
}
