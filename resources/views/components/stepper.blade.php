@props(['passos', 'titulo' => 'Gerar conteúdo', 'concluido' => false])
@php
    $iAtual = max(0, (int) collect($passos)->search(fn ($p) => $p['estado'] === 'atual'));
    $pct = $concluido ? 100 : (int) round((($iAtual + 0.5) / count($passos)) * 100);
@endphp
<div class="flex items-center gap-6 border-y border-borda bg-surface px-8 py-[18px]">
    <div class="flex shrink-0 flex-col gap-0.5 whitespace-nowrap">
        <x-sobrelinha>{{ $titulo }}</x-sobrelinha>
        <p class="text-h4 font-medium text-texto">Passo {{ $iAtual + 1 }} de {{ count($passos) }}</p>
        <p class="text-legenda {{ $concluido ? 'text-sucesso' : 'text-texto-2' }}">{{ $concluido ? 'Tudo aprovado' : $pct.'% concluído' }}</p>
    </div>
    <div class="h-9 w-px shrink-0 bg-borda"></div>
    <div class="flex min-w-0 flex-1 items-center gap-2">
        @foreach ($passos as $i => $p)
            @php($atual = $p['estado'] === 'atual')
            @php($feito = $concluido || $p['estado'] === 'feito')
            <{{ ! empty($p['href']) && ! $atual ? 'a href='.$p['href'] : 'span' }} class="shrink-0">
                <span class="flex items-center gap-2.5 rounded-full transition-all duration-300 {{ $atual ? ($feito ? 'border border-sucesso bg-surface' : 'border border-primaria bg-primaria-suave').' py-1.5 pl-1.5 pr-4' : 'p-1.5' }}">
                    <span class="flex size-8 items-center justify-center rounded-2xl transition-all duration-300 {{ $feito ? 'bg-sucesso' : ($atual ? 'bg-primaria shadow-[0_0_0_3px_rgba(0,87,252,0.25)]' : 'border border-borda-campo bg-surface') }}">
                        @if ($feito)<x-icone nome="step-check" :tamanho="12" />@else<span class="text-corpo font-medium {{ $atual ? 'text-white' : 'text-texto-2' }}">{{ $i + 1 }}</span>@endif
                    </span>
                    <span class="{{ $atual && ! $feito ? 'text-corpo font-medium text-primaria' : ($feito ? 'text-corpo font-medium text-texto' : 'text-botao text-texto-2') }}">{{ $p['rotulo'] }}</span>
                </span>
            </{{ ! empty($p['href']) && ! $atual ? 'a' : 'span' }}>
            @if (! $loop->last)
                <span class="relative h-[3px] min-w-6 flex-1 overflow-hidden rounded-[2px] bg-borda-campo/60">
                    @if ($concluido || $i < $iAtual)<span class="encher absolute inset-0 rounded-[2px] bg-sucesso" style="animation-delay: {{ $i * 120 }}ms"></span>@endif
                </span>
            @endif
        @endforeach
    </div>
</div>
