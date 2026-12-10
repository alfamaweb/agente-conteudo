@props(['c', 'completo' => false])
@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $usado = $c['orcamento'] ? min(100, round($c['tokens'] / $c['orcamento'] * 100)) : null;
    $tom = $usado === null ? 'bg-primaria' : ($usado >= 90 ? 'bg-erro' : ($usado >= 70 ? 'bg-atencao' : 'bg-sucesso'));
    $nomeMes = ucfirst($c['mes']->locale('pt_BR')->translatedFormat('F \d\e Y'));
    $quando = [\App\Servidor\Consumo::class, 'quando'];
    $usadoHoje = $c['limiteDia'] ? round($c['pedidosHoje'] / $c['limiteDia'] * 100) : null;
    $perto = ($usado !== null && $usado >= 80 && $c['restante']) || ($usadoHoje !== null && $usadoHoje >= 80 && $c['restanteHoje']);
    $renova = $c['renova'] ?? null;
@endphp
<x-card class="flex flex-col gap-4">
    <div class="flex items-center justify-between gap-2">
        <h3 class="flex items-center gap-2 text-grande font-medium text-texto">Uso da IA @if ($perto)<x-selo tom="laranja" :pequeno="true">Perto do limite</x-selo>@endif</h3>
        <span class="text-legenda text-texto-2">{{ $nomeMes }}</span>
    </div>
    <div class="flex flex-col gap-1">
        <span class="text-h2 font-medium text-texto">{{ $n($c['tokens']) }} <span class="text-corpo font-normal text-texto-2">tokens</span></span>
        <span class="text-legenda text-texto-2">{{ $n($c['entrada']) }} lidos · {{ $n($c['saida']) }} escritos · {{ $n($c['pedidos']) }} pedidos</span>
    </div>
    @if ($c['orcamento'])
        <div class="flex flex-col gap-1.5">
            <div class="h-2 w-full overflow-hidden rounded-full bg-muted"><div class="encher h-full rounded-full {{ $tom }}" style="width: {{ $usado }}%"></div></div>
            <span class="text-legenda {{ $c['restante'] ? 'text-texto-2' : 'text-erro' }}">
                @if ($c['restante']) Restam <b class="font-medium text-texto">{{ $n($c['restante']) }}</b> de {{ $n($c['orcamento']) }} tokens ({{ 100 - $usado }}%)
                @else O orçamento do mês acabou. O Gerador fica pausado até o próximo mês. @endif
            </span>
        </div>
    @else
        <span class="text-legenda text-texto-apoio">Sem orçamento definido. Para ter um limite mensal, defina em <a href="/configuracoes" class="underline">Configurações da IA</a>.</span>
    @endif
    <div class="flex flex-col gap-1 border-t border-borda pt-3 text-legenda text-texto-2">
        <span>Hoje: {{ $n($c['pedidosHoje']) }} {{ $c['pedidosHoje'] === 1 ? 'pedido' : 'pedidos' }}@if ($c['limiteDia']) · restam {{ $n($c['restanteHoje']) }} de {{ $n($c['limiteDia']) }}@endif</span>
        @if ($c['custo'] > 0)<span>Custo estimado no mês: US$ {{ number_format($c['custo'], 2, ',', '.') }}</span>@endif
    </div>
    @if ($renova)
        <div class="flex flex-col gap-1.5 border-t border-borda pt-3">
            <span class="text-legenda font-medium text-texto">Quando renova</span>
            @if ($c['orcamento'])<span class="flex justify-between gap-3 text-legenda text-texto-2"><span>Orçamento do mês</span><span class="text-texto">{{ $quando($renova['mes']) }}</span></span>@endif
            @if ($c['limiteDia'])<span class="flex justify-between gap-3 text-legenda text-texto-2"><span>Pedidos do dia</span><span class="text-texto">{{ $quando($renova['dia']) }}</span></span>@endif
            @if ($renova['provedor'])<span class="flex justify-between gap-3 text-legenda text-texto-2"><span>Cota diária do Gemini</span><span class="text-texto">{{ $quando($renova['provedor']) }}</span></span>@endif
            @if ($renova['provedor'] && $completo)<span class="text-legenda text-texto-apoio">A cota do Gemini é controlada pelo Google e não dá para ver quanto sobra. Quando acaba, a geração pausa e quem estiver usando vê a hora em que volta.</span>@endif
        </div>
    @endif
    @unless ($completo)
        <a href="/uso" class="text-corpo font-medium text-primaria hover:underline">Ver por cliente →</a>
    @endunless
</x-card>
