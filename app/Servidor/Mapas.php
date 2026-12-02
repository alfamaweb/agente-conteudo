<?php

namespace App\Servidor;

use App\Models\Projeto;
use App\Motor\Mapa\ErroPacote;
use App\Motor\Mapa\Pacote;
use Illuminate\Support\Facades\Cache;

/**
 * Mapas prontos: cada pacote-<cliente>.zip colocado na pasta mapas/ vira um projeto automaticamente.
 * Um mapa com conteúdo novo (hash diferente) vira um projeto novo, porque as chaves dos campos são posicionais.
 */
final class Mapas
{
    /** @return array{criados: Projeto[], erros: array} */
    public static function sincronizar(?string $pasta = null): array
    {
        $pasta ??= config('agente.mapas');
        $res = ['criados' => [], 'erros' => []];
        if (! is_dir($pasta)) {
            return $res;
        }

        return Cache::lock('sincronizar-mapas', 60)->block(30, function () use ($pasta, $res) {
            $arquivos = array_values(array_filter(scandir($pasta), fn ($n) => str_ends_with(strtolower($n), '.zip')));
            sort($arquivos);
            foreach ($arquivos as $arquivo) {
                $caminho = "{$pasta}/{$arquivo}";
                $hash = hash_file('sha256', $caminho);
                if (Projeto::where('origem_hash', $hash)->exists()) {
                    continue;
                }
                try {
                    $schema = Pacote::ler($caminho)['schema'];
                    $atualizado = Projeto::where('origem_arquivo', $arquivo)->exists();
                    $nome = (($schema['site'] ?? '') ?: preg_replace('/\.zip$/i', '', $arquivo)).($atualizado ? ' (mapa atualizado)' : '');
                    $res['criados'][] = Projeto::criar($nome, file_get_contents($caminho), ['arquivo' => $arquivo, 'hash' => $hash]);
                } catch (\Throwable $e) {
                    $res['erros'][] = ['arquivo' => $arquivo, 'motivo' => $e instanceof ErroPacote ? implode(' · ', $e->problemas) : $e->getMessage()];
                }
            }

            return $res;
        });
    }
}
