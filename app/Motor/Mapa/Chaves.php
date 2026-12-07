<?php

namespace App\Motor\Mapa;

/**
 * Chaves e quantidades, idênticas às do formulário do Mapa (assets/app.js: qtyInfo, fkey, ikey).
 * Um "campo do mapa" é um array: fkey, pagina, secaoIdx, secao, campoIdx, campo, limiteValido.
 */
final class Chaves
{
    /** @return array{flex: bool, max: int|float, init: int} */
    public static function qtyInfo(?string $q): array
    {
        $s = mb_strtolower((string) $q);
        $n = preg_match('/\d+/', $s, $m) ? (int) $m[0] : 1;
        $flex = preg_match('/\bpor\b|quant|at[eé]\s/u', $s) && ! preg_match('/escolhid/u', $s);
        $upto = preg_match('/at[eé]\s*\d+/u', $s) ? $n : null;

        return ['flex' => (bool) $flex, 'max' => $flex ? ($upto ?? INF) : $n, 'init' => $flex ? 1 : $n];
    }

    public static function limiteValido(array $c): bool
    {
        if ($c['k'] !== 'T' && $c['k'] !== 'B') {
            return true;
        }

        return is_numeric($c['min'] ?? null) && is_numeric($c['max'] ?? null) && $c['min'] >= 0 && $c['max'] > $c['min'];
    }

    public static function listarCampos(array $schema): array
    {
        $out = [];
        foreach ($schema['pages'] as $pagina) {
            foreach ($pagina['secoes'] as $si => $secao) {
                foreach ($secao['campos'] ?? [] as $fi => $campo) {
                    if ($campo['k'] === 'A') {
                        continue;
                    }
                    $out[] = [
                        'fkey' => $pagina['id'].'.'.($si + 1).'.'.($fi + 1),
                        'pagina' => $pagina, 'secaoIdx' => $si + 1, 'secao' => $secao, 'campoIdx' => $fi + 1, 'campo' => $campo,
                        'limiteValido' => self::limiteValido($campo),
                    ];
                }
            }
        }

        return $out;
    }

    public static function quantidadeItens(array $c, int|float|null $quantidade = null): int
    {
        $q = self::qtyInfo($c['campo']['q'] ?? null);
        if (! $q['flex']) {
            return $q['init'];
        }
        $n = $quantidade && $quantidade > 0 ? (int) floor($quantidade) : $q['init'];

        return (int) max(1, min($n, $q['max']));
    }

    /** @return string[] */
    public static function listarItens(array $c, int|float|null $quantidade = null): array
    {
        $n = self::quantidadeItens($c, $quantidade);

        return array_map(fn ($i) => $c['fkey'].'.'.$i, range(1, $n));
    }

    /** Páginas que um botão pode abrir: as do mapa (menos a de partes comuns) e as que os botões do layout citam, como "Empreendimentos". */
    public static function paginasDoSite(array $schema): array
    {
        $nomes = [];
        foreach ($schema['pages'] as $p) {
            if (($p['id'] ?? '') !== 'global') {
                $nomes[] = $p['nome'];
            }
            foreach ($p['secoes'] as $s) {
                foreach ($s['campos'] ?? [] as $f) {
                    if (($f['k'] ?? '') === 'B' && ($f['lk']['t'] ?? null) === 'int' && trim((string) ($f['lk']['d'] ?? '')) !== '') {
                        $nomes[] = trim($f['lk']['d']);
                    }
                }
            }
        }

        return array_values(array_unique($nomes));
    }

    public static function secaoId(array $c): string
    {
        return $c['pagina']['id'].'.'.$c['secaoIdx'];
    }
}
