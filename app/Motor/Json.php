<?php

namespace App\Motor;

final class Json
{
    public const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public static function texto(mixed $dados, bool $bonito = true): string
    {
        return json_encode($dados, self::FLAGS | ($bonito ? JSON_PRETTY_PRINT : 0) | JSON_THROW_ON_ERROR);
    }

    public static function ler(string $texto): mixed
    {
        return json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $texto), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function lerArquivo(string $caminho, mixed $padrao = null): mixed
    {
        if (! is_file($caminho)) {
            return $padrao;
        }
        try {
            return self::ler(file_get_contents($caminho));
        } catch (\JsonException) {
            return $padrao;
        }
    }

    /** Objeto vazio que vira {} no JSON (array vazio do PHP vira []). */
    public static function objeto(array $a): array|\stdClass
    {
        return $a === [] ? new \stdClass : $a;
    }
}
