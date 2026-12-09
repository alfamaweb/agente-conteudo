@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $maior = max(1, ...array_column($meses, 'tokens'));
    $mesAtual = $c['mes']->format('Y-m');
@endphp
<x-layouts.casca :menu="[]" titulo="Uso da IA">
    <x-titulo :trilha="['Início', 'Uso da IA']" apoio="Tokens que o Gerador gastou com a IA: cada leitura e cada texto escrito contam.">Uso da IA</x-titulo>
    <div class="flex flex-wrap items-start gap-6">
        <div class="flex min-w-[480px] flex-1 flex-col gap-6">
            <section class="overflow-hidden rounded-card bg-surface">
                <div class="flex items-center justify-between px-6 py-5">
                    <h2 class="text-h5 font-medium text-texto">Por cliente</h2>
                    <span class="text-corpo text-texto-2">{{ ucfirst($c['mes']->locale('pt_BR')->translatedFormat('F \d\e Y')) }}</span>
                </div>
                <table class="w-full text-corpo">
                    <thead><tr class="border-t border-borda text-left text-legenda uppercase text-texto-2">
                        <th class="px-6 py-3 font-medium">Cliente</th><th class="px-6 py-3 text-right font-medium">Pedidos</th><th class="px-6 py-3 text-right font-medium">Tokens</th><th class="px-6 py-3 text-right font-medium">% do mês</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($c['porCliente'] as $x)
                            <tr class="border-t border-borda">
                                <td class="px-6 py-3 font-medium text-texto">{{ $x['nome'] }}</td>
                                <td class="px-6 py-3 text-right text-texto-2">{{ $n($x['pedidos']) }}</td>
                                <td class="px-6 py-3 text-right text-texto">{{ $n($x['tokens']) }}</td>
                                <td class="px-6 py-3 text-right text-texto-2">{{ $c['tokens'] ? round($x['tokens'] / $c['tokens'] * 100) : 0 }}%</td>
                            </tr>
                        @empty
                            <tr class="border-t border-borda"><td colspan="4" class="px-6 py-6 text-texto-2">Nenhum uso da IA neste mês.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
            <x-card class="flex flex-col gap-4">
                <h2 class="text-h5 font-medium text-texto">Últimos 6 meses</h2>
                <div class="flex flex-col gap-2">
                    @foreach ($meses as $m)
                        @php($chave = $m['mes']->format('Y-m'))
                        <a href="/uso?mes={{ $chave }}" class="flex items-center gap-3 rounded-ctl px-2 py-1.5 {{ $chave === $mesAtual ? 'bg-primaria-suave' : 'hover:bg-canvas' }}">
                            <span class="w-24 text-corpo text-texto-2">{{ ucfirst($m['mes']->locale('pt_BR')->translatedFormat('M/Y')) }}</span>
                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-muted"><span class="encher block h-full rounded-full bg-primaria" style="width: {{ round($m['tokens'] / $maior * 100) }}%"></span></span>
                            <span class="w-28 text-right text-corpo text-texto">{{ $n($m['tokens']) }}</span>
                        </a>
                    @endforeach
                </div>
            </x-card>
        </div>
        <div class="flex w-[340px] flex-col gap-6">
            <x-consumo-ia :c="$c" :completo="true" />
            <x-card class="flex flex-col gap-3">
                <h3 class="text-grande font-medium text-texto">Quem usou</h3>
                <span class="text-corpo text-texto-2">Equipe: {{ $n($c['porOrigem']['equipe'] ?? 0) }} tokens</span>
                <span class="text-corpo text-texto-2">Clientes (pelo link): {{ $n($c['porOrigem']['cliente'] ?? 0) }} tokens</span>
                @if ($c['modelos'])<span class="text-legenda text-texto-apoio">Modelo: {{ implode(', ', $c['modelos']) }}</span>@endif
            </x-card>
        </div>
    </div>
</x-layouts.casca>
