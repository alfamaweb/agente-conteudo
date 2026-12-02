<?php

namespace App\Motor\IA;

use App\Motor\Json;

/** Preços por milhão de tokens ficam em config/agente/precos.json, nunca no código. */
final class Precos
{
    public static function carregar(?string $caminho = null): array
    {
        return Json::lerArquivo($caminho ?? config_path('agente/precos.json'), ['conferido' => false, 'modeloReferencia' => '', 'modelos' => []]);
    }

    public static function custo(array $t, string $modelo, array $u): ?float
    {
        $p = $t['modelos'][$modelo] ?? null;
        if (! $p) {
            return null;
        }

        return ($u['entrada'] * $p['entrada'] + $u['saida'] * $p['saida'] + $u['cacheLeitura'] * $p['cacheLeitura'] + $u['cacheEscrita'] * $p['cacheEscrita']) / 1e6;
    }
}
