@props(['menu', 'cliente' => false, 'projeto' => null, 'barra' => null, 'titulo' => null])
@php
    $aviso = $cliente ? ['texto' => 'Tudo o que você faz fica salvo', 'tom' => 'verde'] : \App\Motor\IA\Fabrica::aviso();
    $cor = ['verde' => 'bg-sucesso', 'laranja' => 'bg-atencao'][$aviso['tom']] ?? 'bg-erro';
    $caminho = '/'.trim(request()->path(), '/');
    $wpp = \App\View\Ui::whatsapp($projeto['nome'] ?? null);
    $item = 'flex items-center gap-2 whitespace-nowrap rounded-ctl p-3 text-corpo font-medium uppercase text-white';
@endphp
<x-layouts.base :titulo="$titulo">
<div class="flex min-h-screen bg-canvas">
    <aside class="sticky top-0 flex h-screen w-60 shrink-0 flex-col justify-between overflow-y-auto overflow-x-hidden bg-lateral p-8 transition-[width,padding] duration-300 recolhido:w-[88px] recolhido:px-5">
        <div class="flex flex-col gap-6">
            <a @if (! $cliente) href="/" @endif class="flex items-center gap-2">
                <span class="flex size-[46px] shrink-0 items-center justify-center rounded-[10px] bg-[#0057fc]"><x-icone nome="glyph" :tamanho="26" /></span>
                <span class="flex w-[113px] flex-col gap-2 recolhido:hidden">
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
                    <div class="flex flex-col gap-3 rounded-ctl bg-lateral-ativo px-3 py-3 recolhido:hidden">
                        <span class="flex flex-col gap-0.5">
                            <span class="text-sobrelinha font-medium uppercase tracking-[0.66px] text-lateral-apoio">Seu site</span>
                            <span class="text-corpo font-medium text-white">{{ $projeto['nome'] }}</span>
                        </span>
                        @if ($projeto['partes'])
                            <span class="flex flex-col gap-1.5">
                                <span class="h-1 w-full overflow-hidden rounded-full bg-lateral"><span class="encher block h-full rounded-full bg-sucesso" style="width: {{ round($projeto['aprovadas'] / $projeto['partes'] * 100) }}%"></span></span>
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
                <a href="/#novo-cliente" title="Novo cliente" class="flex h-11 w-full items-center justify-center gap-2 whitespace-nowrap rounded-ctl bg-primaria px-5 py-2.5 text-botao font-medium uppercase text-white hover:bg-primaria-escura recolhido:px-0">
                    <x-icone nome="icon-plus" /> <span class="recolhido:hidden">Novo cliente</span>
                </a>
                <div class="flex flex-col gap-4" data-tutorial="menu-equipe">
                    <p class="text-corpo font-medium uppercase text-lateral-rotulo recolhido:hidden">Menu</p>
                    <nav class="flex flex-col gap-2">
                        @foreach ([['/', 'Início', 'nav-inicio-ativo'], ['/uso', 'Uso da IA', 'nav-uso'], ['/configuracoes', 'Configurações', 'nav-config']] as [$href, $rotulo, $icone])
                            <a href="{{ $href }}" title="{{ $rotulo }}" @if ($caminho === $href) aria-current="page" @endif class="{{ $item }} {{ $caminho === $href ? 'bg-lateral-ativo' : 'hover:bg-lateral-ativo' }}">
                                <span class="flex size-6 shrink-0 items-center justify-center"><x-icone :nome="$icone" /></span>
                                <span class="recolhido:hidden">{{ $rotulo }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>
            @endif
            @if ($menu)
            <div class="flex flex-col gap-4">
                @if ($cliente)
                    <p class="text-corpo font-medium uppercase text-lateral-rotulo recolhido:hidden">Menu</p>
                @else
                    <div class="flex flex-col gap-0.5 recolhido:hidden">
                        <p class="text-sobrelinha font-medium uppercase tracking-[0.66px] text-lateral-rotulo">Cliente</p>
                        <p class="truncate text-corpo font-medium text-white" title="{{ $projeto['nome'] }}">{{ $projeto['nome'] }}</p>
                    </div>
                @endif
                <nav class="flex flex-col gap-2">
                    @foreach ($menu as $m)
                        @php($ativo = $m['href'] === '/' ? $caminho === '/' : (str_starts_with($caminho, $m['href']) || (! empty($m['tambem']) && str_starts_with($caminho, $m['tambem']))))
                        <a href="{{ $m['href'] }}" title="{{ $m['rotulo'] }}" @if ($ativo) aria-current="page" @endif class="{{ $item }} {{ $ativo ? 'bg-lateral-ativo' : 'hover:bg-lateral-ativo' }}">
                            <span class="flex size-6 shrink-0 items-center justify-center"><x-icone :nome="$m['icone']" /></span>
                            <span class="recolhido:hidden">{{ $m['rotulo'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>
            @endif
        </div>
        <div class="mt-8 flex flex-col gap-4">
        @if (! $cliente && auth()->check())
            <form method="post" action="/sair">
                @csrf
                <button type="submit" title="Sair" class="{{ $item }} h-12 w-full hover:bg-lateral-ativo">
                    <span class="flex size-6 shrink-0 items-center justify-center"><x-icone nome="nav-sair" /></span>
                    <span class="recolhido:hidden">Sair</span>
                </button>
            </form>
        @endif
        <div class="flex min-h-[194px] flex-col justify-between gap-2 rounded-ctl border border-lateral-ativo px-3 py-4 recolhido:hidden" data-tutorial="ajuda">
            <span class="flex size-8 items-center justify-center rounded-ctl bg-lateral-ativo"><x-icone nome="icon-message" /></span>
            <span class="flex flex-col gap-1 pt-2">
                <span class="text-corpo font-medium text-white">Precisa de ajuda?</span>
                <span class="text-sobrelinha leading-[normal] text-lateral-apoio">Fale com {{ $cliente ? 'a equipe' : 'um especialista' }} da Alfama Web pelo WhatsApp.</span>
            </span>
            <a href="{{ $wpp }}" target="_blank" rel="noopener" class="flex w-full items-center justify-center rounded-ctl bg-surface px-3 py-2.5 text-botao font-medium uppercase text-texto hover:bg-muted">WhatsApp</a>
        </div>
        <a href="{{ $wpp }}" target="_blank" rel="noopener" title="Precisa de ajuda? Fale pelo WhatsApp" class="hidden size-12 items-center justify-center rounded-ctl border border-lateral-ativo hover:bg-lateral-ativo recolhido:flex"><x-icone nome="icon-message" /></a>
        </div>
    </aside>
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 shrink-0 items-center justify-end gap-2 px-8 py-3">
            <button type="button" data-tutorial="recolher" class="mr-auto flex size-10 items-center justify-center rounded-ctl border border-borda bg-surface hover:border-primaria"
                onclick="const r = document.documentElement.dataset.menu === 'recolhido'; if (r) delete document.documentElement.dataset.menu; else document.documentElement.dataset.menu = 'recolhido'; try { localStorage.setItem('menu', r ? 'aberto' : 'recolhido') } catch {}"
                aria-label="Recolher ou expandir o menu" title="Recolher ou expandir o menu"><x-icone nome="icon-menu-lateral" /></button>
            <span data-tutorial="status-ia" class="flex items-center gap-1.5 pr-2 text-corpo text-texto-2"><span class="size-1.5 rounded-full {{ $cor }}"></span>{{ $aviso['texto'] }}</span>
            @if ($projeto || $caminho === '/')
                <button type="button" data-tutorial-abrir onclick="window.tutorial?.abrir()" class="flex h-10 items-center gap-1.5 rounded-ctl border border-borda bg-surface px-3 text-corpo font-medium text-texto-corpo hover:border-primaria"><x-icone nome="icon-eye" /> Como usar</button>
            @endif
            <a href="{{ $wpp }}" target="_blank" rel="noopener" title="Falar com a Alfama Web pelo WhatsApp" class="flex h-10 items-center gap-1.5 rounded-ctl border border-borda bg-surface px-3 text-corpo font-medium text-texto-corpo hover:border-primaria"><x-icone nome="icon-alert" /> Ajuda</a>
            @if (! $cliente && auth()->check())
                @php($usuario = auth()->user())
                <div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false" @keydown.escape="aberto = false">
                    <button type="button" @click="aberto = !aberto" :aria-expanded="aberto" class="flex h-10 items-center gap-2 rounded-ctl border border-borda bg-surface py-2 pl-2 pr-2.5 text-corpo font-medium text-texto-corpo hover:border-primaria">
                        <span class="flex size-6 items-center justify-center rounded-[4px] bg-primaria text-legenda font-medium uppercase text-white">{{ mb_substr($usuario->name, 0, 1) }}</span>
                        {{ $usuario->name }}
                        <x-icone nome="icon-chevron-down" />
                    </button>
                    <div x-show="aberto" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-1 scale-95" class="absolute right-0 top-12 z-20 origin-top-right flex w-64 flex-col rounded-ctl border border-borda bg-surface p-2 shadow-[0px_6px_12px_0px_rgba(85,94,102,0.12)]">
                        <span class="truncate px-3 py-2 text-legenda text-texto-2">{{ $usuario->email }}</span>
                        <form method="post" action="/sair">
                            @csrf
                            <button type="submit" class="w-full rounded-etiqueta px-3 py-2 text-left text-corpo font-medium text-texto hover:bg-subtle">Sair</button>
                        </form>
                    </div>
                </div>
            @endif
        </header>
        {{ $barra }}
        <main class="surgir flex flex-1 flex-col px-8 pb-6 pt-4">{{ $slot }}</main>
    </div>
</div>
</x-layouts.base>
