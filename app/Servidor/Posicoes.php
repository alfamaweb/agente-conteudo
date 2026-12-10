<?php

namespace App\Servidor;

use App\Models\Projeto;
use App\Motor\IA\ClienteIA;
use App\Motor\Layout\Posicoes as Localizar;
use App\Motor\Mapa\Chaves;
use Illuminate\Support\Facades\Cache;

/**
 * Posições dos textos no print, achadas pela IA quando o mapa não traz "pos".
 * Ficam em posicoes.json, uma entrada por seção (também quando nada foi achado, para não perguntar de novo).
 */
final class Posicoes
{
    public const LIMITE = 3 * 1024 * 1024;

    private static function arquivo(Projeto $p): string
    {
        return "{$p->dir}/posicoes-v2.json";
    }

    /** @return array<string, array<string, array<int, array>>> secaoId => fkey => posições */
    public static function ler(Projeto $p): array
    {
        $arq = self::arquivo($p);

        return is_file($arq) ? (json_decode((string) file_get_contents($arq), true) ?: []) : [];
    }

    /** Campos de texto e botão da seção que o mapa não posiciona. */
    public static function semPosicao(Projeto $p, string $secaoId): array
    {
        $quantidades = Fluxo::base($p)['quantidades'] ?? [];
        $out = [];
        foreach (Chaves::listarCampos($p->schema()) as $c) {
            $f = $c['campo'];
            if (Chaves::secaoId($c) !== $secaoId || ! in_array($f['k'], ['T', 'B'], true) || ! empty($f['pos']) || ! empty($f['posItens']) || trim((string) ($f['ex'] ?? '')) === '') {
                continue;
            }
            $out[] = ['fkey' => $c['fkey'], 'nome' => $f['n'], 'k' => $f['k'], 'exemplo' => mb_substr(trim($f['ex']), 0, 200),
                'itens' => min(Localizar::MAX_ITENS, Chaves::quantidadeItens($c, $quantidades[$c['fkey']] ?? null))];
        }

        return $out;
    }

    public static function precisa(Projeto $p, string $secaoId): bool
    {
        return ! array_key_exists($secaoId, self::ler($p)) && self::semPosicao($p, $secaoId) !== [];
    }

    /** @return array<string, array<int, array>> fkey => posições */
    public static function localizar(Projeto $p, ClienteIA $ia, string $secaoId, string $jpeg): array
    {
        if (strlen($jpeg) > self::LIMITE || ! str_starts_with($jpeg, "\xFF\xD8\xFF")) {
            throw new \InvalidArgumentException('Print da seção inválido.');
        }
        [$pg, $n] = array_pad(explode('.', $secaoId, 2), 2, '');
        $pagina = collect($p->schema()['pages'])->firstWhere('id', $pg);
        $secao = $pagina['secoes'][(int) $n - 1] ?? null;
        if (! $secao || ! isset($secao['y'], $secao['h'])) {
            throw new \InvalidArgumentException('Parte da página desconhecida.');
        }

        return Cache::lock("posicoes:{$p->id}:{$secaoId}", 120)->block(100, function () use ($p, $ia, $secaoId, $jpeg, $pagina, $secao) {
            $salvas = self::ler($p);
            if (array_key_exists($secaoId, $salvas)) {
                return $salvas[$secaoId];
            }
            $achadas = Localizar::localizar($ia, self::semPosicao($p, $secaoId), base64_encode($jpeg), (float) $pagina['W'], (float) $secao['y'], (float) $secao['h']);
            $salvas = self::ler($p);
            $salvas[$secaoId] = $achadas;
            file_put_contents(self::arquivo($p), json_encode($salvas, JSON_UNESCAPED_UNICODE));

            return $achadas;
        });
    }
}
