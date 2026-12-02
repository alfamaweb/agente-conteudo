<?php

namespace App\Motor\IA;

final class Uso
{
    public static function novo(string $provedor, string $modelo, string $tipo, int $entrada = 0, int $saida = 0, int $cacheLeitura = 0, int $cacheEscrita = 0, float $custo = 0, int $ms = 0): array
    {
        return [
            'provedor' => $provedor, 'modelo' => $modelo, 'entrada' => $entrada, 'saida' => $saida,
            'cacheLeitura' => $cacheLeitura, 'cacheEscrita' => $cacheEscrita, 'custoRealUsd' => $custo, 'ms' => $ms, 'tipo' => $tipo,
        ];
    }
}
