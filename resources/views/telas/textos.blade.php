@php
    $bt = \App\View\Ui::class;
    $rota = "/{$base}/{$p->slug}";
    $secoes = $vista ? collect($vista['paginas'])->flatMap(fn ($pg) => $pg['secoes']) : collect();
    $aprovadas = $secoes->where('aprovada', true)->count();
    $atual = $vista ? (collect($vista['paginas'])->firstWhere('id', $pagina) ?? ($vista['paginas'][0] ?? null)) : null;
    $quando = $envio ? \Illuminate\Support\Carbon::parse($envio['em'])->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') : '';
    $arquivos = ['respostas.json' => 'JSON do mapa', 'respostas.csv' => 'Planilha', 'relatorio.md' => 'Relatório'] + ($nImagens ? ['imagens.zip' => "Imagens ({$nImagens})"] : []);
@endphp
<x-layouts.projeto :p="$p" :base="$base" etapa="textos">
    <x-titulo :trilha="array_merge($cliente ? [] : ['Início'], [$p->nome], $atual ? [$atual['nome']] : [])" apoio="Leia cada parte, mude o que quiser e aprove. Simples assim.">
        {{ $gerando ? 'Escrevendo seus textos…' : ($secoes->count() ? 'Seus textos estão prontos!' : 'Vamos escrever os textos') }}
        <x-slot:acoes>
            @if ($secoes->count())<x-selo :tom="$aprovadas === $secoes->count() ? 'verde' : 'azul'">{{ $aprovadas }} de {{ $secoes->count() }} aprovadas</x-selo>@endif
            @unless ($cliente)
                <div class="relative" x-data="{ aberto: false, link: null, copiado: false, erro: null, pendente: false,
                    async gerar() { this.pendente = true; this.erro = null; this.copiado = false; const r = await window.enviar('{{ $rota }}/convite'); this.pendente = false; if (r.erro) this.erro = r.erro; else this.link = r.link; } }">
                    <button type="button" class="{{ $bt::botao('fantasma') }}" @click="aberto = !aberto"><x-icone nome="icon-arrow-right" /> Enviar para o cliente</button>
                    <div x-show="aberto" x-cloak @click.outside="aberto = false" class="absolute right-0 top-14 z-20 flex w-[420px] flex-col gap-3 rounded-card border border-borda bg-surface p-5 shadow-lg">
                        <p class="text-grande font-medium text-texto">Link do cliente</p>
                        <p class="text-corpo text-texto-2">O cliente abre o link, vê só o espaço dele e preenche empresa, perguntas e textos. Gerar um link novo derruba o anterior.</p>
                        <template x-if="link">
                            <div class="flex flex-col gap-2">
                                <input readonly :value="link" @focus="$event.target.select()" class="h-10 w-full rounded-ctl border border-borda-campo bg-canvas px-3 text-legenda">
                                <div class="flex gap-2">
                                    <button type="button" class="{{ $bt::botao('secundario', 'flex-1') }}" @click="navigator.clipboard.writeText(link); copiado = true" x-text="copiado ? 'Copiado' : 'Copiar'"></button>
                                    <a :href="link" target="_blank" rel="noreferrer" class="inline-flex flex-1 items-center justify-center rounded-ctl border border-primaria px-5 py-2.5 text-botao font-medium uppercase text-primaria hover:bg-primaria-suave">Abrir</a>
                                </div>
                                <p class="text-legenda text-texto-apoio">O código aparece só agora. Se perder, gere outro.</p>
                            </div>
                        </template>
                        <template x-if="erro"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
                        <button type="button" class="{{ $bt::botao() }}" :disabled="pendente" @click="gerar()" x-text="pendente ? 'Gerando…' : (link ? 'Gerar outro link' : '{{ $temConvite ? 'Gerar link novo' : 'Gerar link' }}')"></button>
                    </div>
                </div>
            @endunless
        </x-slot:acoes>
    </x-titulo>

    @if ($erro || ! $vista)
        <x-aviso tom="vermelho">{{ $erro ?? 'Sem textos ainda.' }}</x-aviso>
    @else
        @if ($envio)
            <div class="mb-4"><x-aviso tom="verde">{{ $cliente ? "Você enviou os textos para a Alfama em {$quando}. Ainda dá para ajustar e enviar de novo." : "O cliente finalizou e enviou os textos em {$quando}." }}</x-aviso></div>
        @endif

        <div class="mb-4" x-data="painelGeracao(@js($rota))" x-init="iniciar()">
            <x-card>
                <template x-if="!e"><p class="text-corpo text-texto-2">Carregando…</p></template>
                <template x-if="e">
                    <div>
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="mb-2 flex items-center justify-between gap-3">
                                    <p class="text-corpo font-medium" x-text="titulo"></p>
                                    <span class="text-pequeno font-medium text-primaria" x-text="`${pct}%`"></span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-muted"><div class="h-full bg-primaria transition-all" :style="`width: ${pct}%`"></div></div>
                                <p x-show="comErro > 0" class="mt-2 text-legenda text-erro" x-text="`${comErro} com erro`"></p>
                            </div>
                            <button type="button" x-show="!rodando && !tudoPronto" class="{{ $bt::botao() }}" @click="gerar()" x-text="prontas === 0 && e.estado === 'parado' ? 'Gerar os textos' : 'Continuar'"></button>
                        </div>
                        <template x-if="e.mensagem"><div class="mt-4 rounded-card px-4 py-3 text-corpo" :class="e.estado === 'erro' ? '{{ $bt::TONS['vermelho'] }}' : '{{ $bt::TONS['laranja'] }}'" x-text="e.mensagem"></div></template>
                        <template x-if="e.estado === 'interrompida'"><div class="mt-4 rounded-card px-4 py-3 text-corpo {{ $bt::TONS['laranja'] }}">A geração foi interrompida. Clique em Continuar: as partes prontas ficam salvas.</div></template>
                        <template x-if="novas"><div class="mt-4 flex items-center justify-between rounded-card px-4 py-3 text-corpo {{ $bt::TONS['azul'] }}"><span>Há partes novas prontas.</span><button type="button" class="font-medium underline" @click="window.atualizarTela()">Atualizar a tela</button></div></template>
                        <template x-if="erro"><div class="mt-4 rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
                    </div>
                </template>
            </x-card>
        </div>

        @unless ($cliente)
            <p class="-mt-2 mb-4 text-right"><a href="{{ $rota }}/campos" class="text-legenda text-texto-2 underline">Corrigir o tipo dos campos</a></p>
        @endunless

        @if ($atual)
            @if (count($vista['paginas']) > 1)
                <div class="mb-4 flex flex-wrap items-center gap-2">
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

    <div class="sticky bottom-0 -mx-8 -mb-6 mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-borda bg-surface px-8 py-3">
        <x-link-botao :href="$rota.'/perguntas'" tipo="secundario" esq="icon-arrow-left">Voltar</x-link-botao>
        @if ($secoes->count())
            <div class="flex flex-wrap items-center gap-4">
                <span class="text-corpo text-texto-2">{{ $aprovadas }} de {{ $secoes->count() }} partes aprovadas · dá para aprovar o resto depois</span>
                @if ($cliente)
                    <span class="flex items-center gap-3" x-data="{ erro: null, pendente: false, async mandar() { this.pendente = true; const r = await window.enviar('{{ $rota }}/enviar'); this.pendente = false; if (r.erro) this.erro = r.erro; else window.atualizarTela(); } }">
                        <span x-show="erro" class="text-legenda text-erro" x-text="erro"></span>
                        <button type="button" class="{{ $bt::botao() }}" :disabled="pendente" @click="mandar()">
                            <span x-text="pendente ? 'Enviando…' : '{{ $envio ? 'Enviar de novo' : 'Enviar para a Alfama' }}'"></span> <x-icone nome="icon-arrow-right-white" />
                        </button>
                    </span>
                @else
                    <span class="flex gap-3 text-corpo">
                        @foreach ($arquivos as $arq => $rot)
                            <a href="{{ $rota }}/baixar/{{ $arq }}" class="text-primaria underline-offset-2 hover:underline">{{ $rot }}</a>
                        @endforeach
                    </span>
                    <x-link-botao :href="$rota.'/baixar/textos.docx'" dir="icon-arrow-right-white">Baixar textos (Word)</x-link-botao>
                @endif
            </div>
        @endif
    </div>
</x-layouts.projeto>
