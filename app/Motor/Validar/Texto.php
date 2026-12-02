<?php

namespace App\Motor\Validar;

/** Normalização usada nas comparações (sem acentos, minúsculas). */
final class Texto
{
    public static function semAcento(string $s): string
    {
        return preg_replace('/\p{Mn}/u', '', \Normalizer::normalize($s, \Normalizer::FORM_D) ?: $s);
    }

    public static function normalizar(string $s): string
    {
        return trim(mb_strtolower(self::semAcento($s)));
    }

    /** @return string[] */
    public static function palavras(string $s): array
    {
        $t = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', self::normalizar($s));

        return array_values(array_filter(preg_split('/\s+/u', $t), fn ($w) => $w !== ''));
    }

    public static function tamanho(?string $s): int
    {
        return mb_strlen(trim((string) $s));
    }
}
