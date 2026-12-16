<?php

namespace App\Servidor;

use App\Jobs\PrepararPerguntas;
use App\Models\Projeto;
use App\Motor\IA\ClienteIA;
use Illuminate\Support\Facades\DB;

/** As perguntas são montadas pela IA na fila, para a tela não ficar presa esperando. A tela consulta o estado até ficarem prontas. */
final class PreparoPerguntas
{
    public const MINUTOS_SEM_RESPOSTA = 10;

    public const SEGUNDOS_NA_FILA = 150;

    public const AVISO_FILA = 'A preparação ainda não começou porque a fila do servidor está parada. Ela começa sozinha assim que a fila voltar. Se demorar, fale com a equipe da Alfama Web.';

    private static function esperandoNaFila(Projeto $p): bool
    {
        if (config('queue.default') !== 'database' || ! $p->perguntas_desde?->lt(now()->subSeconds(self::SEGUNDOS_NA_FILA))) {
            return false;
        }

        return DB::table(config('queue.connections.database.table', 'jobs'))->whereNull('reserved_at')
            ->where('payload', 'like', '%PrepararPerguntas%')->where('payload', 'like', '%'.$p->slug.'%')->exists();
    }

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

    /** @return array{estado: string, erro: ?string, aviso?: string} estado: parado, preparando, pronto ou erro */
    public static function estado(Projeto $p): array
    {
        $p->refresh();
        if ($p->perguntas_estado === 'preparando' && $p->perguntas_desde?->lt(now()->subMinutes(self::MINUTOS_SEM_RESPOSTA))) {
            $p->update(['perguntas_estado' => 'erro', 'perguntas_erro' => 'A preparação das perguntas parou no meio. Confira se a fila está ligada e tente de novo.']);
        }
        if ($p->perguntas_estado === 'preparando' && self::esperandoNaFila($p)) {
            return ['estado' => 'preparando', 'erro' => null, 'aviso' => self::AVISO_FILA];
        }
        if ($p->perguntas_estado) {
            return ['estado' => $p->perguntas_estado, 'erro' => $p->perguntas_erro];
        }

        return ['estado' => $p->perguntas()->exists() ? 'pronto' : 'parado', 'erro' => null];
    }
}
