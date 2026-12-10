@php
    $etapas = \App\Models\Projeto::ETAPAS;
    $rotulos = ['empresa' => ['Falta a empresa', 'neutro'], 'perguntas' => ['Faltam as perguntas', 'laranja'], 'textos' => ['Conteúdo em revisão', 'azul']];
    $passos = ['Coloque o mapa na pasta ou envie o .zip', 'Conte sobre a empresa', 'Responda às perguntas do site', 'Revise, aprove e baixe o conteúdo'];
@endphp
<x-layouts.casca :menu="[]" titulo="Início">
    <x-tutorial tela="inicio" :auto="true" />
    <x-titulo :trilha="['Início', 'Visão geral']" apoio="O que você quer fazer hoje?">
        Olá{{ auth()->user()?->name ? ', '.strtok(auth()->user()->name, ' ') : '' }}!
        @if ($novos)
            <x-slot:acoes><x-selo tom="laranja">{{ $novos }} {{ $novos === 1 ? 'novo envio de cliente' : 'novos envios de clientes' }}</x-selo></x-slot:acoes>
        @endif
    </x-titulo>
    <div class="flex flex-col gap-8">
        @if ($erros)
            <x-aviso tom="vermelho"><strong>Mapas que não puderam ser lidos:</strong> {{ collect($erros)->map(fn ($e) => "{$e['arquivo']} ({$e['motivo']})")->join(' · ') }}</x-aviso>
        @endif
        <section data-tutorial="inicio-comece" class="flex flex-wrap items-center gap-8 rounded-card border border-primaria bg-surface px-8 py-6">
            <div class="flex min-w-[320px] flex-1 flex-col items-start gap-4">
                <x-selo tom="roxo">Comece aqui</x-selo>
                <h2 class="text-h2 font-medium text-texto">Gere o conteúdo do site a partir do mapa de conteúdo</h2>
                <p class="text-botao font-normal text-texto-2">Cada mapa colocado na pasta <code class="text-corpo">{{ $pasta }}</code> vira um cliente. Em poucos minutos você recebe títulos, textos e botões do tamanho certo para cada espaço do layout. As imagens são do cliente: o Gerador indica o que usar em cada espaço.</p>
                @if ($projetos)
                    <x-link-botao :href="'/p/'.$projetos[0]['p']->slug.'/'.$projetos[0]['p']->etapa" dir="icon-arrow-right-white">Começar agora</x-link-botao>
                @endif
            </div>
            <ol class="flex w-[320px] flex-col gap-2">
                @foreach ($passos as $i => $t)
                    <li class="flex items-center gap-2 rounded-ctl bg-canvas px-3 py-2">
                        <span class="flex size-[22px] items-center justify-center rounded-[11px] bg-roxo text-corpo font-medium text-white">{{ $i + 1 }}</span>
                        <span class="text-corpo font-medium text-texto-corpo">{{ $t }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
        <div class="flex flex-wrap items-start gap-6">
            <section data-tutorial="inicio-clientes" class="min-w-[480px] flex-1 overflow-hidden rounded-card bg-surface">
                <div class="flex items-center justify-between px-6 py-5">
                    <h2 class="text-h5 font-medium text-texto">Clientes</h2>
                    <span class="text-corpo text-texto-2">{{ count($projetos) }} {{ count($projetos) === 1 ? 'cliente' : 'clientes' }}</span>
                </div>
                @forelse ($projetos as $x)
                    @php
                        $p = $x['p'];
                        $iEtapa = array_search($p->etapa, $etapas, true);
                        $pct = $p->etapa === 'textos' && $x['total'] ? max(66, (int) round($x['aprovadas'] / $x['total'] * 100)) : (int) round($iEtapa / count($etapas) * 100);
                        $pronto = $p->etapa === 'textos' && $x['total'] > 0 && $x['aprovadas'] === $x['total'];
                        $href = "/p/{$p->slug}/{$p->etapa}";
                    @endphp
                    <div class="flex items-center gap-4 border-t border-borda px-6 py-4">
                        <div class="h-12 w-[72px] shrink-0 overflow-hidden rounded-etiqueta border border-borda bg-muted" @if ($x['img']) style="background-image: url('/p/{{ $p->slug }}/captura/{{ $x['img'] }}'); background-size: 100% auto; background-position: top" @endif></div>
                        <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <a href="{{ $href }}" class="text-corpo font-medium text-texto hover:text-primaria">{{ $p->nome }}</a>
                                @if ($x['envio'] && ! $x['envio']['visto'])<x-selo tom="laranja">Cliente enviou · novo</x-selo>
                                @elseif ($x['envio'])<x-selo tom="verde">Enviado pelo cliente</x-selo>
                                @elseif ($pronto)<x-selo tom="verde">Pronto para usar</x-selo>
                                @else<x-selo :tom="$rotulos[$p->etapa][1]">{{ $rotulos[$p->etapa][0] }}</x-selo>@endif
                            </div>
                            <p class="text-legenda text-texto-2">
                                {{ $p->etapa === 'textos' && $x['total'] ? "{$x['aprovadas']} de {$x['total']} partes aprovadas" : 'Parou no passo '.($iEtapa + 1).' de '.(count($etapas) + 1) }}
                                • Criado em {{ $p->created_at->setTimezone('America/Sao_Paulo')->format('d/m/Y') }}
                            </p>
                            <div class="h-1.5 w-[260px] max-w-full overflow-hidden rounded-[3px] bg-muted">
                                <div class="encher h-full rounded-[3px] {{ $pronto ? 'bg-sucesso' : 'bg-primaria' }}" style="width: {{ $pronto ? 100 : $pct }}%"></div>
                            </div>
                        </div>
                        <x-link-botao :href="$href" :tipo="$p->etapa === 'textos' && ! $pronto ? 'primario' : 'secundario'" class="w-[205px]">
                            {{ $pronto ? 'Ver conteúdo' : ($p->etapa === 'textos' ? 'Continuar revisão' : 'Continuar') }}
                        </x-link-botao>
                    </div>
                @empty
                    <p class="border-t border-borda px-6 py-6 text-corpo text-texto-2">Nenhum cliente ainda. Coloque o pacote-&lt;cliente&gt;.zip na pasta {{ $pasta }} e atualize a página, ou envie o arquivo ao lado.</p>
                @endforelse
            </section>
            <div class="flex w-[340px] flex-col gap-6">
                <div data-tutorial="inicio-uso"><x-consumo-ia :c="$consumo" /></div>
                <x-card id="novo-cliente" data-tutorial="inicio-novo">
                    <h2 class="mb-1 text-grande font-medium text-texto">Novo cliente</h2>
                    <p class="mb-5 text-corpo text-texto-2">Se o mapa não estiver na pasta, envie o pacote aqui.</p>
                    <form method="post" action="/projetos" enctype="multipart/form-data" class="flex flex-col gap-5">
                        @csrf
                        <div>
                            <label for="nome" class="mb-2 block text-corpo font-medium text-texto">Nome do cliente</label>
                            <input id="nome" name="nome" value="{{ old('nome') }}" placeholder="Ex.: Parque Arvoredo" required class="{{ \App\View\Ui::ENTRADA }}">
                        </div>
                        <div>
                            <label for="arquivo" class="mb-2 block text-corpo font-medium text-texto">Pacote do mapa (.zip)</label>
                            <input id="arquivo" name="arquivo" type="file" accept=".zip,application/zip" required class="block w-full text-pequeno file:mr-3 file:h-10 file:rounded-ctl file:border-0 file:bg-primaria-suave file:px-4 file:font-medium file:text-primaria">
                        </div>
                        @if (session('erroNovo'))<x-aviso tom="vermelho">{{ session('erroNovo') }}</x-aviso>@endif
                        <button type="submit" class="{{ \App\View\Ui::botao() }}"><x-icone nome="icon-plus" /> Criar cliente</button>
                    </form>
                </x-card>
                <x-card class="flex flex-col gap-4">
                    <h3 class="text-grande font-medium text-texto">Ficou com dúvida?</h3>
                    <p class="text-corpo text-texto-2">O tutorial mostra cada parte desta tela em menos de um minuto. O mapa de conteúdo é gerado pela skill do Claude a partir do Figma.</p>
                    <div class="flex flex-col gap-2">
                        <button type="button" onclick="window.tutorial?.abrir()" class="{{ \App\View\Ui::botao('secundario', 'h-11 w-full') }}"><x-icone nome="icon-eye" /> Ver o tutorial</button>
                        <a href="{{ \App\View\Ui::whatsapp() }}" target="_blank" rel="noopener" class="{{ \App\View\Ui::botao('fantasma', 'h-11 w-full') }}">Falar no WhatsApp</a>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.casca>
