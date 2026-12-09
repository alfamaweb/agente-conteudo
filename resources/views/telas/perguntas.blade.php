<x-layouts.projeto :p="$p" :base="$base" etapa="perguntas">
    <x-tutorial tela="perguntas" :auto="$base === 'c'" />
    <x-titulo :trilha="$trilha" apoio="Só o que o site precisa. Se não souber agora, marque para enviar depois.">
        Perguntas do site
        <x-slot:acoes>
            @if ($base === 'p')
                <x-enviar-cliente :p="$p" />
            @endif
        </x-slot:acoes>
    </x-titulo>
    @php($rotaPerguntas = "/{$base}/{$p->slug}/perguntas")
    @if (! $erro && $preparo && ($preparo['estado'] === 'preparando' || ! $baseEmpresa))
        <div x-data="{ estado: @js($preparo['estado']), erro: @js($preparo['erro']), pendente: false,
                init() { if (this.estado === 'preparando') this.vigiar(); },
                vigiar() { const t = setInterval(async () => { const r = await fetch('{{ $rotaPerguntas }}/estado', { headers: { Accept: 'application/json' }, cache: 'no-store' }); if (!r.ok) return; const e = await r.json(); if (e.estado !== 'preparando') { clearInterval(t); if (e.estado === 'erro') { this.estado = 'erro'; this.erro = e.erro; } else location.reload(); } }, 3000); },
                async tentar() { this.pendente = true; const r = await window.enviar('{{ $rotaPerguntas }}/refazer'); this.pendente = false; if (r.erro) this.erro = r.erro; else { this.estado = 'preparando'; this.erro = null; this.vigiar(); } } }"
            class="flex flex-col items-start gap-4 rounded-card border border-borda bg-surface p-6">
            <template x-if="estado === 'preparando'">
                <div class="flex flex-col gap-1">
                    <p class="text-grande font-medium text-texto">Preparando as perguntas…</p>
                    <p class="text-corpo text-texto-2">O Gerador está lendo o mapa e o perfil da empresa. Leva até um minuto; a tela atualiza sozinha.</p>
                </div>
            </template>
            <template x-if="estado === 'erro'">
                <div class="flex w-full flex-col items-start gap-3">
                    <div class="w-full rounded-card px-4 py-3 text-corpo {{ \App\View\Ui::TONS['vermelho'] }}" x-text="erro"></div>
                    <button type="button" class="{{ \App\View\Ui::botao() }}" :disabled="pendente" @click="tentar()" x-text="pendente ? 'Pedindo…' : 'Tentar de novo'"></button>
                </div>
            </template>
        </div>
    @elseif ($erro || ! $baseEmpresa)
        <x-aviso tom="vermelho">{{ $erro ?? 'Não foi possível montar as perguntas.' }}</x-aviso>
    @else
        @php($bt = \App\View\Ui::class)
        @if ($preparo && $preparo['estado'] === 'erro')
            <div class="mb-6"><x-aviso tom="vermelho">Não deu para refazer as perguntas: {{ $preparo['erro'] }} As perguntas abaixo continuam valendo.</x-aviso></div>
        @endif
        <div x-data="formPerguntas(@js(['rota' => "/{$base}/{$p->slug}/perguntas", 'perguntas' => $perguntas, 'base' => $baseEmpresa]))" x-ref="topo" class="flex scroll-mt-6 flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3" data-tutorial="perguntas-contador">
                <div class="flex gap-3">
                    <span class="inline-flex items-center rounded-etiqueta px-2 py-0.5 text-legenda font-medium" :class="faltam ? '{{ $bt::TONS['laranja'] }}' : '{{ $bt::TONS['verde'] }}'"
                        x-text="faltam ? (faltam === 1 ? 'Falta 1 pergunta' : `Faltam ${faltam} perguntas`) : 'Tudo respondido'"></span>
                    <x-etiqueta>{{ count($perguntas) }} perguntas</x-etiqueta>
                    @if ($fora)<x-etiqueta>{{ $fora }} ficaram de fora (limite de {{ config('agente.limite_perguntas') }})</x-etiqueta>@endif
                </div>
                <button type="button" class="{{ $bt::botao('fantasma') }}" :disabled="pendente" @click="refazer()">Refazer perguntas</button>
            </div>

            <nav data-tutorial="perguntas-paginas" aria-label="Páginas do site" class="flex flex-wrap gap-2">
                <template x-for="([pid, nome], i) in paginas" :key="pid">
                    <button type="button" :disabled="pendente" @click="i !== passo && salvar(false, i)" :aria-current="i === passo ? 'step' : null"
                        :class="i === passo ? 'border border-primaria bg-primaria-suave text-texto' : 'border border-borda bg-surface text-texto-2 hover:border-borda-campo'"
                        class="flex items-center gap-2.5 rounded-full py-1.5 pl-1.5 pr-4 text-corpo font-medium transition-colors">
                        <span class="flex size-7 items-center justify-center rounded-full text-pequeno"
                            :class="faltamNa(pid) === 0 ? 'bg-sucesso' : (i === passo ? 'bg-primaria text-white' : 'border border-borda-campo')">
                            <template x-if="faltamNa(pid) === 0"><img src="/icones/step-check.svg" alt="" width="12" height="12"></template>
                            <span x-show="faltamNa(pid) > 0" x-text="i + 1"></span>
                        </span>
                        <span x-text="nome"></span>
                        <span x-show="faltamNa(pid) > 0" class="text-legenda font-normal text-texto-apoio" x-text="`${faltamNa(pid)} ${faltamNa(pid) === 1 ? 'falta' : 'faltam'}`"></span>
                    </button>
                </template>
            </nav>

            <x-card>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-h4 font-medium"><span class="text-texto-apoio" x-text="`Página ${passo + 1} de ${paginas.length} · `"></span><span x-text="paginas[passo][1]"></span></h2>
                    <label class="flex items-center gap-2 text-pequeno text-texto-2" data-tutorial="perguntas-pular">
                        <input type="checkbox" :checked="puladas.includes(paginas[passo][0])" @change="alternarPulada(paginas[passo][0], $event.target.checked)">
                        Pular esta página (o Gerador escreve só com o perfil)
                    </label>
                </div>
                <div x-show="!puladas.includes(paginas[passo][0])" class="surgir flex flex-col gap-6" x-init="$watch('passo', () => { $el.classList.remove('surgir'); void $el.offsetWidth; $el.classList.add('surgir') })">
                    <template x-for="q in daPagina()" :key="q.id">
                        <div class="border-t border-borda pt-5 first:border-0 first:pt-0" data-tutorial="perguntas-pergunta">
                            <p class="mb-3 text-corpo font-medium" x-text="q.texto"></p>
                            <template x-if="q.camada === 2">
                                <textarea rows="3" x-model="contexto[q.id]" placeholder="Escreva do seu jeito." class="{{ $bt::AREA }}"></textarea>
                            </template>
                            <template x-if="q.camada === 3">
                                <div>
                                    <template x-for="c in q.campos" :key="c.fkey">
                                        <div class="mb-4" x-show="!tudoDepois(q)">
                                            <div class="mb-2 flex items-center justify-between">
                                                <span class="text-pequeno font-medium text-texto-2" x-text="c.destinoFato ? `Endereço do link: ${c.nome}` : c.nome"></span>
                                                <label x-show="c.repetivel" class="flex items-center gap-2 text-legenda text-texto-apoio">
                                                    Quantos?
                                                    <input type="number" min="1" :max="c.max" :value="qtd(c)" @input="mudarQtd(c, $event.target.value)" class="h-8 w-16 rounded-ctl border border-borda-campo px-2">
                                                </label>
                                            </div>
                                            <div class="flex flex-col gap-2">
                                                <template x-for="i in itens(c)" :key="i">
                                                    <div>
                                                        <input :value="fatos[chave(c, i)] ?? ''" @input="fatos[chave(c, i)] = $event.target.value"
                                                            :placeholder="c.destinoFato ? 'https://…' : (qtd(c) > 1 ? `Item ${i}` : '')"
                                                            :class="problema(c, i) ? 'border-erro' : ''" class="{{ $bt::ENTRADA }}">
                                                        <p x-show="problema(c, i)" class="mt-1 text-legenda text-erro" x-text="problema(c, i)"></p>
                                                    </div>
                                                </template>
                                            </div>
                                            <p x-show="c.formato" class="mt-1 text-legenda text-texto-apoio" x-text="c.formato"></p>
                                        </div>
                                    </template>
                                    <label class="flex items-center gap-2 text-pequeno text-texto-2" data-tutorial="perguntas-depois">
                                        <input type="checkbox" :checked="tudoDepois(q)" @change="alternarDepois(q, $event.target.checked)"> Não sei agora / envio depois
                                    </label>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </x-card>

            <template x-if="erro"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
            <p x-show="comProblema" x-cloak class="text-right text-legenda text-atencao">Há respostas marcadas em vermelho. Dá para salvar assim, mas vale corrigir antes de gerar o conteúdo.</p>
            <div class="flex flex-wrap items-center justify-between gap-3" data-tutorial="perguntas-botoes">
                <button type="button" class="{{ $bt::botao('secundario') }}" :disabled="pendente" @click="salvar(false)">Salvar e continuar depois</button>
                <div class="flex gap-3">
                    <button type="button" x-show="passo > 0" class="{{ $bt::botao('fantasma') }}" :disabled="pendente" @click="salvar(false, passo - 1)"><x-icone nome="icon-arrow-left" /> Página anterior</button>
                    <button type="button" x-show="ultimo" class="{{ $bt::botao() }}" :disabled="pendente" @click="salvar(true)" x-text="pendente ? 'Salvando…' : 'Gerar o conteúdo →'"></button>
                    <button type="button" x-show="!ultimo" class="{{ $bt::botao() }}" :disabled="pendente" @click="salvar(false, passo + 1)">
                        <span x-text="pendente ? 'Salvando…' : `Próxima: ${paginas[passo + 1]?.[1] ?? ''}`"></span> <x-icone nome="icon-arrow-right-white" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-layouts.projeto>
