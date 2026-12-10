@php
    $bt = \App\View\Ui::class;
    $rota = "/{$base}/{$p->slug}";
    $secoes = $vista ? collect($vista['paginas'])->flatMap(fn ($pg) => $pg['secoes']) : collect();
    $aprovadas = $secoes->where('aprovada', true)->count();
    $atual = $vista ? (collect($vista['paginas'])->firstWhere('id', $pagina) ?? ($vista['paginas'][0] ?? null)) : null;
    $quando = $envio ? \Illuminate\Support\Carbon::parse($envio['em'])->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') : '';
    $perfil = \App\Servidor\Fluxo::perfil($p) ?? [];
    $tudoAprovado = $secoes->count() > 0 && $aprovadas === $secoes->count();
    $textosTodos = $vista ? collect($vista['paginas'])->flatMap(fn ($pg) => collect($pg['secoes'])->map(fn ($s) => [$pg['nome'], $s])) : collect();
    $palavras = $textosTodos->sum(fn ($x) => collect($x[1]['campos'])->sum(fn ($c) => $c['editavel'] && $c['texto'] ? count(preg_split('/\s+/u', trim($c['texto']))) : 0));
    $paraCopiar = $textosTodos->map(fn ($x) => "{$x[0]} · {$x[1]['nome']}\n".collect($x[1]['campos'])->filter(fn ($c) => $c['editavel'] && $c['texto'])->map(fn ($c) => "{$c['nome']}: {$c['texto']}")->join("\n"))->join("\n\n");
    $buscas = \App\Servidor\Fluxo::palavrasChave($p);
    $buscaPrincipal = $buscas['home'] ?? (array_values($buscas)[0] ?? null);
    $resumo = (string) $p->perfil()->value('resumo');
    $mascara = fn ($i) => "mask: url('/icones/{$i}.svg') center / contain no-repeat; -webkit-mask: url('/icones/{$i}.svg') center / contain no-repeat";
    $etapasGeracao = ['Entendendo a sua empresa', 'Adaptando ao ramo'.(! empty($perfil['ramo']) && $perfil['ramo'] !== 'Outro' ? ' de '.mb_strtolower($perfil['ramo']) : ' da empresa'), 'Lendo os espaços do layout', 'Escolhendo palavras para aparecer no Google', 'Pensando no que o visitante deve fazer', 'Escrevendo cada parte da página', 'Conferindo se tudo cabe no layout'];
    $arquivos = ['pacote-wordpress.zip' => 'Pacote para o WordPress', 'respostas.json' => 'JSON do mapa', 'respostas.csv' => 'Planilha', 'relatorio.md' => 'Relatório'] + ($nImagens ? ['imagens.zip' => "Imagens ({$nImagens})"] : []);
@endphp
<x-layouts.projeto :p="$p" :base="$base" :etapa="$usar ? 'usar' : 'textos'">
<div class="flex flex-1 flex-col" x-data="{ copiado: false, enviado: false, confirmar: false, pendente: false, erroEnvio: null,
    copiar() { navigator.clipboard.writeText(@js($paraCopiar)).then(() => { this.copiado = true; setTimeout(() => this.copiado = false, 2500) }) },
    async mandar() { this.confirmar = false; this.pendente = true; this.erroEnvio = null; const r = await window.enviar('{{ $rota }}/enviar'); this.pendente = false; if (r.erro) this.erroEnvio = r.erro; else this.enviado = true; } }">
    @unless ($usar)<x-tutorial tela="textos" :auto="$base === 'c'" />@endunless
    <x-titulo :trilha="array_merge($cliente ? [] : ['Início'], [$p->nome], $usar ? ['Aprovar e usar'] : ($atual ? [$atual['nome']] : []))" :apoio="$usar ? 'Escolha como levar o conteúdo aprovado para o site.' : ($gerando ? 'Pode acompanhar aqui ou voltar depois: o que ficar pronto fica salvo.' : 'Leia cada parte, mude o que quiser e aprove. Simples assim.')">
        {{ $usar ? 'Aprovar e usar' : ($gerando ? 'Gerando seus textos' : ($secoes->count() ? 'Seus textos estão prontos!' : 'Vamos escrever o conteúdo')) }}
        <x-slot:acoes>
            @if ($secoes->count())<x-selo :tom="$aprovadas === $secoes->count() ? 'verde' : 'azul'">{{ $aprovadas }} de {{ $secoes->count() }} aprovadas</x-selo>@endif
            @unless ($cliente)
                <x-enviar-cliente :p="$p" />
            @endunless
        </x-slot:acoes>
    </x-titulo>

    @if ($erro || ! $vista)
        <x-aviso tom="vermelho">{{ $erro ?? 'Sem conteúdo ainda.' }}</x-aviso>
    @else
        @if ($envio)
            <div class="mb-4"><x-aviso tom="verde">{{ $cliente ? "Você enviou o conteúdo para a Alfama em {$quando}. Agora é com a nossa equipe: se precisar mudar algo, fale com a gente pelo WhatsApp." : "O cliente finalizou e enviou o conteúdo em {$quando}." }}</x-aviso></div>
        @endif

        @unless ($usar)
        <div class="mb-6" data-tutorial="textos-progresso" x-data="painelGeracao(@js($rota))" x-init="iniciar()">
            <template x-if="!e"><x-card><p class="text-corpo text-texto-2">Carregando…</p></x-card></template>
            <template x-if="e && (rodando || prontas === 0)">
                <section class="surgir flex flex-col gap-5 rounded-card bg-surface p-8">
                    <span class="flex size-11 items-center justify-center rounded-ctl bg-primaria-suave"><span class="size-5 bg-primaria" style="{{ $mascara('ramo-sparkles') }}"></span></span>
                    <div class="flex flex-col gap-1.5">
                        <h2 class="text-h3 font-medium text-texto" x-text="rodando ? 'Escrevendo os textos do seu site…' : 'Tudo pronto para escrever'"></h2>
                        <p class="text-botao font-normal text-texto-2" x-text="rodando ? 'Isso leva alguns minutos. Estamos juntando tudo o que você contou com o layout.' : 'O Gerador já tem a empresa e as respostas. Quando quiser, é só começar.'"></p>
                    </div>
                    <template x-if="rodando">
                        <div class="flex flex-col gap-5">
                            <div class="flex flex-col gap-2">
                                <div class="flex items-center justify-between gap-3 text-corpo">
                                    <span class="font-medium text-texto" x-text="e.estado === 'na_fila' ? 'Preparando a escrita…' : `Escrevendo: ${atual?.nome ?? '…'} (parte ${parteAtual} de ${total})`"></span>
                                    <span class="font-medium text-primaria" x-text="`${pct}%`"></span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-muted"><div class="h-full rounded-full bg-[linear-gradient(90deg,#1ed7f5,#7b61ff)] transition-[width] duration-700 ease-out" :style="`width: ${Math.max(pct, 4)}%`"></div></div>
                            </div>
                            <ul class="flex flex-col gap-2.5">
                                @foreach ($etapasGeracao as $n => $rotuloEtapa)
                                    <li class="flex items-center gap-2.5 text-botao" :class="etapaAtual > {{ $n }} ? 'text-texto-corpo' : (etapaAtual === {{ $n }} ? 'font-medium text-texto' : 'text-texto-apoio')">
                                        <span class="flex size-[18px] shrink-0 items-center justify-center rounded-[4px] transition-colors duration-300"
                                            :class="etapaAtual > {{ $n }} ? 'bg-sucesso' : (etapaAtual === {{ $n }} ? 'rounded-full border-[5px] border-primaria bg-surface' : 'border border-borda bg-surface')">
                                            <img x-show="etapaAtual > {{ $n }}" src="/icones/icon-check-white.svg" alt="" width="12" height="12">
                                        </span>
                                        {{ $rotuloEtapa }}
                                    </li>
                                @endforeach
                            </ul>
                            <div class="flex items-start gap-2 rounded-ctl bg-primaria-suave px-4 py-3.5">
                                <x-icone nome="dica-alert" :tamanho="18" />
                                <div class="flex flex-col gap-0.5">
                                    <p class="text-corpo font-medium text-texto">Pode fechar esta tela</p>
                                    <p class="text-pequeno text-texto-2">O Gerador continua escrevendo. Quando você voltar, o que ficou pronto já estará aqui.</p>
                                </div>
                            </div>
                        </div>
                    </template>
                    <template x-if="!rodando"><div><button type="button" class="{{ $bt::botao() }}" @click="gerar()"><x-icone nome="icon-sparkles-white" /> Gerar o conteúdo</button></div></template>
                    <template x-if="e.mensagem"><div class="rounded-card px-4 py-3 text-corpo" :class="e.estado === 'erro' ? '{{ $bt::TONS['vermelho'] }}' : '{{ $bt::TONS['laranja'] }}'" x-text="e.mensagem"></div></template>
                    <template x-if="erro"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
                </section>
            </template>
            <template x-if="e && !rodando && prontas > 0 && !tudoPronto">
                <x-card class="flex flex-wrap items-center gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <p class="text-corpo font-medium" x-text="titulo"></p>
                            <span class="text-pequeno font-medium text-primaria" x-text="`${pct}%`"></span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted"><div class="h-full rounded-full bg-primaria transition-[width] duration-700 ease-out" :style="`width: ${pct}%`"></div></div>
                        <p x-show="comErro > 0" class="mt-2 text-legenda text-erro" x-text="`${comErro} com erro`"></p>
                        <p x-show="e.estado === 'interrompida'" class="mt-2 text-legenda text-atencao">A geração foi interrompida. Clique em Continuar: as partes prontas ficam salvas.</p>
                        <p x-show="e.mensagem" class="mt-2 text-legenda" :class="e.estado === 'erro' ? 'text-erro' : 'text-atencao'" x-text="e.mensagem"></p>
                        <p x-show="erro" class="mt-2 text-legenda text-erro" x-text="erro"></p>
                    </div>
                    <button type="button" class="{{ $bt::botao() }}" @click="gerar()">Continuar</button>
                </x-card>
            </template>
            <template x-if="novas"><div class="mt-4 flex items-center justify-between rounded-card px-4 py-3 text-corpo {{ $bt::TONS['azul'] }}"><span>Há partes novas prontas.</span><button type="button" class="font-medium underline" @click="window.atualizarTela()">Atualizar a tela</button></div></template>
        </div>

        @if ($tudoAprovado)
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-card bg-sucesso-suave px-5 py-3.5">
                <span class="flex items-center gap-2 text-corpo font-medium text-sucesso"><x-icone nome="meta-check" /> Tudo aprovado! Agora é escolher como usar o conteúdo.</span>
                <a href="{{ $rota }}/usar" class="text-corpo font-medium text-primaria hover:underline">Continuar para aprovar e usar →</a>
            </div>
        @endif
        @endunless

        @if ($usar)
            <section class="surgir mb-8 flex flex-col gap-6" id="usar">
                <div class="flex items-center gap-4 rounded-card px-6 py-5 {{ $tudoAprovado ? 'bg-sucesso-suave' : 'bg-atencao-suave' }}">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-ctl {{ $tudoAprovado ? 'bg-sucesso' : 'bg-atencao' }}"><x-icone nome="icon-check-white" :tamanho="22" /></span>
                    <div class="flex flex-col gap-1">
                        <p class="text-h4 font-medium text-texto">{{ $tudoAprovado ? 'Tudo aprovado! Seu conteúdo está pronto.' : 'Ainda faltam '.($secoes->count() - $aprovadas).' de '.$secoes->count().' partes para aprovar.' }}</p>
                        <p class="text-corpo text-texto-2">@unless ($tudoAprovado)Dá para usar assim mesmo ou <a href="{{ $rota }}/textos" class="font-medium text-primaria hover:underline">voltar e revisar</a>. @endunless{{ $aprovadas }} de {{ $secoes->count() }} partes aprovadas · {{ number_format($palavras, 0, ',', '.') }} palavras{{ $buscaPrincipal ? " · pensado para aparecer em \"{$buscaPrincipal}\"" : '' }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-start gap-6">
                    <div class="flex min-w-[480px] flex-1 flex-col gap-4">
                        <h2 class="text-h5 font-medium text-texto">Como você quer usar o conteúdo?</h2>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            @php($cartao = 'flex flex-col items-start gap-3 rounded-card border border-transparent bg-surface p-5 text-left transition-[border-color,box-shadow] hover:border-primaria hover:shadow-[0px_6px_12px_0px_rgba(85,94,102,0.08)]')
                            @if ($cliente && $envio)
                                <a href="{{ \App\View\Ui::whatsapp($p->nome) }}" target="_blank" rel="noopener" class="{{ $cartao }}">
                                    <span class="flex w-full items-center justify-between gap-2">
                                        <span class="flex size-9 items-center justify-center rounded-ctl bg-sucesso-suave"><x-icone nome="meta-check" /></span>
                                        <x-selo tom="verde" :pequeno="true">Enviado em {{ $quando }}</x-selo>
                                    </span>
                                    <span class="text-grande font-medium text-texto">Conteúdo com a equipe da Alfama Web</span>
                                    <span class="text-corpo text-texto-2">Precisa mudar algo? Fale com a gente pelo WhatsApp.</span>
                                </a>
                            @elseif ($cliente)
                                <button type="button" class="{{ $cartao }}" :disabled="pendente" @click="confirmar = true">
                                    <span class="flex w-full items-center justify-between gap-2">
                                        <span class="flex size-9 items-center justify-center rounded-ctl bg-roxo-suave"><span class="size-4 bg-roxo" style="{{ $mascara('ramo-users') }}"></span></span>
                                        <x-selo tom="roxo" :pequeno="true">Serviço Alfama</x-selo>
                                    </span>
                                    <span class="text-grande font-medium text-texto" x-text="pendente ? 'Enviando…' : 'Enviar para a Alfama Web colocar no site'"></span>
                                    <span class="text-corpo text-texto-2">A equipe recebe o conteúdo aprovado e as imagens, e coloca tudo no seu site.</span>
                                </button>
                            @else
                                <a href="{{ $rota }}/baixar/textos.docx" class="{{ $cartao }}">
                                    <span class="flex size-9 items-center justify-center rounded-ctl bg-primaria-suave"><x-icone nome="icon-download" /></span>
                                    <span class="text-grande font-medium text-texto">Baixar em um documento Word</span>
                                    <span class="text-corpo text-texto-2">Ideal para enviar para outra pessoa revisar.</span>
                                </a>
                                <a href="{{ $rota }}/baixar/pacote-wordpress.zip" class="{{ $cartao }}">
                                    <span class="flex w-full items-center justify-between gap-2">
                                        <span class="flex size-9 items-center justify-center rounded-ctl bg-roxo-suave"><span class="size-4 bg-roxo" style="{{ $mascara('ramo-globe') }}"></span></span>
                                        <x-selo tom="roxo" :pequeno="true">Plugin Mapa de Conteúdo</x-selo>
                                    </span>
                                    <span class="text-grande font-medium text-texto">Pacote para o WordPress</span>
                                    <span class="text-corpo text-texto-2">Importe no site pelo plugin e os campos se preenchem sozinhos.</span>
                                </a>
                            @endif
                            <button type="button" class="{{ $cartao }}" @click="copiar()">
                                <span class="flex size-9 items-center justify-center rounded-ctl bg-primaria-suave"><x-icone nome="icon-copy" /></span>
                                <span class="text-grande font-medium text-texto" x-text="copiado ? 'Textos copiados ✓' : 'Copiar todos os textos'"></span>
                                <span class="text-corpo text-texto-2">Cole onde quiser: e-mail, WhatsApp ou outro documento.</span>
                            </button>
                            @unless ($cliente)
                                <div class="{{ $cartao }} hover:border-transparent hover:shadow-none">
                                    <span class="flex size-9 items-center justify-center rounded-ctl bg-primaria-suave"><x-icone nome="icon-download" /></span>
                                    <span class="text-grande font-medium text-texto">Outros formatos</span>
                                    <span class="flex flex-wrap gap-x-3 gap-y-1 text-corpo">
                                        @foreach (array_diff_key($arquivos, ['pacote-wordpress.zip' => 1]) as $arq => $rot)
                                            <a href="{{ $rota }}/baixar/{{ $arq }}" class="text-primaria underline-offset-2 hover:underline">{{ $rot }}</a>
                                        @endforeach
                                    </span>
                                </div>
                            @endunless
                        </div>
                        <p x-show="erroEnvio" x-cloak class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erroEnvio"></p>
                    </div>
                    @if ($buscaPrincipal)
                        <aside class="flex w-[340px] flex-col gap-2 rounded-card bg-surface p-5">
                            <p class="text-corpo font-medium text-texto">Como pode aparecer no Google</p>
                            <p class="text-grande font-medium text-primaria">{{ mb_convert_case($buscaPrincipal, MB_CASE_TITLE) }} | {{ $perfil['nome'] ?? $p->nome }}</p>
                            <p class="text-legenda text-texto-2">{{ \Illuminate\Support\Str::limit($resumo, 155) }}</p>
                            <p class="mt-1 text-legenda text-texto-apoio">Prévia aproximada da busca principal do site.</p>
                        </aside>
                    @endif
                </div>
 @if ($cliente && ! $envio)
                    <template x-teleport="body">
                        <div x-show="confirmar" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[rgba(15,23,42,0.55)] p-4" @keydown.escape.window="confirmar = false">
                            <div class="flex w-full max-w-[480px] flex-col gap-4 rounded-card bg-surface p-7 shadow-[0px_12px_32px_rgba(0,0,0,0.25)]" @click.outside="confirmar = false">
                                <h2 class="text-h5 font-medium text-texto">Enviar o conteúdo para a Alfama Web?</h2>
                                <p class="text-corpo text-texto-2">O envio é feito uma vez só. Depois de enviar, os textos e as imagens ficam com a nossa equipe e não dá mais para mudar por aqui.</p>
                                <div class="flex justify-end gap-3">
                                    <button type="button" class="{{ $bt::botao('secundario') }}" @click="confirmar = false">Revisar mais</button>
                                    <button type="button" class="{{ $bt::botao() }}" @click="mandar()">Enviar agora</button>
                                </div>
                            </div>
                        </div>
                    </template>
                @endif
                @if ($cliente)
                    <template x-teleport="body">
                        <div x-show="enviado" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[rgba(15,23,42,0.55)] p-4" @keydown.escape.window="enviado = false">
                            <div class="flex w-full max-w-[520px] flex-col items-center gap-5 rounded-card bg-surface p-8 text-center shadow-[0px_12px_32px_rgba(0,0,0,0.25)]" @click.outside="enviado = false">
                                <span class="flex size-14 items-center justify-center rounded-full bg-sucesso-suave"><x-icone nome="meta-check" :tamanho="28" /></span>
                                <div class="flex flex-col gap-2">
                                    <h2 class="text-h3 font-medium text-texto">Conteúdo enviado!</h2>
                                    <p class="text-botao font-normal text-texto-2">A equipe da Alfama Web já recebeu o conteúdo aprovado e vai colocar no seu site.</p>
                                </div>
                                <div class="flex w-full flex-col gap-2 text-left">
                                    <p class="text-corpo font-medium text-texto">O que acontece agora</p>
                                    @foreach (['A equipe confere o conteúdo e as imagens', 'Se precisar de algo, falamos com você pelo WhatsApp', 'Avisamos quando o site estiver no ar'] as $n => $t)
                                        <p class="flex items-center gap-2 text-corpo text-texto-2"><span class="flex size-5 items-center justify-center rounded-full bg-primaria-suave text-legenda font-medium text-primaria">{{ $n + 1 }}</span> {{ $t }}</p>
                                    @endforeach
                                </div>
                                <div class="flex w-full justify-center gap-3">
                                    <button type="button" class="{{ $bt::botao('secundario') }}" @click="enviado = false; window.atualizarTela()">Voltar para o conteúdo</button>
                                </div>
                            </div>
                        </div>
                    </template>
                @endif
            </section>
        @endif

        @unless ($cliente || $usar)
            <p class="-mt-2 mb-4 text-right"><a href="{{ $rota }}/campos" class="text-legenda text-texto-2 underline">Corrigir o tipo dos campos</a></p>
        @endunless

        @if ($atual && ! $usar)
            @if (count($vista['paginas']) > 1)
                <div class="mb-4 flex flex-wrap items-center gap-2" data-tutorial="textos-paginas">
                    @foreach ($vista['paginas'] as $pg)
                        <a href="{{ $rota }}/textos?pagina={{ $pg['id'] }}" data-parcial class="inline-flex h-9 items-center gap-2 rounded-full border px-4 text-corpo font-medium {{ $pg['id'] === $atual['id'] ? 'border-primaria bg-primaria-suave text-primaria' : 'border-borda bg-surface text-texto-2' }}">
                            {{ $pg['nome'] }} <span class="text-legenda text-texto-apoio">{{ collect($pg['secoes'])->where('aprovada', true)->count() }}/{{ count($pg['secoes']) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
            @include('telas.editor', ['pagina' => $atual, 'parte' => $parte, 'rota' => $rota, 'nomesPaginas' => $vista['nomesPaginas']])
        @endif
    @endif

    <div class="sticky bottom-0 -mx-8 -mb-6 mt-auto flex flex-wrap items-center justify-between gap-4 border-t border-borda bg-surface px-8 py-3">
        @if ($usar)
            @if ($cliente && $envio)
                <span class="text-corpo text-texto-2">Conteúdo enviado em {{ $quando }}.</span>
            @else
                <x-link-botao :href="$rota.'/textos'" tipo="secundario" esq="icon-arrow-left">Voltar e revisar</x-link-botao>
            @endif
            <div class="flex flex-wrap items-center gap-4">
                @if ($cliente && $envio)
                    <x-link-botao :href="\App\View\Ui::whatsapp($p->nome)" target="_blank" rel="noopener" tipo="secundario">Falar no WhatsApp</x-link-botao>
                @elseif ($cliente)
                    <span x-show="erroEnvio" x-cloak class="text-legenda text-erro" x-text="erroEnvio"></span>
                    <button type="button" class="{{ $bt::botao() }}" :disabled="pendente" @click="confirmar = true">
                        <span x-text="pendente ? 'Enviando…' : 'Enviar para a Alfama'"></span> <x-icone nome="icon-arrow-right-white" />
                    </button>
                @else
                    <x-link-botao :href="$rota.'/baixar/textos.docx'" dir="icon-arrow-right-white">Baixar conteúdo (Word)</x-link-botao>
                @endif
            </div>
        @else
            <x-link-botao :href="$rota.'/perguntas'" tipo="secundario" esq="icon-arrow-left">Voltar</x-link-botao>
            @if ($secoes->count())
                <div class="flex flex-wrap items-center gap-4">
                    <span class="text-corpo text-texto-2">{{ $tudoAprovado ? 'Todas as '.$secoes->count().' partes aprovadas' : "{$aprovadas} de {$secoes->count()} partes aprovadas · dá para aprovar o resto depois" }}</span>
                    <x-link-botao :href="$rota.'/usar'" dir="icon-arrow-right-white" data-tutorial="textos-enviar">Continuar para aprovação</x-link-botao>
                </div>
            @endif
        @endif
    </div>
</div>
</x-layouts.projeto>
