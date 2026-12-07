<?php

namespace App\Servidor;

use App\Jobs\PrepararPerguntas;
use App\Models\Projeto;
use App\Motor\IA\ClienteIA;

/** As perguntas são montadas pela IA na fila, para a tela não ficar presa esperando. A tela consulta o estado até ficarem prontas. */
final class PreparoPerguntas
{
    public const MINUTOS_SEM_RESPOSTA = 10;

    public static function iniciar(Projeto $p, bool $refazer = false, string $origem = 'equipe'): void
    {
        $p->update(['perguntas_estado' => 'preparando', 'perguntas_erro' => null, 'perguntas_desde' => now()]);
        PrepararPerguntas::dispatch($p->slug, $refazer, $origem);
    }

    /** @param callable(): ClienteIA $ia */
    public static function rodar(Projeto $p, bool $refazer, callable $ia): void
    {
        try {
            Fluxo::perguntas($p, $ia(), $refazer);
            $p->update(['perguntas_estado' => null, 'perguntas_erro' => null, 'perguntas_desde' => null]);
        } catch (\Throwable $e) {
            report($e);
            $p->update(['perguntas_estado' => 'erro', 'perguntas_erro' => $e->getMessage()]);
        }
    }

    /** @return array{estado: string, erro: ?string} estado: parado, preparando, pronto ou erro */
    public static function estado(Projeto $p): array
    {
        $p->refresh();
        if ($p->perguntas_estado === 'preparando' && $p->perguntas_desde?->lt(now()->subMinutes(self::MINUTOS_SEM_RESPOSTA))) {
            $p->update(['perguntas_estado' => 'erro', 'perguntas_erro' => 'A preparação das perguntas parou no meio. Confira se a fila está ligada e tente de novo.']);
        }
        if ($p->perguntas_estado) {
            return ['estado' => $p->perguntas_estado, 'erro' => $p->perguntas_erro];
        }

        return ['estado' => $p->perguntas()->exists() ? 'pronto' : 'parado', 'erro' => null];
    }
}
