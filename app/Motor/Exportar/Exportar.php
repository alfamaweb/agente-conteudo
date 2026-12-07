<?php

namespace App\Motor\Exportar;

use App\Motor\Json;
use App\Motor\Mapa\Chaves;

/** Linhas do respostas.csv e estado {v,c,l} do respostas.json, iguais ao buildRows/jsonText/csvText do formulário. */
final class Exportar
{
    public const COLUNAS = ['chave', 'pagina', 'secao', 'campo', 'tipo', 'item', 'valor', 'tipo_de_link', 'destino', 'arquivo_computador', 'arquivo_celular', 'situacao'];

    private const TIPO = ['I' => 'Imagem', 'T' => 'Texto', 'B' => 'Botão', 'C' => 'Ícone', 'L' => 'Dado', 'A' => 'Automático'];

    public static function textoSituacao(array $s): string
    {
        return match ($s['tipo']) {
            'ok' => 'ok',
            'vazio' => 'vazio',
            'depois' => 'a enviar depois',
            'revisar' => "revisar: {$s['motivo']}",
        };
    }

    /** @param array $e entrada de Executar::montarEntrada; 'arquivos' (opcional) traz, por ikey, o nome das imagens enviadas no zip */
    public static function linhas(array $e): array
    {
        $out = [];
        foreach (Chaves::listarCampos($e['schema']) as $c) {
            $f = $c['campo'];
            $depois = isset($e['enviarDepois'][$c['fkey']]);
            foreach (Chaves::listarItens($c, $e['quantidades'][$c['fkey']] ?? null) as $i => $ikey) {
                $v = $e['valores'][$ikey] ?? null;
                $texto = trim((string) ($v['texto'] ?? ''));
                $destino = trim((string) ($v['destino'] ?? ''));
                $r = array_fill_keys(self::COLUNAS, '');
                $r = array_merge($r, ['chave' => $ikey, 'pagina' => $c['pagina']['nome'], 'secao' => $c['secao']['nome'], 'campo' => $f['n'], 'tipo' => self::TIPO[$f['k']], 'item' => $i + 1]);
                $lk = $f['lk'] ?? null;
                if (in_array($f['k'], ['T', 'L', 'B'], true)) {
                    $r['valor'] = $texto;
                }
                if ($f['k'] === 'B') {
                    $r['tipo_de_link'] = $lk ? ($lk['t'] === 'int' ? 'interno' : 'externo') : '';
                    $r['destino'] = $destino;
                }
                $arquivos = $e['arquivos'][$ikey] ?? null;
                if ($arquivos) {
                    $r['arquivo_computador'] = $arquivos['desktop'] ?? '';
                    $r['arquivo_celular'] = $arquivos['celular'] ?? '';
                }
                if ($f['k'] === 'L' && $lk) {
                    $r['tipo_de_link'] = $lk['t'] === 'int' ? 'interno' : 'externo';
                    $r['destino'] = $r['valor'];
                }
                $sit = $arquivos && ($v['situacao']['tipo'] ?? 'vazio') === 'vazio' ? ['tipo' => 'ok'] : null;
                $sit ??= $depois ? ['tipo' => 'depois']
                    : ($v['situacao'] ?? ((($texto !== '' || $destino !== '') && in_array($f['k'], ['T', 'B', 'L'], true)) ? ['tipo' => 'ok'] : ['tipo' => 'vazio']));
                $r['situacao'] = self::textoSituacao($sit);
                $out[] = $r;
            }
        }

        return $out;
    }

    public static function estado(array $e): array
    {
        $est = ['v' => [], 'c' => [], 'l' => []];
        foreach (Chaves::listarCampos($e['schema']) as $c) {
            $fk = $c['fkey'];
            if (Chaves::qtyInfo($c['campo']['q'] ?? null)['flex'] && ! empty($e['quantidades'][$fk])) {
                $est['c'][$fk] = count(Chaves::listarItens($c, $e['quantidades'][$fk]));
            }
            if (isset($e['enviarDepois'][$fk])) {
                $est['l'][$fk] = true;
            }
            if (! in_array($c['campo']['k'], ['T', 'B', 'L'], true)) {
                continue;
            }
            foreach (Chaves::listarItens($c, $e['quantidades'][$fk] ?? null) as $ikey) {
                $v = $e['valores'][$ikey] ?? null;
                if ($v && ((string) ($v['texto'] ?? '') !== '' || (string) ($v['destino'] ?? '') !== '')) {
                    $est['v'][$ikey] = ['t' => $v['texto'] ?? '', 'u' => $v['destino'] ?? ''];
                }
            }
        }

        return array_map([Json::class, 'objeto'], $est);
    }

    public static function csv(array $linhas): string
    {
        $q = fn ($s) => '"'.str_replace(["\r\n", "\n"], ' ', str_replace('"', '""', (string) $s)).'"';

        return "\xEF\xBB\xBF".implode(';', self::COLUNAS)."\r\n".implode("\r\n", array_map(fn ($r) => implode(';', array_map(fn ($c) => $q($r[$c] ?? ''), self::COLUNAS)), $linhas));
    }

    public static function json(string $site, array $e): string
    {
        return Json::texto([
            'site' => $site, 'gerado_em' => now()->toISOString(), 'versao' => 1,
            'respostas' => self::estado($e), 'linhas' => self::linhas($e),
        ]);
    }
}
