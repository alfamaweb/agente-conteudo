@props(['menu', 'cliente' => false, 'barra' => null, 'titulo' => null])
@php
    $aviso = $cliente ? ['texto' => 'Tudo o que você faz fica salvo', 'tom' => 'verde'] : \App\Motor\IA\Fabrica::aviso();
    $cor = ['verde' => 'bg-sucesso', 'laranja' => 'bg-atencao'][$aviso['tom']] ?? 'bg-erro';
    $caminho = '/'.trim(request()->path(), '/');
@endphp
<x-layouts.base :titulo="$titulo">
<div class="flex min-h-screen bg-canvas">
    <aside class="sticky top-0 flex h-screen w-60 shrink-0 flex-col justify-between overflow-y-auto bg-lateral p-8">
        <div class="flex flex-col gap-6">
            <a @if (! $cliente) href="/" @endif class="flex items-center gap-2">
                <span class="flex size-[46px] shrink-0 items-center justify-center rounded-[10px] bg-[#0057fc]"><x-icone nome="glyph" :tamanho="26" /></span>
                <span class="flex w-[113px] flex-col gap-2">
                    <span class="text-corpo leading-4 text-white">
                        <span class="block font-medium">Seu Agente</span>
                        <span class="font-medium">de </span><span class="font-bold text-alfama">Conteúdo</span>
                    </span>
                    <img src="/figma/logo-alfama-dark.svg" alt="Alfama Web" width="66" height="9" class="h-[9px] w-[66.375px]">
                </span>
            </a>
            <div class="h-px w-full bg-lateral-ativo"></div>
            @unless ($cliente)
                <div class="flex items-center gap-2.5 rounded-ctl bg-lateral-ativo px-3 py-2.5">
                    <span class="flex size-7 items-center justify-center rounded-etiqueta bg-roxo"><x-icone nome="nav-layouts" /></span>
                    <span class="flex flex-col whitespace-nowrap font-medium">
                        <span class="text-sobrelinha uppercase tracking-[0.66px] text-lateral-apoio">Seu plano</span>
                        <span class="text-corpo text-white">Gerador via Mapa</span>
                    </span>
                </div>
                <a href="/#novo-cliente" class="flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-ctl bg-primaria px-5 py-2.5 text-botao font-medium uppercase text-white hover:bg-primaria-escura">
                    <x-icone nome="icon-plus" /> Novo cliente
                </a>
            @endunless
            <div class="flex flex-col gap-4">
                <p class="text-corpo font-medium uppercase text-lateral-rotulo">Menu</p>
                <nav class="flex flex-col gap-2">
                    @foreach ($menu as $m)
                        @php($ativo = $m['href'] === '/' ? $caminho === '/' : str_starts_with($caminho, $m['href']))
                        <a href="{{ $m['href'] }}" @if ($ativo) aria-current="page" @endif class="flex items-center gap-2 whitespace-nowrap rounded-ctl p-3 text-corpo font-medium uppercase text-white {{ $ativo ? 'bg-lateral-ativo' : 'hover:bg-lateral-ativo' }}">
                            <span class="flex size-6 items-center justify-center"><x-icone :nome="$m['icone']" /></span>
                            {{ $m['rotulo'] }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
        <div class="mt-8 flex flex-col gap-4">
        @if (! $cliente && auth()->check())
            <form method="post" action="/sair" class="flex items-center justify-between gap-2 rounded-ctl bg-lateral-ativo px-3 py-2.5">
                @csrf
                <span class="min-w-0 truncate text-corpo text-white" title="{{ auth()->user()->email }}">{{ auth()->user()->name }}</span>
                <button type="submit" class="shrink-0 text-legenda font-medium uppercase text-lateral-apoio hover:text-white">Sair</button>
            </form>
        @endif
        <div class="flex flex-col gap-4 rounded-ctl border border-lateral-ativo px-3 py-4">
            <span class="flex size-8 items-center justify-center rounded-ctl bg-lateral-ativo"><x-icone nome="icon-message" /></span>
            <span class="flex flex-col gap-1">
                <span class="text-corpo font-medium text-white">Precisa de ajuda?</span>
                <span class="text-sobrelinha text-lateral-apoio">{{ $cliente ? 'Fale com a equipe da Alfama Web que enviou este link.' : 'Fale com o time de produto da Alfama Web.' }}</span>
            </span>
        </div>
        </div>
    </aside>
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 shrink-0 items-center justify-end gap-2 px-8 py-3">
            <span class="flex items-center gap-1.5 pr-2 text-corpo text-texto-2"><span class="size-1.5 rounded-full {{ $cor }}"></span>{{ $aviso['texto'] }}</span>
            <span class="flex h-10 items-center gap-1.5 rounded-ctl border border-borda bg-surface px-3 text-corpo font-medium text-texto-corpo"><x-icone nome="icon-alert" /> Ajuda</span>
        </header>
        {{ $barra }}
        <main class="flex flex-1 flex-col px-8 pb-6 pt-4">{{ $slot }}</main>
    </div>
</div>
</x-layouts.base>
