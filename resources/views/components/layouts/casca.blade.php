@props(['menu', 'cliente' => false, 'projeto' => null, 'barra' => null, 'titulo' => null])
@php
    $aviso = $cliente ? ['texto' => 'Tudo o que você faz fica salvo', 'tom' => 'verde'] : \App\Motor\IA\Fabrica::aviso();
    $cor = ['verde' => 'bg-sucesso', 'laranja' => 'bg-atencao'][$aviso['tom']] ?? 'bg-erro';
    $caminho = '/'.trim(request()->path(), '/');
    $email = config('agente.contato_email');
@endphp
<x-layouts.base :titulo="$titulo">
<div class="flex min-h-screen bg-canvas">
    <aside class="sticky top-0 flex h-screen w-60 shrink-0 flex-col justify-between overflow-y-auto bg-lateral p-8">
        <div class="flex flex-col gap-6">
            <a @if (! $cliente) href="/" @endif class="flex items-center gap-2">
                <span class="flex size-[46px] shrink-0 items-center justify-center rounded-[10px] bg-[#0057fc]"><x-icone nome="glyph" :tamanho="26" /></span>
                <span class="flex w-[113px] flex-col gap-2">
                    <span class="text-corpo leading-4 text-white">
                        <span class="block font-medium">Seu Gerador</span>
                        <span class="font-medium">de </span><span class="font-bold text-alfama">Conteúdo</span>
                    </span>
                    <img src="/icones/logo-alfama-dark.svg" alt="Alfama Web" width="66" height="9" class="h-[9px] w-[66.375px]">
                </span>
            </a>
            <div class="h-px w-full bg-lateral-ativo"></div>
            @if ($cliente)
                @if ($projeto)
                    <div class="flex flex-col gap-3 rounded-ctl bg-lateral-ativo px-3 py-3">
                        <span class="flex flex-col gap-0.5">
                            <span class="text-sobrelinha font-medium uppercase tracking-[0.66px] text-lateral-apoio">Seu site</span>
                            <span class="text-corpo font-medium text-white">{{ $projeto['nome'] }}</span>
                        </span>
                        @if ($projeto['partes'])
                            <span class="flex flex-col gap-1.5">
                                <span class="h-1 w-full overflow-hidden rounded-full bg-lateral"><span class="block h-full rounded-full bg-sucesso" style="width: {{ round($projeto['aprovadas'] / $projeto['partes'] * 100) }}%"></span></span>
                                <span class="text-sobrelinha text-lateral-apoio">{{ $projeto['aprovadas'] }} de {{ $projeto['partes'] }} partes aprovadas</span>
                            </span>
                        @endif
                        @if ($projeto['enviado'])
                            <span class="text-sobrelinha text-lateral-apoio">Enviado para a equipe em {{ $projeto['enviado'] }}</span>
                        @elseif ($projeto['validade'])
                            <span class="text-sobrelinha text-lateral-apoio">Link válido até {{ $projeto['validade'] }}</span>
                        @endif
                    </div>
                @endif
            @else
                <a href="/#novo-cliente" class="flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-ctl bg-primaria px-5 py-2.5 text-botao font-medium uppercase text-white hover:bg-primaria-escura">
                    <x-icone nome="icon-plus" /> Novo cliente
                </a>
                <a href="/" @if ($caminho === '/') aria-current="page" @endif class="flex items-center gap-2 whitespace-nowrap rounded-ctl p-3 text-corpo font-medium uppercase text-white {{ $caminho === '/' ? 'bg-lateral-ativo' : 'hover:bg-lateral-ativo' }}">
                    <span class="flex size-6 items-center justify-center"><x-icone nome="nav-inicio-ativo" /></span>
                    Todos os clientes
                </a>
                <a href="/uso" @if ($caminho === '/uso') aria-current="page" @endif class="-mt-4 flex items-center gap-2 whitespace-nowrap rounded-ctl p-3 text-corpo font-medium uppercase text-white {{ $caminho === '/uso' ? 'bg-lateral-ativo' : 'hover:bg-lateral-ativo' }}">
                    <span class="flex size-6 items-center justify-center"><x-icone nome="nav-config" /></span>
                    Uso da IA
                </a>
                <a href="/configuracoes" @if ($caminho === '/configuracoes') aria-current="page" @endif class="-mt-4 flex items-center gap-2 whitespace-nowrap rounded-ctl p-3 text-corpo font-medium uppercase text-white {{ $caminho === '/configuracoes' ? 'bg-lateral-ativo' : 'hover:bg-lateral-ativo' }}">
                    <span class="flex size-6 items-center justify-center"><x-icone nome="nav-config" /></span>
                    Configurações da IA
                </a>
            @endif
            @if ($menu)
            <div class="flex flex-col gap-4">
                @if ($cliente || ! $projeto)
                    <p class="text-corpo font-medium uppercase text-lateral-rotulo">Menu</p>
                @else
                    <div class="flex flex-col gap-0.5">
                        <p class="text-sobrelinha font-medium uppercase tracking-[0.66px] text-lateral-rotulo">Cliente</p>
                        <p class="truncate text-corpo font-medium text-white" title="{{ $projeto['nome'] }}">{{ $projeto['nome'] }}</p>
                    </div>
                @endif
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
            @endif
        </div>
        <div class="mt-8 flex flex-col gap-4">
        @if (! $cliente && auth()->check())
            <form method="post" action="/sair" class="flex items-center justify-between gap-2 rounded-ctl bg-lateral-ativo px-3 py-2.5">
                @csrf
                <span class="min-w-0 truncate text-corpo text-white" title="{{ auth()->user()->email }}">{{ auth()->user()->name }}</span>
                <button type="submit" class="shrink-0 text-legenda font-medium uppercase text-lateral-apoio hover:text-white">Sair</button>
            </form>
        @endif
        <div class="flex flex-col gap-4 rounded-ctl border border-lateral-ativo px-3 py-4" data-tutorial="ajuda" x-data="{ copiado: false }">
            <span class="flex size-8 items-center justify-center rounded-ctl bg-lateral-ativo"><x-icone nome="icon-message" /></span>
            <span class="flex flex-col gap-1">
                <span class="text-corpo font-medium text-white">Precisa de ajuda?</span>
                <span class="text-sobrelinha text-lateral-apoio">{{ $cliente ? 'Fale com a equipe da Alfama Web pelo e-mail:' : 'Fale com o time da Alfama Web pelo e-mail:' }}</span>
            </span>
            <span class="flex flex-col gap-2">
                <a href="mailto:{{ $email }}" class="break-all text-sobrelinha font-medium text-white hover:underline">{{ $email }}</a>
                <button type="button" @click="navigator.clipboard.writeText(@js($email)).then(() => { copiado = true; setTimeout(() => copiado = false, 2000) })"
                    class="rounded-ctl bg-lateral-ativo px-3 py-1.5 text-legenda font-medium uppercase text-white hover:bg-primaria" x-text="copiado ? 'E-mail copiado ✓' : 'Copiar e-mail'">Copiar e-mail</button>
            </span>
        </div>
        </div>
    </aside>
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 shrink-0 items-center justify-end gap-2 px-8 py-3">
            <span class="flex items-center gap-1.5 pr-2 text-corpo text-texto-2"><span class="size-1.5 rounded-full {{ $cor }}"></span>{{ $aviso['texto'] }}</span>
            @if ($projeto)
                <button type="button" data-tutorial-abrir onclick="window.tutorial?.abrir()" class="flex h-10 items-center gap-1.5 rounded-ctl border border-borda bg-surface px-3 text-corpo font-medium text-texto-corpo hover:border-primaria"><x-icone nome="icon-eye" /> Como usar</button>
            @endif
            <a href="mailto:{{ $email }}" title="{{ $email }}" class="flex h-10 items-center gap-1.5 rounded-ctl border border-borda bg-surface px-3 text-corpo font-medium text-texto-corpo hover:border-primaria"><x-icone nome="icon-alert" /> Ajuda</a>
        </header>
        {{ $barra }}
        <main class="flex flex-1 flex-col px-8 pb-6 pt-4">{{ $slot }}</main>
    </div>
</div>
</x-layouts.base>
