<?php

namespace App\Motor\Validar;

/**
 * Tamanho (lenStatus), dado (kindOfL), destino de botão e exemplo copiado: as mesmas regras do formulário do mapa.
 * Cada função devolve ['ok' => true] ou ['ok' => false, 'motivo' => '...'].
 */
final class Validar
{
    private const URL = '/^https?:\/\/[^\s.]+\.[^\s]{2,}$/i';

    private const RE = [
        'url' => self::URL,
        'mail' => '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/',
        'tel' => '/^\(\d{2}\)\s?\d{4,5}-\d{4}$/',
        'date' => '/^\d{2}\/\d{2}\/\d{4}$/',
    ];

    private const MSG = [
        'tel' => 'use o formato (00) 0000-0000',
        'mail' => 'informe um e-mail válido',
        'date' => 'use o formato 00/00/0000',
        'url' => 'informe o endereço completo, começando com https://',
    ];

    public static function tamanho(?string $texto, int $min, int $max): array
    {
        $n = Texto::tamanho($texto);
        if ($n < $min || $n > $max) {
            return ['ok' => false, 'n' => $n, 'motivo' => "{$n} caracteres: use de {$min} a {$max}"];
        }

        return ['ok' => true, 'n' => $n];
    }

    public static function tipoDoDado(array $f): string
    {
        $desc = $f['desc'] ?? '';
        $d = mb_strtolower(($f['n'] ?? '').' '.$desc);
        if (str_contains($desc, '(00) 0000-0000')) {
            return 'tel';
        }
        if (preg_match('/e-mail válido|endereço de e-mail/u', $d)) {
            return 'mail';
        }
        if (str_contains($desc, '00/00/0000')) {
            return 'date';
        }
        if (($f['lk']['t'] ?? null) === 'ext') {
            return 'url';
        }
        if (preg_match('/\burl\b|youtube/i', $desc)) {
            return 'url';
        }

        return 'txt';
    }

    public static function dado(array $f, string $valor): array
    {
        $t = self::tipoDoDado($f);
        if ($t === 'txt') {
            return ['ok' => true];
        }

        return preg_match(self::RE[$t], trim($valor)) ? ['ok' => true] : ['ok' => false, 'motivo' => self::MSG[$t]];
    }

    public static function destino(array $lk, ?string $destino, array $nomesPaginas): array
    {
        $d = trim((string) $destino);
        if ($lk['t'] === 'ext') {
            return preg_match(self::URL, $d) ? ['ok' => true] : ['ok' => false, 'motivo' => self::MSG['url']];
        }
        $alvo = Texto::normalizar($d);
        foreach ($nomesPaginas as $n) {
            if ($alvo !== '' && Texto::normalizar($n) === $alvo) {
                return ['ok' => true];
            }
        }

        return ['ok' => false, 'motivo' => 'informe a página de destino'];
    }

    /** O exemplo do mapa é referência de estrutura e tamanho: o texto gerado não pode copiar trechos dele. */
    public static function vazouExemplo(string $texto, ?string $exemplo, int $janela = 6): bool
    {
        if (! $exemplo) {
            return false;
        }
        $ex = ' '.implode(' ', Texto::palavras($exemplo)).' ';
        $p = Texto::palavras($texto);
        for ($i = 0; $i + $janela <= count($p); $i++) {
            if (str_contains($ex, ' '.implode(' ', array_slice($p, $i, $janela)).' ')) {
                return true;
            }
        }

        return false;
    }
}
