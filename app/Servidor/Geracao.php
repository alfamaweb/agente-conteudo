<?php

namespace App\Servidor;

use App\Jobs\GerarTextos;
use App\Models\Geracao as EstadoSalvo;
use App\Models\Projeto;
use App\Models\SecaoGerada;
use App\Motor\Gerar\Executar;
use App\Motor\IA\ClienteIA;
use App\Motor\IA\ErroCotaEsgotada;
use Illuminate\Support\Facades\DB;

/**
 * Geração em segundo plano (fila do Laravel), uma por projeto.
 * Enquanto gera, o trabalho registra um "batimento"; sem batimento recente, a geração é tida como interrompida.
 */
final class Geracao
{
    private const SEM_BATIMENTO = 900;

    private const FILA_PARADA = 150;

    private static function salvo(Projeto $p): EstadoSalvo
    {
        return EstadoSalvo::firstOrNew(['projeto_id' => $p->id], ['estado' => 'parado']);
    }

    private static function gravar(Projeto $p, array $dados): void
    {
        EstadoSalvo::updateOrCreate(['projeto_id' => $p->id], $dados + ['mensagem' => null, 'secao' => null]);
    }

    private static function vivo(EstadoSalvo $e): bool
    {
        return $e->estado === 'gerando' && $e->batimento && $e->batimento->diffInSeconds(now()) < self::SEM_BATIMENTO;
    }

    /** Na fila há mais tempo do que o normal: o processo da fila (queue:work) não está rodando. Com cron, o trabalho espera até um minuto. */
    private static function filaParada(EstadoSalvo $e): bool
    {
        return $e->estado === 'na_fila' && (! $e->batimento || $e->batimento->diffInSeconds(now()) > self::FILA_PARADA);
    }

    /** null quando a fila não é a do banco; senão diz se o trabalho deste projeto ainda está esperando (não pego por nenhum processo). */
    private static function trabalhoEsperando(Projeto $p): ?bool
    {
        if (config('queue.default') !== 'database') {
            return null;
        }

        return DB::table(config('queue.connections.database.table', 'jobs'))->whereNull('reserved_at')
            ->where('payload', 'like', '%GerarTextos%')->where('payload', 'like', '%'.$p->slug.'%')->exists();
    }

    public static function iniciar(Projeto $p): string
    {
        $e = self::salvo($p);
        if (self::vivo($e) || ($e->estado === 'na_fila' && ! self::filaParada($e))) {
            return 'ja_rodando';
        }
        self::gravar($p, ['estado' => 'na_fila', 'modelo' => $e->modelo, 'inicio' => now(), 'batimento' => now(), 'fim' => null]);
        GerarTextos::dispatch($p->slug);

        return 'iniciada';
    }

    /** Executa a geração (chamado pelo trabalho da fila). */
    public static function rodar(Projeto $p, callable $criarIA): void
    {
        try {
            /** @var ClienteIA $ia */
            $ia = $criarIA();
        } catch (\Throwable $e) {
            self::gravar($p, ['estado' => 'erro', 'mensagem' => $e->getMessage(), 'fim' => now()]);

            return;
        }
        $base = Fluxo::base($p);
        if (! $base) {
            self::gravar($p, ['estado' => 'erro', 'mensagem' => 'Faltam o cadastro da empresa e as perguntas do site antes de gerar.', 'fim' => now()]);

            return;
        }
        $modelo = $ia->modelo();
        $inicio = now();
        $bater = fn (?string $secao = null) => self::gravar($p, ['estado' => 'gerando', 'modelo' => $modelo, 'inicio' => $inicio, 'batimento' => now(), 'secao' => $secao, 'fim' => null]);
        $bater();
        try {
            $r = Executar::executar(
                $p->schema(), Fluxo::campos($p, $ia), $base, $ia,
                fn (string $id) => self::comoResultado(SecaoGerada::where(['projeto_id' => $p->id, 'modelo' => $modelo, 'secao_id' => $id])->first()),
                fn (array $r) => SecaoGerada::updateOrCreate(['projeto_id' => $p->id, 'modelo' => $modelo, 'secao_id' => $r['secaoId']], [
                    'status' => $r['status'], 'erro' => $r['erro'] ?? null, 'campos' => $r['campos'], 'sugestoes_imagem' => $r['sugestoesImagem'],
                    'uso' => $r['uso'], 'hash_entrada' => $r['hashEntrada'],
                ]),
                $bater,
            );
            $erros = count(array_filter($r['resultados'], fn ($x) => $x['status'] === 'erro'));
            self::gravar($p, $r['parouPorCota']
                ? ['estado' => 'parou_por_cota', 'modelo' => $modelo, 'fim' => now(), 'mensagem' => Consumo::mensagemCota()]
                : ['estado' => 'concluido', 'modelo' => $modelo, 'fim' => now(), 'mensagem' => $erros ? "{$erros} parte(s) com erro. Clique em Continuar para tentar de novo." : null]);
        } catch (\Throwable $e) {
            report($e);
            self::gravar($p, ['estado' => $e instanceof ErroCotaEsgotada ? 'parou_por_cota' : 'erro', 'modelo' => $modelo, 'fim' => now(), 'mensagem' => $e instanceof ErroCotaEsgotada ? Consumo::mensagemCota() : $e->getMessage()]);
        }
    }

    private static function comoResultado(?SecaoGerada $s): ?array
    {
        if (! $s) {
            return null;
        }
        $r = ['secaoId' => $s->secao_id, 'status' => $s->status];
        if ($s->erro) {
            $r['erro'] = $s->erro;
        }

        return $r + ['campos' => $s->campos, 'sugestoesImagem' => $s->sugestoes_imagem, 'uso' => $s->uso, 'hashEntrada' => $s->hash_entrada];
    }

    /** @return array{estado: string, modelo: ?string, mensagem: ?string, secoes: array} */
    public static function estado(Projeto $p): array
    {
        $e = self::salvo($p);
        $estado = $e->estado;
        $mensagem = $e->mensagem;
        if ($estado === 'gerando' && ! self::vivo($e)) {
            $estado = 'interrompida';
        }
        $reiniciar = false;
        if (self::filaParada($e)) {
            $estado = 'fila_parada';
            $reiniciar = self::trabalhoEsperando($p) !== true;
            $mensagem = $reiniciar
                ? 'A escrita não começou. Clique em Gerar o conteúdo de novo; se continuar assim, fale com a equipe da Alfama Web.'
                : 'A escrita ainda não começou porque a fila do servidor está parada. Ela começa sozinha assim que a fila voltar, não precisa clicar de novo. Se demorar, fale com a equipe da Alfama Web.';
        }
        $rodando = in_array($estado, ['gerando', 'na_fila'], true);
        $schema = $p->schema();
        $prontas = $e->modelo ? SecaoGerada::where(['projeto_id' => $p->id, 'modelo' => $e->modelo])->pluck('status', 'secao_id')->all() : [];
        $erros = $e->modelo ? SecaoGerada::where(['projeto_id' => $p->id, 'modelo' => $e->modelo, 'status' => 'erro'])->pluck('erro', 'secao_id')->all() : [];
        $nomes = [];
        foreach ($schema['pages'] as $pg) {
            foreach ($pg['secoes'] as $i => $s) {
                $nomes[$pg['id'].'.'.($i + 1)] = "{$pg['nome']} · {$s['nome']}";
            }
        }
        $secoes = [];
        $marcou = false;
        foreach (Executar::ordemDasSecoes($schema) as $id) {
            $status = $prontas[$id] ?? null;
            if ($status === 'pronta') {
                $secoes[] = ['id' => $id, 'nome' => $nomes[$id], 'status' => 'pronta'];
            } elseif ($status === 'erro' && ! ($rodando && ! $marcou)) {
                $secoes[] = ['id' => $id, 'nome' => $nomes[$id], 'status' => 'erro', 'erro' => $erros[$id] ?? null];
            } elseif ($rodando && ! $marcou) {
                $marcou = true;
                $secoes[] = ['id' => $id, 'nome' => $nomes[$id], 'status' => 'gerando'];
            } else {
                $secoes[] = ['id' => $id, 'nome' => $nomes[$id], 'status' => 'pendente'];
            }
        }

        return ['estado' => $estado, 'modelo' => $e->modelo, 'mensagem' => $mensagem, 'reiniciar' => $reiniciar, 'secoes' => $secoes];
    }

    /** Resultados da última geração, na ordem das seções. */
    public static function resultados(Projeto $p): array
    {
        $modelo = $p->geracao()->value('modelo');
        if (! $modelo) {
            return [];
        }
        $porId = SecaoGerada::where(['projeto_id' => $p->id, 'modelo' => $modelo])->get()->keyBy('secao_id');
        $out = [];
        foreach (Executar::ordemDasSecoes($p->schema()) as $id) {
            if ($s = $porId[$id] ?? null) {
                $out[] = self::comoResultado($s);
            }
        }

        return $out;
    }
}
