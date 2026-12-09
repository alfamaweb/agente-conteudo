<?php

namespace App\Motor\Gerar;

use App\Motor\Base\Perfil;
use App\Motor\IA\ClienteIA;
use App\Motor\IA\ErroCotaEsgotada;
use App\Motor\IA\Esquema;
use App\Motor\IA\Pedido;
use App\Motor\Json;
use App\Motor\Mapa\Chaves;
use App\Motor\Validar\Invencao;
use App\Motor\Validar\Validar;

/**
 * Gera uma seção: fatos vêm da base, redação vem da IA (uma chamada por seção), o código valida e corrige.
 * Contexto: schema, campos (classificados), base, jaEscrito.
 * Campo gerado: ikey, fkey, texto?, destino?, porque?, situacao {tipo: ok|revisar|vazio|depois, motivo?}, alertas.
 */
final class Secao
{
    private static function camposDaSecao(array $ctx, string $id): array
    {
        return array_values(array_filter($ctx['campos'], fn ($c) => Chaves::secaoId($c) === $id));
    }

    private static function pulada(array $ctx, string $paginaId): bool
    {
        return in_array($paginaId, $ctx['base']['paginasPuladas'] ?? [], true);
    }

    public static function fontes(array $ctx): array
    {
        $b = $ctx['base'];
        $out = [Perfil::texto($b['perfil']), $b['perfil']['resumo'] ?? ''];
        foreach ($b['contexto'] as $c) {
            if (! self::pulada($ctx, $c['paginaId'])) {
                $out[] = $c['resposta'];
            }
        }
        array_push($out, ...array_values($b['fatos']));
        foreach ($ctx['schema']['pages'] as $p) {
            $out[] = $p['nome'];
            foreach ($p['secoes'] as $s) {
                $out[] = $s['nome'];
            }
        }

        return array_values(array_filter($out, fn ($x) => (string) $x !== ''));
    }

    public static function hashEntrada(array $ctx, string $id, string $modelo): string
    {
        $cs = self::camposDaSecao($ctx, $id);
        $paginaId = $cs[0]['pagina']['id'] ?? explode('.', $id)[0];
        $prefixo = "{$id}.";
        $doPrefixo = function (array $o) use ($prefixo) {
            $r = array_filter($o, fn ($k) => str_starts_with((string) $k, $prefixo), ARRAY_FILTER_USE_KEY);
            ksort($r);

            return Json::objeto($r);
        };
        $depois = array_values(array_filter($ctx['base']['enviarDepois'], fn ($f) => str_starts_with($f, $prefixo)));
        sort($depois);
        $dados = [
            'modelo' => $modelo,
            'perfil' => $ctx['base']['perfil'],
            'pulada' => self::pulada($ctx, $paginaId),
            'contexto' => array_values(array_filter($ctx['base']['contexto'], fn ($c) => $c['paginaId'] === $paginaId)),
            'fatos' => $doPrefixo($ctx['base']['fatos']),
            'quantidades' => $doPrefixo($ctx['base']['quantidades']),
            'enviarDepois' => $depois,
            'campos' => array_map(fn ($c) => ['fkey' => $c['fkey'], 'classificacao' => $c['classificacao'], 'campo' => $c['campo']], $cs),
        ];
        $alvo = Seo::alvo($ctx, $paginaId);
        if ($alvo && str_starts_with($alvo, $prefixo)) {
            $dados['palavraChave'] = [$alvo, $ctx['base']['palavrasChave'][$paginaId]];
        }

        return hash('sha256', Json::texto($dados, false));
    }

    public static function itensDaSecao(array $ctx, string $id): int
    {
        $n = 1;
        foreach (self::camposDaSecao($ctx, $id) as $c) {
            $n = max($n, count(Chaves::listarItens($c, $ctx['base']['quantidades'][$c['fkey']] ?? null)));
        }

        return $n;
    }

    /** Validação de um texto gerado (tamanho → destino → invenção → vazamento), igual na geração e nos ajustes. */
    public static function avaliarTexto(array $campo, string $ikey, string $texto, ?string $destino, ?string $porque, array $fontes, array $nomesPaginas, int $itensNaSecao, ?string $palavraChave = null): array
    {
        $f = $campo['campo'];
        $motivos = [];
        $tam = Validar::tamanho($texto, (int) $f['min'], (int) $f['max']);
        if (! $tam['ok']) {
            $motivos[] = $tam['motivo'];
        }
        if ($f['k'] === 'B' && ($f['lk']['t'] ?? null) === 'int' && trim((string) $destino) === '' && in_array($f['lk']['d'] ?? null, $nomesPaginas, true)) {
            $destino = $f['lk']['d'];
        }
        if ($f['k'] === 'B' && ! empty($f['lk'])) {
            $d = Validar::destino($f['lk'], $destino, $nomesPaginas);
            if (! $d['ok']) {
                $motivos[] = $d['motivo'];
            }
        }
        $inv = Invencao::conferir($texto, $fontes, $itensNaSecao);
        if ($inv['inventados']) {
            $motivos[] = 'possível fato inventado: '.implode(', ', $inv['inventados']);
        }
        if (Validar::vazouExemplo($texto, $f['ex'] ?? null)) {
            $motivos[] = 'texto copiado do exemplo do mapa';
        }
        if ($palavraChave && ! Seo::contem($texto, $palavraChave)) {
            $motivos[] = Seo::motivo($palavraChave);
        }
        $r = ['ikey' => $ikey, 'fkey' => $campo['fkey'], 'texto' => $texto, 'porque' => $porque];
        if ($destino !== null) {
            $r['destino'] = $destino;
        }
        $r['situacao'] = $motivos ? ['tipo' => 'revisar', 'motivo' => $motivos[0]] : ['tipo' => 'ok'];
        $r['alertas'] = array_map(fn ($n) => "conferir nome: {$n}", $inv['nomesAConferir']);

        return $r;
    }

    private static function comTentativas(int $n, callable $fn): mixed
    {
        $ultimo = null;
        for ($i = 0; $i <= $n; $i++) {
            try {
                return $fn();
            } catch (ErroCotaEsgotada $e) {
                throw $e;
            } catch (\Throwable $e) {
                $ultimo = $e;
            }
        }
        throw $ultimo;
    }

    public static function gerar(array $ctx, string $id, ClienteIA $ia, ?array $cfg = null): array
    {
        $cfg ??= ['tentativasCorrecao' => config('agente.tentativas_correcao', 2), 'tentativasIA' => config('agente.tentativas_ia', 2)];
        $cs = self::camposDaSecao($ctx, $id);
        $hash = self::hashEntrada($ctx, $id, $ia->modelo());
        $pagina = $cs[0]['pagina'] ?? null;
        $secao = $cs[0]['secao'] ?? null;
        $paginaPulada = $pagina ? self::pulada($ctx, $pagina['id']) : false;
        $b = $ctx['base'];
        $uso = [];
        $saida = [];
        $paraIA = [];
        $imagens = [];
        $fatosDaSecao = [];
        $itensNaSecao = 1;
        $todasChaves = [];

        foreach ($cs as $c) {
            $itens = Chaves::listarItens($c, $b['quantidades'][$c['fkey']] ?? null);
            array_push($todasChaves, ...$itens);
            $itensNaSecao = max($itensNaSecao, count($itens));
            $depoisCampo = $paginaPulada || in_array($c['fkey'], $b['enviarDepois'], true);
            foreach ($itens as $ikey) {
                $novo = fn (array $s, array $extra = []) => ['ikey' => $ikey, 'fkey' => $c['fkey'], 'situacao' => $s, 'alertas' => []] + $extra;
                if ($c['classificacao'] === 'automatico') {
                    continue;
                }
                if ($c['classificacao'] === 'arquivo') {
                    $saida[$ikey] = $novo(['tipo' => 'vazio']);
                    $imagens[] = ['ikey' => $ikey, 'campo' => $c];

                    continue;
                }
                if ($c['classificacao'] === 'fato') {
                    $valor = trim((string) ($b['fatos'][$ikey] ?? ''));
                    if ($depoisCampo || $valor === '') {
                        $saida[$ikey] = $novo(['tipo' => 'depois']);

                        continue;
                    }
                    $fatosDaSecao[] = ['nome' => $c['campo']['n'], 'valor' => $valor];
                    $s = ['tipo' => 'ok'];
                    if ($c['campo']['k'] === 'T' && $c['limiteValido']) {
                        $t = Validar::tamanho($valor, (int) $c['campo']['min'], (int) $c['campo']['max']);
                        if (! $t['ok']) {
                            $s = ['tipo' => 'revisar', 'motivo' => $t['motivo']];
                        }
                    }
                    if ($c['campo']['k'] === 'L') {
                        $d = Validar::dado($c['campo'], $valor);
                        if (! $d['ok']) {
                            $s = ['tipo' => 'revisar', 'motivo' => $d['motivo']];
                        }
                    }
                    $saida[$ikey] = $novo($s, ['texto' => $valor]);

                    continue;
                }
                if (! $c['limiteValido']) {
                    $saida[$ikey] = $novo(['tipo' => 'revisar', 'motivo' => 'limite inválido no mapa']);

                    continue;
                }
                $paraIA[] = ['ikey' => $ikey, 'campo' => $c];
            }
        }

        $ordem = array_flip($todasChaves);
        $resultado = function (string $status, array $sugestoes = [], ?string $erro = null) use (&$saida, &$uso, $id, $hash, $ordem) {
            $campos = array_values($saida);
            usort($campos, fn ($a, $z) => ($ordem[$a['ikey']] ?? 0) <=> ($ordem[$z['ikey']] ?? 0));
            $r = ['secaoId' => $id, 'status' => $status];
            if ($erro) {
                $r['erro'] = $erro;
            }

            return $r + ['campos' => $campos, 'sugestoesImagem' => $sugestoes, 'uso' => $uso, 'hashEntrada' => $hash];
        };

        if (! $paraIA || ! $pagina || ! $secao) {
            return $resultado('pronta');
        }

        $alvoSeo = Seo::alvo($ctx, $pagina['id']);
        $palavra = $alvoSeo && isset(array_flip(array_column($paraIA, 'ikey'))[$alvoSeo]) ? $b['palavrasChave'][$pagina['id']] : null;
        $pedido = Prompts::secao([
            'pagina' => $pagina, 'secao' => $secao['nome'],
            'contexto' => $paginaPulada ? [] : array_values(array_filter($b['contexto'], fn ($c) => $c['paginaId'] === $pagina['id'] && trim($c['resposta']) !== '')),
            'fatos' => $fatosDaSecao, 'itens' => $paraIA, 'imagens' => $imagens,
            'paginasValidas' => Chaves::paginasDoSite($ctx['schema']), 'jaEscrito' => $ctx['jaEscrito'],
            'palavraChave' => $palavra ? ['ikey' => $alvoSeo, 'busca' => $palavra, 'regiao' => $b['perfil']['regiao'] ?? ''] : null,
        ]);
        $sistemaContexto = "Sobre a empresa:\n".(! empty($b['perfil']['resumo']) ? $b['perfil']['resumo']."\n\n" : '').Perfil::texto($b['perfil']);
        $chamar = function (string $tipo, string $usuario, array $esquema) use ($ia, $cfg, $sistemaContexto, &$uso) {
            $r = self::comTentativas($cfg['tentativasIA'], fn () => $ia->gerarJSON(new Pedido($tipo, Prompts::REGRAS_REDACAO, $usuario, $esquema, $sistemaContexto)));
            $uso[] = $r['uso'];

            return $r['dados'];
        };
        $esqSecao = Esquema::obj([
            'campos' => Esquema::lista(Esquema::obj(['chave' => Esquema::str(), 'texto' => Esquema::str(), 'destino' => Esquema::str(''), 'porque' => Esquema::str()])),
            'sugestoesImagem' => Esquema::lista(Esquema::obj(['chave' => Esquema::str(), 'sugestao' => Esquema::str()])),
        ]);
        $esqCorrecao = Esquema::obj(['campos' => Esquema::lista(Esquema::obj(['chave' => Esquema::str(), 'texto' => Esquema::str()]))]);

        $escritos = [];
        $sugestoes = [];
        $pedidas = array_flip(array_column($paraIA, 'ikey'));
        $chavesImagem = array_flip(array_column($imagens, 'ikey'));
        $erroIA = null;
        $faltam = function () use ($paraIA, &$escritos) {
            return array_values(array_filter($paraIA, fn ($i) => ! isset($escritos[$i['ikey']])));
        };
        for ($t = 0; $t <= $cfg['tentativasIA'] && $faltam(); $t++) {
            try {
                $usuario = $t === 0 ? $pedido : $pedido."\n\nAtenção: responda também estas chaves que faltaram: ".implode(', ', array_column($faltam(), 'ikey'));
                $r = $chamar('secao', $usuario, $esqSecao);
                foreach ($r['campos'] as $x) {
                    if (isset($pedidas[$x['chave']]) && ! isset($escritos[$x['chave']])) {
                        $escritos[$x['chave']] = $x;
                    }
                }
                if (! $sugestoes) {
                    foreach ($r['sugestoesImagem'] as $s) {
                        if (isset($chavesImagem[$s['chave']])) {
                            $sugestoes[] = ['ikey' => $s['chave'], 'sugestao' => $s['sugestao']];
                        }
                    }
                }
            } catch (ErroCotaEsgotada $e) {
                throw $e;
            } catch (\Throwable $e) {
                $erroIA = $e->getMessage();
                break;
            }
        }
        if (! $escritos && $erroIA) {
            return $resultado('erro', [], $erroIA);
        }

        $textos = array_map(fn ($v) => trim($v['texto']), $escritos);
        for ($t = 0; $t < $cfg['tentativasCorrecao']; $t++) {
            $fora = [];
            foreach ($paraIA as $i) {
                if (! isset($textos[$i['ikey']])) {
                    continue;
                }
                $v = Validar::tamanho($textos[$i['ikey']], (int) $i['campo']['campo']['min'], (int) $i['campo']['campo']['max']);
                $semBusca = $palavra && $i['ikey'] === $alvoSeo && ! Seo::contem($textos[$i['ikey']], $palavra);
                if (! $v['ok'] || $semBusca) {
                    $fora[] = $i + ['texto' => $textos[$i['ikey']], 'n' => $v['n']] + ($semBusca ? ['busca' => $palavra] : []);
                }
            }
            if (! $fora) {
                break;
            }
            try {
                $r = $chamar('corrigir', Prompts::correcao($fora), $esqCorrecao);
                $alvo = array_flip(array_column($fora, 'ikey'));
                foreach ($r['campos'] as $x) {
                    if (isset($alvo[$x['chave']])) {
                        $textos[$x['chave']] = trim($x['texto']);
                    }
                }
            } catch (ErroCotaEsgotada $e) {
                throw $e;
            } catch (\Throwable) {
                break;
            }
        }

        $fontes = self::fontes($ctx);
        $nomesPaginas = Chaves::paginasDoSite($ctx['schema']);
        foreach ($paraIA as ['ikey' => $ikey, 'campo' => $campo]) {
            if (! isset($textos[$ikey])) {
                $saida[$ikey] = ['ikey' => $ikey, 'fkey' => $campo['fkey'], 'situacao' => ['tipo' => 'revisar', 'motivo' => 'o agente não escreveu este campo'], 'alertas' => []];

                continue;
            }
            $escrito = $escritos[$ikey];
            $destino = null;
            if ($campo['campo']['k'] === 'B') {
                $destino = $campo['destinoFato'] ? ($paginaPulada ? '' : trim((string) ($b['fatos']["{$ikey}.u"] ?? ''))) : trim((string) ($escrito['destino'] ?? ''));
            }
            $saida[$ikey] = self::avaliarTexto($campo, $ikey, $textos[$ikey], $destino, $escrito['porque'], $fontes, $nomesPaginas, $itensNaSecao, $ikey === $alvoSeo ? $palavra : null);
        }

        return $resultado('pronta', $sugestoes);
    }
}
