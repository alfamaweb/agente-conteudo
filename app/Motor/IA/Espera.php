<?php

namespace App\Motor\IA;

/** Limite de uso (429) ou sobrecarga do provedor (5xx): espera e tenta de novo, sem contar como tentativa de erro da seção. */
final class Espera
{
    public const SOBRECARGA = [500, 502, 503, 504, 529];

    public const MSG_SOBRECARGA = 'O Gerador está com muita demanda agora. Espere alguns minutos e tente de novo.';

    /** @param callable(int):void|null $dormir recebe milissegundos */
    public static function em429(callable $fn, ?callable $dormir = null, int $maxEsperas = 8, int $baseMs = 2000, int $tetoMs = 120000, int $maxSobrecarga = 3): mixed
    {
        $dormir ??= fn (int $ms) => usleep($ms * 1000);
        $cota = 0;
        $sobrecarga = 0;
        while (true) {
            try {
                return $fn();
            } catch (ErroHttp $e) {
                if ($e->status === 429) {
                    if (++$cota > $maxEsperas) {
                        throw new ErroCotaEsgotada;
                    }
                    $dormir(self::retryAfter($e->retryAfter) ?? min($baseMs * 2 ** ($cota - 1), $tetoMs));
                } elseif (in_array($e->status, self::SOBRECARGA, true)) {
                    if (++$sobrecarga > $maxSobrecarga) {
                        \Illuminate\Support\Facades\Log::warning('IA indisponível depois de tentar de novo', ['status' => $e->status, 'erro' => $e->getMessage()]);
                        throw new ErroHttp($e->status, self::MSG_SOBRECARGA);
                    }
                    $dormir(self::retryAfter($e->retryAfter) ?? min($baseMs * 2 ** ($sobrecarga - 1), $tetoMs));
                } else {
                    throw $e;
                }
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
