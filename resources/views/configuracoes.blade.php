@php
    $bt = \App\View\Ui::class;
    $cfg = \App\Servidor\ConfigIA::class;
    $secoes = [['ia', 'IA do Gerador', 'chip-sparkles'], ['limites', 'Limites de uso', 'nav-inicio'], ['historico', 'Histórico', 'icon-undo'], ['conta', 'Minha conta', 'ramo-users']];
    $usuario = auth()->user();
    $cab = 'flex flex-col gap-1 px-6 py-5';
    $corpoSecao = 'flex flex-col gap-5 border-t border-borda px-6 py-5';
    $dados = ['opcao' => isset($cfg::OPCOES[$c['opcao']]) ? $c['opcao'] : 'gemini', 'modelo' => $c['modelo'] ?? '', 'tokens_mes' => $c['orcamento']['tokens_mes'], 'pedidos_dia' => $c['orcamento']['pedidos_dia'], 'plano_pago' => $c['plano_pago']];
@endphp
<x-layouts.casca :menu="[]" titulo="Configurações">
    <x-titulo :trilha="['Início', 'Configurações']" apoio="A IA do Gerador, os limites de uso e a sua conta. Tudo aqui pode ser mudado quando quiser.">Configurações</x-titulo>
    <div class="flex items-start gap-6" x-data="{ ativa: 'ia' }">
        <nav class="sticky top-4 flex w-[232px] shrink-0 flex-col gap-1 rounded-card bg-surface p-2" aria-label="Partes das configurações">
            @foreach ($secoes as [$id, $nome, $icone])
                <a href="#{{ $id }}" @click="ativa = @js($id)" :class="ativa === @js($id) ? 'bg-primaria-suave text-primaria' : 'text-texto-corpo hover:bg-subtle'" class="flex items-center gap-2 rounded-etiqueta px-3 py-2.5 text-corpo">
                    <x-icone :nome="$icone" /> {{ $nome }}
                </a>
            @endforeach
        </nav>
        <div class="flex min-w-0 flex-1 flex-col gap-6"
            x-data="{ ...@js($dados), chave: '', finalChave: @js($c['final_chave']), confirmarRemocao: false, modelos: @js($cfg::MODELOS), msg: null, erro: null, pendente: false,
            get corpo() { return { opcao: this.opcao, modelo: this.modelo, chave: this.chave, tokens_mes: this.tokens_mes, pedidos_dia: this.pedidos_dia, plano_pago: this.plano_pago }; },
            trocar() { const m = this.modelos[this.opcao] || []; if (m.length && !m.includes(this.modelo)) this.modelo = m[0]; },
            async testar() { this.pendente = true; this.msg = this.erro = null; const r = await window.enviar('/configuracoes/testar', this.corpo); this.pendente = false; if (r.erro) this.erro = r.erro; else this.msg = r.mensagem; },
            async salvar() { this.pendente = true; this.msg = this.erro = null; const r = await window.enviar('/configuracoes', this.corpo); this.pendente = false; if (r.erro) this.erro = r.erro; else location.reload(); },
            async remover() { this.confirmarRemocao = false; this.pendente = true; this.msg = this.erro = null; const r = await window.enviar('/configuracoes/chave/remover'); this.pendente = false; if (r.erro) this.erro = r.erro; else location.reload(); } }">
            <section id="ia" class="scroll-mt-4 rounded-card bg-surface">
                <div class="{{ $cab }}">
                    <h2 class="text-h5 font-medium text-texto">IA do Gerador</h2>
                    <p class="text-corpo text-texto-2">Qual IA escreve os textos e com qual chave. Vale para todos os clientes que não têm chave própria.</p>
                </div>
                <div class="{{ $corpoSecao }}">
                    <div class="flex flex-col gap-2 rounded-ctl bg-subtle px-4 py-3">
                        <span class="text-sobrelinha font-medium uppercase tracking-[0.66px] text-texto-apoio">Em uso agora</span>
                        <p class="text-corpo text-texto-2">{{ $cfg::OPCOES[$c['opcao']] ?? 'Provedor definido no .env' }}@if ($c['opcao'] !== 'demo' && $c['modelo']) · {{ $c['modelo'] }}@endif</p>
                        <p class="text-legenda text-texto-apoio">{{ $c['origem'] === 'painel' ? 'Definido nesta tela.' : 'Vindo do .env do servidor. Ao salvar aqui, esta tela passa a valer.' }}</p>
                        @if ($c['opcao'] === 'gemini' && ! $c['plano_pago'])
                            <x-aviso tom="laranja">Plano gratuito: só para testes, sem dados reais de clientes.</x-aviso>
                        @endif
                    </div>
                    <div>
                        <label for="opcao" class="mb-2 block text-corpo font-medium text-texto">Provedor</label>
                        <select id="opcao" x-model="opcao" @change="trocar()" class="{{ $bt::ENTRADA }}">
                            @foreach ($cfg::OPCOES as $valor => $nome)<option value="{{ $valor }}">{{ $nome }}</option>@endforeach
                        </select>
                    </div>
                    <div x-show="opcao !== 'demo'">
                        <label for="modelo" class="mb-2 block text-corpo font-medium text-texto">Modelo</label>
                        <input id="modelo" x-model="modelo" list="modelos-sugeridos" autocomplete="off" class="{{ $bt::ENTRADA }}">
                        <datalist id="modelos-sugeridos"><template x-for="m in (modelos[opcao] || [])" :key="m"><option :value="m"></option></template></datalist>
                        <p class="mt-1 text-legenda text-texto-apoio">Os modelos "lite" e "flash" são os mais baratos; os maiores escrevem melhor e custam mais.</p>
                    </div>
                    <div x-show="opcao !== 'demo'">
                        <label for="chave" class="mb-2 block text-corpo font-medium text-texto">Chave da API</label>
                        <p x-show="finalChave" class="mb-2 flex items-center justify-between gap-2 text-legenda text-texto-2">
                            <span>Chave em uso termina em <span class="font-medium text-texto" x-text="finalChave"></span>{{ $c['origem'] === 'env' ? ' (do .env)' : '' }}.</span>
                            @if ($c['origem'] === 'painel')<button type="button" x-show="!confirmarRemocao" class="font-medium text-erro underline" :disabled="pendente" @click="confirmarRemocao = true">Remover</button>@endif
                        </p>
                        @if ($c['chave_por'])
                            <p class="mb-2 text-legenda text-texto-apoio">Salva por {{ $c['chave_por']['por'] ?? 'alguém da equipe' }} em {{ \Illuminate\Support\Carbon::parse($c['chave_por']['em'])->setTimezone('America/Sao_Paulo')->format('d/m/Y \à\s H:i') }}.</p>
                        @endif
                        <div x-show="confirmarRemocao" x-cloak class="mb-3 flex flex-col gap-3 rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}">
                            <p>Remover a chave da IA? Ela vale para todos os clientes: sem ela, o Gerador volta a usar a chave do .env, se houver, ou para de escrever até alguém colar outra. A remoção fica registrada com o seu nome.</p>
                            <div class="flex gap-2">
                                <button type="button" class="{{ $bt::botao('perigo') }}" :disabled="pendente" @click="remover()">Sim, remover</button>
                                <button type="button" class="{{ $bt::botao('secundario') }}" @click="confirmarRemocao = false">Cancelar</button>
                            </div>
                        </div>
                        @if ($c['chave_ilegivel'])
                            <p class="mb-2 text-legenda text-erro">A chave salva não pode mais ser lida (a APP_KEY do servidor mudou). Cole a chave de novo.</p>
                        @endif
                        <input id="chave" type="password" x-model="chave" autocomplete="off" :placeholder="finalChave ? 'Colar uma chave nova para trocar' : 'Cole a chave'" class="{{ $bt::ENTRADA }}">
                        <p class="mt-1 text-legenda text-texto-apoio">Fica guardada criptografada e não aparece de novo. Antes de salvar, o Gerador faz um pedido curto para conferir se a chave e o modelo funcionam.</p>
                    </div>
                    <div x-show="opcao === 'gemini'" class="flex flex-col gap-2">
                        <label class="flex items-center gap-2 text-corpo text-texto"><input type="checkbox" x-model="plano_pago"> Esta chave é de um projeto com faturamento ativo (plano pago)</label>
                        <div x-show="!plano_pago" class="rounded-card px-4 py-3 text-legenda {{ $bt::TONS['laranja'] }}">No plano gratuito, o Google pode usar o que o Gerador envia (perfil da empresa, respostas e textos) para melhorar os produtos dele. O Gerador não tem como saber o que é real: por isso, enquanto for gratuito, use só para testes, com empresas e dados inventados. Ao ativar o faturamento no Google Cloud, marque a opção acima.</div>
                    </div>
                    <template x-if="erro"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></div></template>
                    <template x-if="msg"><div class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['verde'] }}" x-text="msg"></div></template>
                    <div class="flex justify-end gap-3">
                        <button type="button" x-show="opcao !== 'demo'" class="{{ $bt::botao('secundario') }}" :disabled="pendente" @click="testar()">Testar conexão</button>
                        <button type="button" class="{{ $bt::botao() }}" :disabled="pendente" @click="salvar()"><x-icone nome="icon-check-white" /> <span x-text="pendente ? 'Aguarde…' : 'Salvar alterações'"></span></button>
                    </div>
                </div>
            </section>

            <section id="limites" class="scroll-mt-4 rounded-card bg-surface">
                <div class="{{ $cab }}">
                    <h2 class="text-h5 font-medium text-texto">Limites de uso</h2>
                    <p class="text-corpo text-texto-2">Até quanto o Gerador pode gastar. Clientes com chave própria não entram nessa conta.</p>
                </div>
                <div class="{{ $corpoSecao }}">
                    <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="tokens_mes" class="mb-2 block text-corpo font-medium text-texto">Orçamento de tokens por mês</label>
                        <input id="tokens_mes" type="number" min="0" step="100000" x-model.number="tokens_mes" class="{{ $bt::ENTRADA }}">
                    </div>
                    <div>
                        <label for="pedidos_dia" class="mb-2 block text-corpo font-medium text-texto">Limite de pedidos por dia</label>
                        <input id="pedidos_dia" type="number" min="0" x-model.number="pedidos_dia" class="{{ $bt::ENTRADA }}">
                    </div>
                    </div>
                    <p class="-mt-2 text-legenda text-texto-apoio">0 = sem limite. Ao chegar no limite, o Gerador pausa até o próximo mês ou dia. <a href="/uso" class="text-primaria hover:underline">Ver o uso da IA</a></p>
                    <div class="flex justify-end">
                        <button type="button" class="{{ $bt::botao() }}" :disabled="pendente" @click="salvar()"><x-icone nome="icon-check-white" /> <span x-text="pendente ? 'Aguarde…' : 'Salvar alterações'"></span></button>
                    </div>
                </div>
            </section>

            <section id="historico" class="scroll-mt-4 rounded-card bg-surface">
                <div class="{{ $cab }}">
                    <h2 class="text-h5 font-medium text-texto">Histórico</h2>
                    <p class="text-corpo text-texto-2">Quem mudou o quê nesta tela.</p>
                </div>
                <div class="flex flex-col border-t border-borda px-6">
                @forelse ($c['registro'] as $item)
                    <div class="border-t border-borda py-3 first:border-0">
                        <p class="text-corpo text-texto">{{ $item->descricao }}</p>
                        <p class="text-legenda text-texto-apoio">{{ $item->por ?? 'Sem usuário' }} · {{ \Illuminate\Support\Carbon::parse($item->criado_em)->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</p>
                    </div>
                @empty
                    <p class="py-4 text-corpo text-texto-2">Nenhuma alteração ainda.</p>
                @endforelse
                </div>
            </section>

            @if ($usuario)
                <section id="conta" class="scroll-mt-4 rounded-card bg-surface">
                    <div class="{{ $cab }}">
                        <h2 class="text-h5 font-medium text-texto">Minha conta</h2>
                        <p class="text-corpo text-texto-2">Seus dados de acesso.</p>
                    </div>
                    <div class="flex items-center gap-4 border-t border-borda px-6 py-5">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-primaria text-h4 font-medium uppercase text-white">{{ mb_substr($usuario->name, 0, 1) }}</span>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <span class="text-corpo font-medium text-texto">{{ $usuario->name }}</span>
                            <span class="truncate text-legenda text-texto-2">{{ $usuario->email }} · {{ config('services.google.client_id') ? 'entra com a conta Google' : 'entra com e-mail e senha' }}</span>
                        </div>
                        <form method="post" action="/sair">@csrf<button type="submit" class="{{ $bt::botao('secundario') }}"><x-icone nome="icon-arrow-left" /> Sair</button></form>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts.casca>
