<?php

namespace App\Servidor;

use App\Models\ConsumoIA;
use App\Models\Projeto;
use App\Motor\IA\Precos;
use Illuminate\Support\Carbon;

/** Tokens gastos com a IA: de qual cliente, por quem (equipe ou cliente), com qual chave e quanto sobra do orçamento do mês. O orçamento conta só a chave da Alfama. */
final class Consumo
{
    private static ?Projeto $projeto = null;

    private static string $origem = 'equipe';

    public static function para(?Projeto $p, string $origem = 'equipe'): void
    {
        self::$projeto = $p;
        self::$origem = $origem;
    }

    public static function origem(): string
    {
        return self::$origem;
    }

    public static function projeto(): ?Projeto
    {
        return self::$projeto;
    }

    public static function chaveDoCliente(): ?string
    {
        return self::$projeto?->chave_ia ?: null;
    }

    public static function registrar(array $u): void
    {
        if (($u['entrada'] ?? 0) + ($u['saida'] ?? 0) === 0) {
            return;
        }
        $custo = (float) ($u['custoRealUsd'] ?? 0) ?: (Precos::custo(Precos::carregar(), (string) $u['modelo'], $u + ['cacheLeitura' => 0, 'cacheEscrita' => 0]) ?? 0);
        ConsumoIA::create([
            'projeto_id' => self::$projeto?->id, 'projeto_nome' => self::$projeto?->nome, 'origem' => self::$origem, 'chave' => self::chaveDoCliente() ? 'cliente' : 'alfama',
            'provedor' => $u['provedor'] ?? '', 'modelo' => $u['modelo'] ?? '', 'tipo' => $u['tipo'] ?? '',
            'entrada' => $u['entrada'] ?? 0, 'saida' => $u['saida'] ?? 0, 'cache_leitura' => $u['cacheLeitura'] ?? 0,
            'cache_escrita' => $u['cacheEscrita'] ?? 0, 'custo_usd' => $custo, 'ms' => $u['ms'] ?? 0, 'criado_em' => now(),
        ]);
    }

    public static function tokensDoMes(?Carbon $mes = null): int
    {
        $m = ($mes ?? now())->copy()->startOfMonth();

        return (int) ConsumoIA::where('chave', 'alfama')->whereBetween('criado_em', [$m, $m->copy()->endOfMonth()])->selectRaw('COALESCE(SUM(entrada + saida), 0) AS t')->value('t');
    }

    public static function pedidosDeHoje(): int
    {
        return ConsumoIA::where('chave', 'alfama')->where('criado_em', '>=', now(self::FUSO)->startOfDay()->tz(config('app.timezone')))->count();
    }

    public const FUSO = 'America/Sao_Paulo';

    /** @return array{mes: Carbon, dia: Carbon, provedor: ?Carbon} quando cada limite zera, no horário de Brasília */
    public static function renovacoes(): array
    {
        $ia = ConfigIA::ia();
        $gemini = $ia['provedor'] === 'openai-compat' && ConfigIA::opcaoDe('openai-compat', $ia['base_url']) === 'gemini';

        return [
            'mes' => now()->startOfMonth()->addMonth()->tz(self::FUSO),
            'dia' => now(self::FUSO)->addDay()->startOfDay(),
            'provedor' => $gemini ? now('America/Los_Angeles')->addDay()->startOfDay()->tz(self::FUSO) : null,
        ];
    }

    /** "hoje às 21h", "amanhã às 5h" ou "em 01/01 às 0h". */
    public static function quando(Carbon $c): string
    {
        $agora = now(self::FUSO);
        $c = $c->copy()->tz(self::FUSO);
        $hora = $c->minute ? $c->format('G\hi') : $c->format('G\h');

        return match (true) {
            $c->isSameDay($agora) => "hoje às {$hora}",
            $c->isSameDay($agora->copy()->addDay()) => "amanhã às {$hora}",
            default => 'em '.$c->format('d/m')." às {$hora}",
        };
    }

    /** Aviso para quem está usando quando a cota do provedor acaba. */
    public static function mensagemCota(): string
    {
        $volta = self::renovacoes()['provedor'];

        return 'A IA fez uma pausa porque chegou ao limite de uso de hoje.'.($volta ? ' Volta a funcionar '.self::quando($volta).'.' : ' Tente de novo mais tarde.')
            .' O que já ficou pronto está salvo e a geração segue de onde parou.';
    }

    /** Motivo para não chamar a IA agora, ou null. */
    public static function bloqueio(): ?string
    {
        if (self::chaveDoCliente()) {
            return null;
        }
        $r = self::renovacoes();
        $orcamento = ConfigIA::orcamento()['tokens_mes'];
        if ($orcamento > 0 && self::tokensDoMes() >= $orcamento) {
            return self::$origem === 'cliente'
                ? 'O Gerador fez uma pausa e volta a funcionar '.self::quando($r['mes']).'. O que você já fez está salvo. Se tiver pressa, fale com a Alfama Web pelo WhatsApp.'
                : 'O orçamento de tokens da IA deste mês acabou. Renova '.self::quando($r['mes']).', ou aumente o orçamento em Configurações da IA.';
        }
        $pedidos = ConfigIA::orcamento()['pedidos_dia'];
        if ($pedidos > 0 && self::pedidosDeHoje() >= $pedidos) {
            return self::$origem === 'cliente'
                ? 'O Gerador fez uma pausa e volta a funcionar '.self::quando($r['dia']).'. O que você já fez está salvo.'
                : 'O limite de pedidos à IA de hoje acabou. Renova '.self::quando($r['dia']).', ou aumente o limite em Configurações da IA.';
        }

        return null;
    }

    /** O que pausou a IA e quando volta, para o selo do topo. */
    public static function pausaAte(): ?Carbon
    {
        if (self::chaveDoCliente()) {
            return null;
        }
        $r = self::renovacoes();
        ['tokens_mes' => $orcamento, 'pedidos_dia' => $pedidos] = ConfigIA::orcamento();

        return match (true) {
            $orcamento > 0 && self::tokensDoMes() >= $orcamento => $r['mes'],
            $pedidos > 0 && self::pedidosDeHoje() >= $pedidos => $r['dia'],
            default => null,
        };
    }

    /** Resumo para o painel da equipe. */
    public static function resumo(?Carbon $mes = null): array
    {
        $m = ($mes ?? now())->copy()->startOfMonth();
        $doMes = ConsumoIA::whereBetween('criado_em', [$m, $m->copy()->endOfMonth()]);
        $soma = fn ($q) => $q->selectRaw('COUNT(*) AS pedidos, COALESCE(SUM(entrada), 0) AS entrada, COALESCE(SUM(saida), 0) AS saida, COALESCE(SUM(custo_usd), 0) AS custo');
        $total = $soma(clone $doMes)->first();
        $tokens = (int) $total->entrada + (int) $total->saida;
        ['tokens_mes' => $orcamento, 'pedidos_dia' => $limiteDia] = ConfigIA::orcamento();
        $hoje = self::pedidosDeHoje();

        return [
            'mes' => $m,
            'pedidos' => (int) $total->pedidos, 'entrada' => (int) $total->entrada, 'saida' => (int) $total->saida, 'tokens' => $tokens,
            'custo' => (float) $total->custo,
            'orcamento' => $orcamento ?: null, 'restante' => $orcamento ? max(0, $orcamento - self::tokensDoMes($m)) : null,
            'renova' => self::renovacoes(),
            'pedidosHoje' => $hoje, 'limiteDia' => $limiteDia ?: null, 'restanteHoje' => $limiteDia ? max(0, $limiteDia - $hoje) : null,
            'porCliente' => $soma(clone $doMes)->addSelect('projeto_nome')->groupBy('projeto_nome')->orderByRaw('SUM(entrada + saida) DESC')->get()
                ->map(fn ($r) => ['nome' => $r->projeto_nome ?? 'Sem cliente', 'pedidos' => (int) $r->pedidos, 'tokens' => (int) $r->entrada + (int) $r->saida, 'custo' => (float) $r->custo])->all(),
            'porOrigem' => $soma(clone $doMes)->addSelect('origem')->groupBy('origem')->get()
                ->mapWithKeys(fn ($r) => [$r->origem => (int) $r->entrada + (int) $r->saida])->all(),
            'modelos' => (clone $doMes)->distinct()->pluck('modelo')->all(),
        ];
    }
}
