<?php

namespace App\Motor\Gerar;

use App\Motor\IA\ClienteIA;
use App\Motor\IA\ErroCotaEsgotada;
use App\Motor\Mapa\Chaves;

/**
 * Fila retomável de seções: uma por vez, cada seção gravada assim que termina.
 * Rodar de novo pula as seções prontas cujas entradas não mudaram (mesmo hash).
 */
final class Executar
{
    private const MAX_JA_ESCRITO = 15;

    /** Seções com campos, na ordem do mapa, com "Em todas as páginas" por último. */
    public static function ordemDasSecoes(array $schema, array $paginas = []): array
    {
        $ids = array_column($schema['pages'], 'id');
        $invalidas = array_diff($paginas, $ids);
        if ($invalidas) {
            throw new \InvalidArgumentException('Página não encontrada no mapa: '.implode(', ', $invalidas).'.');
        }
        $comCampos = array_flip(array_map([Chaves::class, 'secaoId'], Chaves::listarCampos($schema)));
        $ordem = [...array_filter($schema['pages'], fn ($p) => $p['id'] !== 'global'), ...array_filter($schema['pages'], fn ($p) => $p['id'] === 'global')];
        $out = [];
        foreach ($ordem as $p) {
            if ($paginas && ! in_array($p['id'], $paginas, true)) {
                continue;
            }
            foreach (array_keys($p['secoes']) as $i) {
                $id = $p['id'].'.'.($i + 1);
                if (isset($comCampos[$id])) {
                    $out[] = $id;
                }
            }
        }

        return $out;
    }

    private static function rotulo(array $schema, string $id): string
    {
        [$pid, $si] = explode('.', $id);
        foreach ($schema['pages'] as $p) {
            if ($p['id'] === $pid) {
                return $p['nome'].' / '.($p['secoes'][(int) $si - 1]['nome'] ?? $si);
            }
        }

        return "{$pid} / {$si}";
    }

    /** Valores por ikey, quantidades e fkeys a enviar depois, para a exportação no formato do formulário. */
    public static function montarEntrada(array $schema, array $campos, array $base, array $resultados): array
    {
        $valores = [];
        $situacoes = [];
        foreach ($resultados as $r) {
            foreach ($r['campos'] as $c) {
                $valores[$c['ikey']] = ['ikey' => $c['ikey'], 'texto' => $c['texto'] ?? null, 'destino' => $c['destino'] ?? null, 'situacao' => $c['situacao']];
                $situacoes[$c['fkey']][] = $c['situacao']['tipo'];
            }
        }
        $enviarDepois = array_flip($base['enviarDepois']);
        foreach ($campos as $c) {
            $s = $situacoes[$c['fkey']] ?? null;
            if ($s && count($s) === count(Chaves::listarItens($c, $base['quantidades'][$c['fkey']] ?? null)) && ! array_diff($s, ['depois'])) {
                $enviarDepois[$c['fkey']] = true;
            }
        }

        return ['schema' => $schema, 'valores' => $valores, 'quantidades' => $base['quantidades'], 'enviarDepois' => $enviarDepois];
    }

    /**
     * @param  callable(string): ?array  $lerSecao  resultado salvo de uma seção (ou null)
     * @param  callable(array): void  $gravarSecao  grava o resultado assim que a seção termina
     * @param  callable(string): void|null  $aoIniciarSecao
     * @return array{resultados: array, parouPorCota: bool}
     */
    public static function executar(array $schema, array $campos, array $base, ClienteIA $ia, callable $lerSecao, callable $gravarSecao, ?callable $aoIniciarSecao = null): array
    {
        $resultados = [];
        $parouPorCota = false;
        foreach (self::ordemDasSecoes($schema) as $id) {
            $jaEscrito = [];
            foreach ($resultados as $r) {
                if ($r['status'] !== 'pronta') {
                    continue;
                }
                foreach ($r['campos'] as $c) {
                    if (! empty($c['texto'])) {
                        $jaEscrito[] = self::rotulo($schema, $r['secaoId']).': '.$c['texto'];
                        break;
                    }
                }
            }
            $ctx = ['schema' => $schema, 'campos' => $campos, 'base' => $base, 'jaEscrito' => array_slice($jaEscrito, -self::MAX_JA_ESCRITO)];
            $salvo = $lerSecao($id);
            if (($salvo['status'] ?? null) === 'pronta' && ($salvo['hashEntrada'] ?? null) === Secao::hashEntrada($ctx, $id, $ia->modelo())) {
                $resultados[] = $salvo;

                continue;
            }
            if ($aoIniciarSecao) {
                $aoIniciarSecao($id);
            }
            try {
                $r = Secao::gerar($ctx, $id, $ia);
                $gravarSecao($r);
                $resultados[] = $r;
            } catch (ErroCotaEsgotada) {
                $parouPorCota = true;
                break;
            }
        }

        return ['resultados' => $resultados, 'parouPorCota' => $parouPorCota];
    }
}
