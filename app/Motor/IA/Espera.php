<?php

namespace App\Motor\IA;

/** Limite de uso do provedor (HTTP 429): espera e tenta de novo, sem contar como tentativa de erro da seção. */
final class Espera
{
    /** @param callable(int):void|null $dormir recebe milissegundos */
    public static function em429(callable $fn, ?callable $dormir = null, int $maxEsperas = 8, int $baseMs = 2000, int $tetoMs = 120000): mixed
    {
        $dormir ??= fn (int $ms) => usleep($ms * 1000);
        for ($n = 1; ; $n++) {
            try {
                return $fn();
            } catch (ErroHttp $e) {
                if ($e->status !== 429) {
                    throw $e;
                }
                if ($n > $maxEsperas) {
                    throw new ErroCotaEsgotada;
                }
                $dormir(self::retryAfter($e->retryAfter) ?? min($baseMs * 2 ** ($n - 1), $tetoMs));
            }
        }
    }

    private static function retryAfter(?string $v): ?int
    {
        if (! $v) {
            return null;
        }
        if (is_numeric($v)) {
            return max(0, (int) ((float) $v * 1000));
        }
        $t = strtotime($v);

        return $t === false ? null : max(0, ($t - time()) * 1000);
    }
}
