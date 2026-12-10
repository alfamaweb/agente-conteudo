<?php

namespace App\Motor\IA;

/**
 * Esquemas JSON das respostas da IA, escritos de forma curta, e validação da resposta.
 * obj(['a' => str()]) monta {"type":"object","properties":...,"required":[...],"additionalProperties":false},
 * o formato exigido pelo modo strict dos provedores.
 */
final class Esquema
{
    public static function str(?string $padrao = null): array
    {
        return $padrao === null ? ['type' => 'string'] : ['type' => 'string', 'default' => $padrao];
    }

    public static function num(): array
    {
        return ['type' => 'number'];
    }

    public static function bool(): array
    {
        return ['type' => 'boolean'];
    }

    public static function lista(array $itens): array
    {
        return ['type' => 'array', 'items' => $itens];
    }

    public static function obj(array $props): array
    {
        return ['type' => 'object', 'properties' => $props, 'required' => array_keys($props), 'additionalProperties' => false];
    }

    /** Versão enviada ao provedor (sem "default", que o modo strict não aceita). */
    public static function paraProvedor(array $s): array
    {
        unset($s['default']);
        if (isset($s['properties'])) {
            $s['properties'] = array_map([self::class, 'paraProvedor'], $s['properties']);
        }
        if (isset($s['items'])) {
            $s['items'] = self::paraProvedor($s['items']);
        }

        return $s;
    }

    public static function validar(array $s, mixed $v, string $caminho = 'resposta'): mixed
    {
        switch ($s['type']) {
            case 'object':
                if (! is_array($v) || array_is_list($v) && $v !== []) {
                    throw new ErroResposta("{$caminho}: esperava um objeto");
                }
                $out = [];
                foreach ($s['properties'] as $k => $p) {
                    if (! array_key_exists($k, $v) || $v[$k] === null) {
                        if (array_key_exists('default', $p)) {
                            $out[$k] = $p['default'];

                            continue;
                        }
                        throw new ErroResposta("{$caminho}.{$k}: campo obrigatório ausente");
                    }
                    $out[$k] = self::validar($p, $v[$k], "{$caminho}.{$k}");
                }

                return $out;
            case 'array':
                if (! is_array($v) || ! array_is_list($v)) {
                    throw new ErroResposta("{$caminho}: esperava uma lista");
                }

                return array_map(fn ($x, $i) => self::validar($s['items'], $x, "{$caminho}[{$i}]"), $v, array_keys($v));
            case 'string':
                if (! is_string($v)) {
                    throw new ErroResposta("{$caminho}: esperava texto");
                }

                return $v;
            case 'number':
                if (! is_int($v) && ! is_float($v)) {
                    throw new ErroResposta("{$caminho}: esperava um número");
                }

                return $v;
            case 'boolean':
                if (! is_bool($v)) {
                    throw new ErroResposta("{$caminho}: esperava verdadeiro ou falso");
                }

                return $v;
        }
        throw new ErroResposta("{$caminho}: tipo de esquema desconhecido");
    }

    /** Extrai o JSON do texto da resposta (aceita bloco de código ```json). */
    public static function extrairJson(string $texto): mixed
    {
        $t = trim($texto);
        if (preg_match('/^```(?:json)?\s*([\s\S]*?)\s*```$/i', $t, $m)) {
            $t = $m[1];
        }
        try {
            return json_decode($t, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ErroResposta('a IA não devolveu um JSON válido: '.$e->getMessage());
        }
    }
}
