<?php

namespace App\Servidor;

use App\Models\Projeto;

/** Link do cliente: só o hash do código fica guardado. O link vence depois de alguns dias (VALIDADE_LINK_DIAS) e gerar outro derruba o anterior. */
final class Convite
{
    public static function gerar(Projeto $p): string
    {
        $codigo = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
        $p->update(['convite_hash' => hash('sha256', $codigo), 'convite_criado_em' => now()]);

        return $codigo;
    }

    public static function existe(Projeto $p): bool
    {
        return (bool) $p->convite_hash;
    }

    public static function validade(Projeto $p): ?\Illuminate\Support\Carbon
    {
        return $p->convite_criado_em?->copy()->addDays(config('agente.validade_link_dias'));
    }

    public static function vencido(Projeto $p): bool
    {
        return $p->convite_hash && self::validade($p)?->isPast();
    }

    public static function valido(Projeto $p, ?string $codigo): bool
    {
        return $p->convite_hash && $codigo && ! self::vencido($p) && hash_equals($p->convite_hash, hash('sha256', $codigo));
    }

    public static function registrarEnvio(Projeto $p): array
    {
        $p->update(['enviado_em' => now(), 'envio_visto' => false]);

        return self::envio($p);
    }

    /** @return array{em: string, visto: bool}|null */
    public static function envio(Projeto $p): ?array
    {
        return $p->enviado_em ? ['em' => $p->enviado_em->toISOString(), 'visto' => $p->envio_visto] : null;
    }

    public static function marcarVisto(Projeto $p): void
    {
        if ($p->enviado_em && ! $p->envio_visto) {
            $p->update(['envio_visto' => true]);
        }
    }
}
