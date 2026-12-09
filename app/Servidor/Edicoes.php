<?php

namespace App\Servidor;

use App\Models\Aprovacao;
use App\Models\Edicao;
use App\Models\Projeto;
use App\Motor\Gerar\Secao;
use App\Motor\Gerar\Seo;
use App\Motor\Mapa\Chaves;

/** Edições e ajustes ficam por cima do texto gerado e nunca são apagados ao gerar de novo. Também guarda as aprovações. */
final class Edicoes
{
    /** @return array<string, array> por ikey */
    public static function ler(Projeto $p): array
    {
        return $p->edicoes()->get()->mapWithKeys(fn (Edicao $e) => [$e->ikey => array_filter([
            'texto' => $e->texto, 'destino' => $e->destino, 'origem' => $e->origem, 'porque' => $e->porque,
            'situacao' => $e->situacao, 'alertas' => $e->alertas, 'em' => $e->updated_at?->toISOString(),
        ], fn ($v) => $v !== null)])->all();
    }

    /** @param array{texto: string, destino?: ?string, origem: string, porque?: ?string} $e */
    public static function salvar(Projeto $p, array $ctx, string $ikey, array $e): array
    {
        $campo = null;
        foreach ($ctx['campos'] as $c) {
            if (in_array($ikey, Chaves::listarItens($c, $ctx['base']['quantidades'][$c['fkey']] ?? null), true)) {
                $campo = $c;
                break;
            }
        }
        if (! $campo) {
            throw new \RuntimeException("campo {$ikey} não está no mapa");
        }
        if (! in_array($campo['campo']['k'], ['T', 'B'], true) || ! $campo['limiteValido']) {
            throw new \RuntimeException('Este campo não é um texto editável.');
        }
        $id = Chaves::secaoId($campo);
        $texto = trim($e['texto']);
        $destino = $e['destino'] ?? null;
        $av = Secao::avaliarTexto($campo, $ikey, $texto, $destino, $e['porque'] ?? null, Secao::fontes($ctx),
            Chaves::paginasDoSite($ctx['schema']), Secao::itensDaSecao($ctx, $id), Seo::palavraDoItem($ctx, $campo, $ikey));
        Edicao::updateOrCreate(['projeto_id' => $p->id, 'ikey' => $ikey], [
            'texto' => $texto, 'destino' => $destino, 'origem' => $e['origem'], 'porque' => $e['porque'] ?? null,
            'situacao' => $av['situacao'], 'alertas' => $av['alertas'],
        ]);

        return self::ler($p)[$ikey];
    }

    public static function descartar(Projeto $p, string $ikey): void
    {
        $p->edicoes()->where('ikey', $ikey)->delete();
    }

    public static function aplicar(array $resultados, array $edicoes): array
    {
        return array_map(function ($r) use ($edicoes) {
            $r['campos'] = array_map(function ($c) use ($edicoes) {
                $e = $edicoes[$c['ikey']] ?? null;
                if (! $e) {
                    return $c;
                }
                $c['texto'] = $e['texto'];
                if (array_key_exists('destino', $e)) {
                    $c['destino'] = $e['destino'];
                }
                $c['porque'] = $e['porque'] ?? ($c['porque'] ?? null);
                $c['situacao'] = $e['situacao'];
                $c['alertas'] = $e['alertas'];

                return $c;
            }, $r['campos']);

            return $r;
        }, $resultados);
    }

    /** @return string[] ids das seções aprovadas */
    public static function aprovacoes(Projeto $p): array
    {
        return $p->aprovacoes()->orderBy('id')->pluck('secao_id')->all();
    }

    public static function aprovar(Projeto $p, string $id): void
    {
        Aprovacao::firstOrCreate(['projeto_id' => $p->id, 'secao_id' => $id]);
    }

    public static function desaprovar(Projeto $p, string $id): void
    {
        $p->aprovacoes()->where('secao_id', $id)->delete();
    }
}
