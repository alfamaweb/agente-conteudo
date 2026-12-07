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
        return ConsumoIA::where('chave', 'alfama')->where('criado_em', '>=', now()->startOfDay())->count();
    }

    /** Motivo para não chamar a IA agora, ou null. */
    public static function bloqueio(): ?string
    {
        if (self::chaveDoCliente()) {
            return null;
        }
        $orcamento = (int) config('agente.orcamento.tokens_mes');
        if ($orcamento > 0 && self::tokensDoMes() >= $orcamento) {
            return 'O orçamento de tokens da IA deste mês acabou. Aumente ORCAMENTO_TOKENS_MES no .env ou espere o próximo mês.';
        }
        $pedidos = (int) config('agente.orcamento.pedidos_dia');
        if ($pedidos > 0 && self::pedidosDeHoje() >= $pedidos) {
            return 'O limite de pedidos à IA de hoje acabou. Tente de novo amanhã ou aumente LIMITE_PEDIDOS_DIA no .env.';
        }

        return null;
    }

    /** Resumo para o painel da equipe. */
    public static function resumo(?Carbon $mes = null): array
    {
        $m = ($mes ?? now())->copy()->startOfMonth();
        $doMes = ConsumoIA::whereBetween('criado_em', [$m, $m->copy()->endOfMonth()]);
        $soma = fn ($q) => $q->selectRaw('COUNT(*) AS pedidos, COALESCE(SUM(entrada), 0) AS entrada, COALESCE(SUM(saida), 0) AS saida, COALESCE(SUM(custo_usd), 0) AS custo');
        $total = $soma(clone $doMes)->first();
        $tokens = (int) $total->entrada + (int) $total->saida;
        $orcamento = (int) config('agente.orcamento.tokens_mes');
        $limiteDia = (int) config('agente.orcamento.pedidos_dia');
        $hoje = self::pedidosDeHoje();

        return [
            'mes' => $m,
            'pedidos' => (int) $total->pedidos, 'entrada' => (int) $total->entrada, 'saida' => (int) $total->saida, 'tokens' => $tokens,
            'custo' => (float) $total->custo,
            'orcamento' => $orcamento ?: null, 'restante' => $orcamento ? max(0, $orcamento - self::tokensDoMes($m)) : null,
            'pedidosHoje' => $hoje, 'limiteDia' => $limiteDia ?: null, 'restanteHoje' => $limiteDia ? max(0, $limiteDia - $hoje) : null,
            'porCliente' => $soma(clone $doMes)->addSelect('projeto_nome')->groupBy('projeto_nome')->orderByRaw('SUM(entrada + saida) DESC')->get()
                ->map(fn ($r) => ['nome' => $r->projeto_nome ?? 'Sem cliente', 'pedidos' => (int) $r->pedidos, 'tokens' => (int) $r->entrada + (int) $r->saida, 'custo' => (float) $r->custo])->all(),
            'porOrigem' => $soma(clone $doMes)->addSelect('origem')->groupBy('origem')->get()
                ->mapWithKeys(fn ($r) => [$r->origem => (int) $r->entrada + (int) $r->saida])->all(),
            'modelos' => (clone $doMes)->distinct()->pluck('modelo')->all(),
        ];
    }
}
