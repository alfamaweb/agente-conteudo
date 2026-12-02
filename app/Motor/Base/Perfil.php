<?php

namespace App\Motor\Base;

use App\Motor\IA\ClienteIA;
use App\Motor\IA\Esquema;
use App\Motor\IA\Pedido;

/**
 * Camada 1 da base da empresa. Perfil: nome, ramo, regiao, sobre, oQueFaz, publico, diferencial, tom, objetivo, resumo?.
 * A base completa (base.json) tem ainda: contexto (camada 2), fatos por ikey (camada 3), enviarDepois, quantidades e paginasPuladas.
 */
final class Perfil
{
    public const CAMPOS = ['nome', 'ramo', 'regiao', 'sobre', 'oQueFaz', 'publico', 'diferencial', 'tom', 'objetivo'];

    private const SISTEMA_RESUMO = "Você organiza as informações de uma empresa num resumo curto (até 8 frases), em português do Brasil, linguagem simples.\nUse só o que foi informado. Não acrescente números, nomes, prêmios, datas ou qualquer fato que não esteja nas respostas.";

    public static function texto(array $p): string
    {
        return implode("\n", [
            "Empresa: {$p['nome']}", "Ramo: {$p['ramo']}", "Região: {$p['regiao']}", "Sobre a empresa: {$p['sobre']}",
            "O que faz: {$p['oQueFaz']}", "Para quem: {$p['publico']}", "Diferencial: {$p['diferencial']}",
            "Tom de voz: {$p['tom']}", "Objetivo do site: {$p['objetivo']}",
        ]);
    }

    /** @return array{resumo: string, uso: array} */
    public static function gerarResumo(array $perfil, ClienteIA $ia): array
    {
        $r = $ia->gerarJSON(new Pedido('resumo', self::SISTEMA_RESUMO, "Respostas do cadastro:\n".self::texto($perfil), Esquema::obj(['resumo' => Esquema::str()]), esforco: 'low'));

        return ['resumo' => trim($r['dados']['resumo']), 'uso' => $r['uso']];
    }
}
