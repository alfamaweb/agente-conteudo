<?php

namespace App\Motor\IA;

/**
 * Uso devolvido junto com os dados: provedor, modelo, tipo, entrada, saida, cacheLeitura, cacheEscrita, custoRealUsd, ms.
 */
interface ClienteIA
{
    public function provedor(): string;

    public function modelo(): string;

    /** @return array{dados: array, uso: array} */
    public function gerarJSON(Pedido $p): array;
}
