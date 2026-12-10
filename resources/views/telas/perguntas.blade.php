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
        <div x-data="{ estado: @js($preparo['estado']), erro: @js($preparo['erro']), aviso: @js($preparo['aviso'] ?? null), pendente: false,
                init() { if (this.estado === 'preparando') this.vigiar(); },
                vigiar() { const t = setInterval(async () => { const r = await fetch('{{ $rotaPerguntas }}/estado', { headers: { Accept: 'application/json' }, cache: 'no-store' }); if (!r.ok) return; const e = await r.json(); this.aviso = e.aviso ?? null; if (e.estado !== 'preparando') { clearInterval(t); if (e.estado === 'erro') { this.estado = 'erro'; this.erro = e.erro; } else location.reload(); } }, 3000); },
                async tentar() { this.pendente = true; const r = await window.enviar('{{ $rotaPerguntas }}/refazer'); this.pendente = false; if (r.erro) this.erro = r.erro; else { this.estado = 'preparando'; this.erro = null; this.vigiar(); } } }"
            class="flex flex-col items-start gap-4 rounded-card border border-borda bg-surface p-6">
            <template x-if="estado === 'preparando'">
                <div class="flex flex-col gap-1">
                    <p class="text-grande font-medium text-texto">Preparando as perguntas…</p>
                    <p class="text-corpo text-texto-2">O Gerador está lendo o mapa e o perfil da empresa. Leva até um minuto; a tela atualiza sozinha.</p>
                    <p x-show="aviso" x-cloak x-transition.opacity class="mt-3 rounded-card px-4 py-3 text-corpo {{ \App\View\Ui::TONS['laranja'] }}" x-text="aviso"></p>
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

            <div class="flex items-start gap-6">
                <div class="flex min-w-0 flex-1 flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-h4 font-medium"><span class="text-texto-apoio" x-text="`Página ${passo + 1} de ${paginas.length} · `"></span><span x-text="paginas[passo][1]"></span></h2>
                        <label class="flex items-center gap-2 text-pequeno text-texto-2" data-tutorial="perguntas-pular">
                            <input type="checkbox" :checked="puladas.includes(paginas[passo][0])" @change="alternarPulada(paginas[passo][0], $event.target.checked)">
                            Pular esta página (o Gerador escreve só com o perfil)
                        </label>
                    </div>
                    <div x-show="puladas.includes(paginas[passo][0])" x-cloak class="rounded-card bg-surface px-6 py-5 text-corpo text-texto-2">Esta página vai ser escrita só com o que você contou sobre a empresa.</div>
                    <div x-show="!puladas.includes(paginas[passo][0])" class="surgir flex flex-col gap-4" x-init="$watch('passo', () => { $el.classList.remove('surgir'); void $el.offsetWidth; $el.classList.add('surgir') })">
                        <template x-for="(q, n) in daPagina()" :key="q.id">
                            <section class="flex flex-col gap-4 rounded-card bg-surface px-6 py-5" data-tutorial="perguntas-pergunta">
                                <div class="flex items-start gap-2.5">
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primaria text-corpo font-medium text-white" x-text="n + 1"></span>
                                    <p class="pt-0.5 text-botao font-medium text-texto" x-text="q.texto"></p>
                                </div>
                                <template x-if="q.camada === 2">
                                    <textarea rows="3" x-model="contexto[q.id]" placeholder="Escreva do seu jeito." class="{{ $bt::AREA }}"></textarea>
                                </template>
                                <template x-if="q.camada === 3">
                                    <div class="flex flex-col gap-4">
                                        <template x-for="c in q.campos" :key="c.fkey">
                                            <div x-show="!tudoDepois(q)">
                                                <div class="mb-1.5 flex items-center justify-between">
                                                    <span class="text-corpo font-medium text-texto" x-text="c.destinoFato ? `Endereço do link: ${c.nome}` : c.nome"></span>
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
                            </section>
                        </template>
                    </div>
                    <template x-if="erro"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
                    <p x-show="comProblema" x-cloak class="text-right text-legenda text-atencao">Há respostas marcadas em vermelho. Dá para salvar assim, mas vale corrigir antes de gerar o conteúdo.</p>
                </div>

                @php($perfilBase = $baseEmpresa['perfil'] ?? [])
                <aside class="sticky top-4 flex w-[300px] shrink-0 flex-col gap-4">
                    <div class="flex flex-col gap-3 rounded-card bg-surface p-5">
                        <p class="text-grande font-medium text-texto">O Gerador também vai usar</p>
                        <p class="text-legenda text-texto-2">Informações que você deu sobre a empresa:</p>
                        @foreach (['ramo' => 'Ramo', 'publico' => 'Clientes', 'tom' => 'Tom de voz', 'regiao' => 'Região', 'objetivo' => 'Objetivo'] as $k => $rot)
                            @if (! empty($perfilBase[$k]))
                                <p class="flex items-start gap-2 text-corpo text-texto-corpo"><x-icone nome="meta-check" class="mt-[3px]" /> <span><span class="text-texto-2">{{ $rot }}:</span> {{ \Illuminate\Support\Str::limit($perfilBase[$k], 60) }}</span></p>
                            @endif
                        @endforeach
                        <a href="/{{ $base }}/{{ $p->slug }}/empresa" class="text-legenda font-medium text-primaria hover:underline">Mudar essas informações</a>
                    </div>
                    <div x-show="(base.palavrasChave || {})[paginas[passo][0]]" x-cloak class="flex flex-col gap-1.5 rounded-card bg-surface p-5">
                        <p class="text-sobrelinha font-medium uppercase tracking-[0.66px] text-texto-apoio">Assim pode aparecer no Google</p>
                        <p class="text-grande font-medium text-primaria" x-text="`${((base.palavrasChave || {})[paginas[passo][0]] || '').replace(/(^|\s)\S/g, l => l.toUpperCase())} | ${base.perfil?.nome ?? ''}`"></p>
                        <p class="text-legenda text-texto-2">{{ \Illuminate\Support\Str::limit($perfilBase['resumo'] ?? '', 155) }}</p>
                    </div>
                </aside>
            </div>

            <div class="sticky bottom-0 -mx-8 -mb-6 mt-2 flex flex-wrap items-center justify-between gap-4 border-t border-borda bg-surface px-8 py-3" data-tutorial="perguntas-botoes">
                <span class="text-legenda text-texto-2">Você pode mudar essas respostas depois.</span>
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="{{ $bt::botao('secundario') }}" :disabled="pendente" @click="salvar(false)">Salvar e continuar depois</button>
                    <button type="button" x-show="passo > 0" class="{{ $bt::botao('secundario') }}" :disabled="pendente" @click="salvar(false, passo - 1)"><x-icone nome="icon-arrow-left" /> Voltar</button>
                    <button type="button" x-show="ultimo" class="{{ $bt::botao() }}" :disabled="pendente" @click="salvar(true)"><x-icone nome="icon-sparkles-white" /> <span x-text="pendente ? 'Salvando…' : 'Gerar meus textos'"></span></button>
                    <button type="button" x-show="!ultimo" class="{{ $bt::botao() }}" :disabled="pendente" @click="salvar(false, passo + 1)">
                        <span x-text="pendente ? 'Salvando…' : `Próxima: ${paginas[passo + 1]?.[1] ?? ''}`"></span> <x-icone nome="icon-arrow-right-white" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-layouts.projeto>
