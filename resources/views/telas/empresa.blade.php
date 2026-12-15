@php
    $ramos = [
        ['Clínicas', 'ramo-users'], ['Imobiliárias', 'ramo-building'], ['Loteadoras', 'ramo-globe'], ['Construtoras', 'ramo-building'],
        ['Incorporadoras', 'ramo-layers'], ['Escolas', 'ramo-users'], ['Engenharia', 'ramo-settings'], ['Arquitetura', 'ramo-layout'],
        ['Urbanismo', 'ramo-globe'], ['Serviços', 'ramo-sparkles'], ['Outro', 'ramo-plus'],
    ];
    $tons = [
        ['Próximo e acolhedor', '"A gente cuida de cada detalhe com você."'],
        ['Sofisticado', '"Projetos exclusivos para quem valoriza cada espaço."'],
        ['Técnico e profissional', '"Soluções completas, do planejamento à entrega."'],
        ['Direto e objetivo', '"Peça seu orçamento hoje."'],
    ];
    $objetivos = [
        ['Pedir um orçamento ou entrar em contato', 'Os textos vão convidar o visitante a falar com você.'],
        ['Agendar uma visita ou consulta', 'Os textos vão levar o visitante a marcar um horário.'],
        ['Se cadastrar ou se inscrever', 'Os textos vão incentivar o visitante a deixar o cadastro.'],
        ['Só conhecer a empresa', 'Os textos vão apresentar a empresa com calma.'],
    ];
    $passos = [
        1 => ['Vamos conhecer a sua empresa', 'Com essas informações, o Gerador escreve textos com a cara do seu negócio.'],
        2 => ['O que vocês fazem e para quem?', 'Escreva do seu jeito, como se estivesse explicando para um amigo. Não precisa caprichar no texto.'],
        3 => ['Como a sua empresa conversa com os clientes?', 'Escolha o estilo que mais combina. Veja o exemplo de cada um: é assim que os textos vão soar.'],
    ];
    $linhas = [
        ['nome', 'Empresa', 1], ['ramo', 'Ramo', 1], ['sobre', 'Sobre a empresa', 2], ['oQueFaz', 'O que fazem', 2], ['publico', 'Clientes', 2],
        ['diferencial', 'Diferencial', 2], ['regiao', 'Região', 2], ['tom', 'Tom de voz', 3], ['objetivo', 'Objetivo do site', 3],
    ];
    $f = array_merge($perfil, array_filter(old() ?: [], 'is_string'));
    $inicio = $resumo !== null && ! session('erro') ? 4 : 1;
    $retorno = $p->etapa !== 'empresa';
    $rotulo = 'text-corpo font-medium text-texto';
    $dica = 'text-legenda text-texto-apoio';
    $cartao = 'flex w-full flex-col gap-6 rounded-card bg-surface px-6 py-8 shadow-[0px_6px_12px_0px_rgba(85,94,102,0.06)]';
    $area = 'w-full rounded-ctl border border-borda-campo bg-surface px-3 py-2 text-botao font-normal text-texto-corpo placeholder:text-texto-apoio';
    $campo = 'h-10 w-full rounded-ctl border border-borda-campo bg-surface px-3 text-botao font-normal text-texto-corpo placeholder:text-texto-apoio';
    $mascara = fn ($i) => "mask: url('/icones/{$i}.svg') center / contain no-repeat; -webkit-mask: url('/icones/{$i}.svg') center / contain no-repeat";
@endphp
<x-dynamic-component :component="$retorno ? 'layouts.projeto' : 'layouts.foco'" :p="$p" :base="$base" etapa="empresa">
    <x-tutorial tela="empresa" :auto="$base === 'c'" />
    <div class="flex flex-1 flex-col {{ $retorno ? '' : 'px-6 pb-14' }}"
        x-data="{
            f: @js($f), salvo: @js($perfil), passo: {{ $inicio }}, aviso: '',
            obrigatorios: { 1: ['nome', 'ramo'], 2: ['sobre', 'oQueFaz', 'publico', 'regiao'], 3: ['tom', 'objetivo'] },
            faltas: { 1: 'Preencha o nome da empresa e escolha o ramo.', 2: 'Conte sobre a empresa, o que fazem, para quem e onde atendem.', 3: 'Escolha o tom de voz e o que o visitante deve fazer.' },
            get mudou() { return JSON.stringify(this.f) !== JSON.stringify(this.salvo) },
            ir(n) { this.aviso = ''; this.passo = n; window.scrollTo({ top: 0, behavior: 'smooth' }) },
            seguir(e) {
                const falta = this.obrigatorios[this.passo].some(k => !String(this.f[k] ?? '').trim());
                if (falta) { e?.preventDefault(); this.aviso = this.faltas[this.passo]; return }
                if (this.passo < 3) { e?.preventDefault(); this.ir(this.passo + 1) }
            },
            init() {
                @if (! $temPerfil && ! old())
                    try { const r = JSON.parse(localStorage.getItem(this.rascunho) || 'null'); if (r) this.f = { ...this.f, ...r } } catch {}
                @endif
                this.$watch('f', () => { this.aviso = ''; try { localStorage.setItem(this.rascunho, JSON.stringify(this.f)) } catch {} }, { deep: true });
            },
            rascunho: 'rascunho-empresa:{{ $p->slug }}', salvouRascunho: false,
            guardar() { try { localStorage.setItem(this.rascunho, JSON.stringify(this.f)) } catch {} this.salvouRascunho = true; setTimeout(() => this.salvouRascunho = false, 3500) },
            cancelar() { this.f = JSON.parse(JSON.stringify(this.salvo)); this.ir(4) },
        }">
        @if ($retorno)
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <nav class="flex items-center gap-2 text-corpo" aria-label="Você está em">
                @foreach ($trilha as $i => $t)
                    <span class="flex items-center gap-2">
                        @if ($i > 0)<span class="text-texto-apoio">/</span>@endif
                        <span class="{{ $loop->last ? 'font-medium text-texto' : 'text-texto-apoio' }}">{{ $t }}</span>
                    </span>
                @endforeach
            </nav>
            @if ($base === 'p')
                <x-enviar-cliente :p="$p" />
            @endif
        </div>
        @else
            <header class="-mx-6 flex items-center justify-between gap-6 bg-lateral px-10 py-4">
                <a @if ($base === 'p') href="/" @endif class="flex w-[209px] items-center gap-2">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-ctl bg-[#0057fc]"><x-icone nome="glyph" :tamanho="18" /></span>
                    <span class="flex flex-col gap-1.5">
                        <span class="text-corpo leading-4 text-white"><span class="font-medium">Seu Gerador de </span><span class="font-bold text-alfama">Conteúdo</span></span>
                        <img src="/icones/logo-alfama-dark.svg" alt="Alfama Web" width="59" height="8" style="width: 59px; height: 8px">
                    </span>
                </a>
                <div class="flex items-center gap-3" data-tutorial="empresa-progresso">
                    <span class="text-corpo font-medium text-white" x-text="passo === 4 ? 'Cadastro concluído' : `Passo ${passo} de 3`">Passo 1 de 3</span>
                    <span class="flex gap-1.5">
                        @foreach ([1, 2, 3] as $n)
                            <span class="h-1.5 w-14 rounded-[3px] transition-colors duration-500" :class="passo === 4 ? 'bg-sucesso' : (passo >= {{ $n }} ? 'bg-primaria' : 'bg-lateral-ativo')"></span>
                        @endforeach
                    </span>
                </div>
                <div class="flex min-w-[209px] items-center justify-end gap-4">
                    <button type="button" data-tutorial-abrir onclick="window.tutorial?.abrir()" class="whitespace-nowrap text-corpo font-medium text-lateral-apoio hover:text-white">Como usar</button>
                    @if ($base === 'p')
                        <x-enviar-cliente :p="$p" />
                    @else
                        <span x-show="salvouRascunho" x-cloak x-transition.opacity class="text-legenda text-lateral-apoio">Salvo neste navegador ✓</span>
                        <button type="button" x-show="passo < 4 && !salvouRascunho" @click="guardar()" class="whitespace-nowrap text-corpo font-medium text-lateral-apoio hover:text-white">Salvar e continuar depois</button>
                    @endif
                </div>
            </header>
            <div class="h-10"></div>
        @endif
        @if ($erro)<div class="mx-auto mb-6 w-full max-w-[720px]"><x-aviso tom="vermelho">{{ $erro }}</x-aviso></div>@endif

        <form method="post" action="/{{ $base }}/{{ $p->slug }}/empresa" x-show="passo < 4" @if ($inicio === 4) x-cloak @endif class="mx-auto flex w-full max-w-[720px] flex-col gap-8" @submit="seguir($event)">
            @csrf
            <div class="flex flex-col gap-6">
                <div class="flex flex-col items-center gap-3" @if (! $retorno) hidden @endif>
                    <div class="flex items-center gap-3">
                        <span class="text-corpo font-medium text-texto-2" x-text="'Parte ' + passo + ' de 3'">Parte 1 de 3</span>
                        <span class="flex gap-1.5">
                            @foreach ([1, 2, 3] as $n)
                                <span class="h-1.5 w-14 rounded-[3px] transition-colors duration-500" :class="passo >= {{ $n }} ? 'bg-primaria' : 'bg-muted'"></span>
                            @endforeach
                        </span>
                    </div>
                </div>
                @foreach ($passos as $n => [$titulo, $apoio])
                    <div x-show="passo === {{ $n }}" @if ($n !== 1) x-cloak @endif x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="flex flex-col items-center gap-2 text-center">
                        <h1 class="text-[32px] font-medium leading-[44px] tracking-[-0.32px] text-texto">{{ $titulo }}</h1>
                        <p class="text-botao font-normal text-texto-2">{{ $apoio }}</p>
                    </div>
                @endforeach

                <div x-show="passo === 1" class="{{ $cartao }}" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" data-tutorial="empresa-dados">
                    <div class="flex flex-col gap-1.5">
                        <label for="nome" class="{{ $rotulo }}">Nome da empresa</label>
                        <input id="nome" name="nome" x-model="f.nome" placeholder="Ex.: Studio Arquitetura" class="{{ $campo }}">
                    </div>
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-col gap-2">
                            <p class="text-botao font-medium leading-[18px] text-texto">Qual é o seu ramo?</p>
                            <p class="text-corpo leading-[18px] text-texto-apoio">Escolha o que mais combina. Cada ramo tem um jeito próprio de conquistar clientes.</p>
                        </div>
                        <input type="hidden" name="ramo" :value="f.ramo">
                        <div class="flex flex-wrap gap-x-2 gap-y-3.5">
                            @foreach ($ramos as [$r, $icone])
                                <button type="button" @click="f.ramo = @js($r)" :aria-pressed="f.ramo === @js($r)"
                                    :class="f.ramo === @js($r) ? 'border-[1.5px] border-primaria bg-primaria-suave text-primaria' : 'border border-borda bg-surface text-texto hover:border-borda-campo'"
                                    class="flex h-11 items-center gap-2 rounded-ctl px-3.5 text-corpo font-medium leading-[18px]">
                                    <span class="size-4 shrink-0" :class="f.ramo === @js($r) ? 'bg-primaria' : 'bg-texto-2'" style="{{ $mascara($icone) }}"></span>
                                    {{ $r }}
                                    <span x-show="f.ramo === @js($r)" x-cloak class="flex"><x-icone nome="ramo-check" :tamanho="14" /></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex items-start gap-2 rounded-ctl bg-primaria-suave px-4 py-3.5">
                        <x-icone nome="dica-alert" :tamanho="18" />
                        <div class="flex flex-col gap-1 leading-[18px]">
                            <p class="text-botao font-medium leading-[18px] text-texto">Por que perguntamos isso?</p>
                            <p class="text-corpo leading-[18px] text-texto-2">Uma clínica precisa transmitir confiança; uma construtora precisa mostrar os empreendimentos. O Gerador ajusta os textos para o seu ramo.</p>
                        </div>
                    </div>
                </div>

                <div x-show="passo === 2" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="{{ $cartao }}">
                    <div class="flex flex-col gap-1.5">
                        <label for="sobre" class="{{ $rotulo }}">Conte um pouco sobre a empresa</label>
                        <textarea id="sobre" name="sobre" rows="3" x-model="f.sobre" placeholder="Como começou, há quanto tempo existe, o que a torna especial." class="{{ $area }}"></textarea>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="oQueFaz" class="{{ $rotulo }}">Seus principais serviços ou produtos</label>
                        <textarea id="oQueFaz" name="oQueFaz" rows="2" x-model="f.oQueFaz" placeholder="Ex.: projetos residenciais, interiores, reformas de alto padrão" class="{{ $area }}"></textarea>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="publico" class="{{ $rotulo }}">Quem são os seus clientes?</label>
                        <textarea id="publico" name="publico" rows="3" x-model="f.publico" class="{{ $area }}"></textarea>
                        <p class="{{ $dica }}">Dica: pense em quem mais compra de você, idade, cidade, o que procuram.</p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="diferencial" class="{{ $rotulo }}">Por que escolhem vocês e não a concorrência?</label>
                        <textarea id="diferencial" name="diferencial" rows="3" x-model="f.diferencial" class="{{ $area }}"></textarea>
                        <p class="{{ $dica }}">Pode ser prazo, atendimento, experiência, prêmios… o que te diferencia.</p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="regiao" class="{{ $rotulo }}">Onde vocês atendem?</label>
                        <input id="regiao" name="regiao" x-model="f.regiao" placeholder="Ex.: Aracaju/SE e região metropolitana" class="{{ $campo }}">
                        <p class="{{ $dica }}">Isso ajuda seu site a aparecer no Google para quem busca na sua região.</p>
                    </div>
                </div>

                <div x-show="passo === 3" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="{{ $cartao }}">
                    <div class="flex flex-col gap-3" data-tutorial="empresa-tom">
                        <p class="{{ $rotulo }}">Tom de voz</p>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            @foreach ($tons as [$valor, $exemplo])
                                <label :class="f.tom === @js($valor) ? 'border-primaria bg-primaria-suave' : 'border-borda bg-surface hover:border-borda-campo'" class="flex cursor-pointer flex-col gap-2 rounded-ctl border p-3">
                                    <span class="flex items-center gap-2.5">
                                        <input type="radio" name="tom" value="{{ $valor }}" x-model="f.tom" class="peer sr-only">
                                        <span :class="f.tom === @js($valor) ? 'border-[5px] border-primaria' : 'border border-borda-campo'" class="size-4 shrink-0 rounded-full bg-surface peer-focus-visible:outline-2 peer-focus-visible:outline-primaria"></span>
                                        <span class="text-grande font-medium text-texto">{{ $valor }}</span>
                                    </span>
                                    <span class="text-corpo leading-[20px] text-texto-2">{{ $exemplo }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="h-px w-full bg-borda"></div>
                    <div class="flex flex-col gap-3" data-tutorial="empresa-objetivo">
                        <p class="{{ $rotulo }}">O que você mais quer que o visitante faça no site?</p>
                        <div class="flex flex-col gap-2">
                            @foreach ($objetivos as [$o, $desc])
                                <label :class="f.objetivo === @js($o) ? 'border-primaria bg-primaria-suave' : 'border-borda bg-surface hover:border-borda-campo'" class="flex cursor-pointer items-center gap-2.5 rounded-ctl border px-4 py-2.5">
                                    <input type="radio" name="objetivo" value="{{ $o }}" x-model="f.objetivo" class="peer sr-only">
                                    <span :class="f.objetivo === @js($o) ? 'border-[5px] border-primaria' : 'border border-borda-campo'" class="size-4 shrink-0 rounded-full bg-surface peer-focus-visible:outline-2 peer-focus-visible:outline-primaria"></span>
                                    <span class="flex flex-col">
                                        <span class="text-grande font-medium text-texto">{{ $o }}</span>
                                        <span x-show="f.objetivo === @js($o)" x-cloak x-transition.opacity.duration.250ms class="text-legenda text-texto-2">{{ $desc }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <p x-show="aviso" x-cloak class="text-center text-corpo text-erro" x-text="aviso"></p>
                @if (session('erro'))<x-aviso tom="vermelho">{{ session('erro') }}</x-aviso>@endif
            </div>

            <div class="flex items-center justify-between gap-4">
                <div>
                    <button type="button" x-show="passo > 1" x-cloak @click="ir(passo - 1)" class="{{ \App\View\Ui::botao('secundario', 'h-11') }}"><x-icone nome="icon-arrow-left" /> Voltar</button>
                    @if ($resumo !== null)
                        <button type="button" x-show="passo === 1" @click="cancelar()" class="{{ \App\View\Ui::botao('secundario', 'h-11') }}"><x-icone nome="icon-arrow-left" /> Cancelar</button>
                    @endif
                </div>
                <button type="submit" data-tutorial="empresa-salvar" class="{{ \App\View\Ui::botao('primario', 'h-11') }}">
                    <span x-text="passo < 3 ? 'Continuar' : @js($resumo === null ? 'Concluir' : 'Salvar e refazer o resumo')">Continuar</span>
                    <x-icone nome="icon-arrow-right-white" />
                </button>
            </div>
        </form>

        @if ($resumo !== null)
            <form id="resumo" method="post" action="/{{ $base }}/{{ $p->slug }}/resumo" x-show="passo === 4" @if ($inicio !== 4) x-cloak @endif x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                class="{{ $retorno ? '' : 'mx-auto max-w-[720px]' }} flex w-full flex-col gap-6"
                x-data="{
                    texto: @js($resumo),
                    palavras: @js((object) array_merge(array_fill_keys(array_column($paginas, 'id'), ''), $palavras)),
                    sugerindo: false, erroSugestao: '', sugerindoPg: null, descartadas: {},
                    get vazias() { return Object.values(this.palavras).every(v => !v.trim()) },
                    async sugerir(todas = true) {
                        this.sugerindo = true; this.erroSugestao = '';
                        const r = await window.enviar('/{{ $base }}/{{ $p->slug }}/palavras/sugerir');
                        this.sugerindo = false;
                        if (r.erro) { this.erroSugestao = r.erro; return; }
                        if (!Object.keys(r.palavras || {}).length) { this.erroSugestao = 'O Gerador não conseguiu sugerir agora. Preencha do seu jeito ou tente de novo.'; return; }
                        for (const [id, v] of Object.entries(r.palavras)) if (todas || !this.palavras[id]?.trim()) this.palavras[id] = v;
                    },
                    async sugerirUma(id) {
                        const atual = this.palavras[id]?.trim();
                        if (atual) (this.descartadas[id] ??= []).push(atual);
                        this.sugerindoPg = id; this.erroSugestao = '';
                        const atuais = [...Object.values(this.palavras), ...(this.descartadas[id] ?? [])].filter(v => v?.trim());
                        const r = await window.enviar('/{{ $base }}/{{ $p->slug }}/palavras/sugerir', { pagina: id, atuais });
                        this.sugerindoPg = null;
                        if (r.erro) { this.erroSugestao = r.erro; return; }
                        if (!r.palavras?.[id]) { this.erroSugestao = 'O Gerador não conseguiu sugerir outra agora. Tente de novo ou escreva do seu jeito.'; return; }
                        this.palavras[id] = r.palavras[id];
                    },
                }"
                x-init="if (vazias && @js((bool) $paginas)) sugerir(false)">
                @csrf
                @if ($retorno)
                    <div class="flex flex-col gap-2">
                        <h1 class="text-h1 font-medium text-texto">{{ $base === 'c' ? 'Minha empresa' : 'Empresa' }}</h1>
                        <p class="text-botao font-normal text-texto-2">É com estas informações que o Gerador escreve os textos. Mudanças valem para os próximos textos gerados.</p>
                    </div>
                @else
                    <div class="flex flex-col items-center gap-4 text-center">
                        <span class="flex size-12 items-center justify-center rounded-full bg-sucesso-suave"><x-icone nome="meta-check" :tamanho="24" /></span>
                        <div class="flex flex-col gap-2">
                            <h1 class="text-[32px] font-medium leading-[44px] tracking-[-0.32px] text-texto">Tudo pronto!</h1>
                            <p class="text-botao font-normal text-texto-2">O Gerador já conhece a <span x-text="salvo.nome">{{ $perfil['nome'] }}</span>. Confira o resumo abaixo: é com ele que os textos serão escritos.</p>
                        </div>
                    </div>
                @endif

                <section class="overflow-hidden rounded-card bg-surface shadow-[0px_6px_12px_0px_rgba(85,94,102,0.06)]">
                    <div class="flex items-center justify-between gap-4 px-6 py-4">
                        <h2 class="flex items-center gap-2 text-grande font-medium text-texto"><span class="size-4 bg-texto-2" style="{{ $mascara('nav-empresa') }}"></span> O que o Gerador sabe sobre vocês</h2>
                        <button type="button" @click="ir(1)" class="{{ \App\View\Ui::botao('fantasma', 'h-10 px-4') }}"><x-icone nome="icon-edit-blue" /> Editar tudo</button>
                    </div>
                    @foreach ($linhas as [$k, $nome, $n])
                        <div class="flex items-start gap-4 border-t border-borda px-6 py-2.5">
                            <span class="w-[135px] shrink-0 py-0.5 text-corpo text-texto-2">{{ $nome }}</span>
                            <span class="min-w-0 flex-1 py-0.5 text-corpo text-texto" x-text="salvo.{{ $k }} || '—'">{{ $perfil[$k] ?: '—' }}</span>
                            <button type="button" @click="ir({{ $n }})" class="rounded-etiqueta p-1 hover:bg-subtle" aria-label="Editar {{ mb_strtolower($nome) }}"><x-icone nome="chip-file-pen" :tamanho="18" /></button>
                        </div>
                    @endforeach
                </section>

                @if ($retorno)
                    <div class="flex items-start gap-2 rounded-ctl bg-primaria-suave px-4 py-3">
                        <span class="mt-0.5 size-4 shrink-0 bg-primaria" style="{{ $mascara('ramo-sparkles') }}"></span>
                        <p class="text-corpo text-texto-2">Mudou algo importante, como um serviço novo? Depois de salvar, gere de novo as partes que precisam mudar na tela de conteúdo.</p>
                    </div>
                @endif

                <x-card data-tutorial="empresa-resumo" class="shadow-[0px_6px_12px_0px_rgba(85,94,102,0.06)]">
                    <h2 class="text-grande font-medium text-texto">Resumo da empresa</h2>
                    <p class="mt-1 text-legenda text-texto-apoio">É o que o Gerador usa em todo o conteúdo. Corrija o que não estiver certo.</p>
                    <div class="mt-3"><textarea name="resumo" rows="6" x-model="texto" class="{{ \App\View\Ui::AREA }}"></textarea></div>
                </x-card>

                @if ($paginas)
                    <x-card data-tutorial="empresa-google" class="shadow-[0px_6px_12px_0px_rgba(85,94,102,0.06)]">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="max-w-md">
                                <h2 class="text-grande font-medium text-texto">Como os clientes procuram vocês no Google</h2>
                                <p class="mt-1 text-legenda text-texto-apoio">Para cada página, o que alguém digitaria para encontrar vocês. O Gerador usa essa busca no título principal da página, o que ajuda o site a aparecer no Google.</p>
                            </div>
                            <button type="button" @click="sugerir()" :disabled="sugerindo" class="{{ \App\View\Ui::botao('fantasma', 'h-10 px-4') }}">
                                <x-icone nome="chip-sparkles" />
                                <span x-text="sugerindo ? 'Sugerindo…' : (vazias ? 'Sugerir' : 'Sugerir de novo')">Sugerir</span>
                            </button>
                        </div>
                        <div class="mt-4 flex flex-col">
                            @foreach ($paginas as $pg)
                                <div class="grid grid-cols-1 items-center gap-2 border-t border-borda py-2.5 md:grid-cols-[180px_1fr]">
                                    <label for="palavra-{{ $pg['id'] }}" class="text-corpo text-texto-2">{{ $pg['nome'] }}</label>
                                    <div class="relative">
                                        <input id="palavra-{{ $pg['id'] }}" name="palavras[{{ $pg['id'] }}]" x-model="palavras[@js($pg['id'])]" maxlength="{{ \App\Motor\Gerar\Seo::MAX }}" placeholder="Ex.: arquiteto em aracaju" class="{{ \App\View\Ui::ENTRADA }} pr-12" :class="sugerindoPg === @js($pg['id']) && 'animate-pulse text-texto-apoio'">
                                        <button type="button" @click="sugerirUma(@js($pg['id']))" :disabled="sugerindo || sugerindoPg !== null"
                                            class="absolute right-1.5 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-ctl text-primaria hover:bg-primaria-suave disabled:opacity-50"
                                            :title="palavras[@js($pg['id'])]?.trim() ? 'Gerar outra sugestão para esta página' : 'Sugerir para esta página'" aria-label="Gerar outra sugestão para {{ $pg['nome'] }}">
                                            <span :class="sugerindoPg === @js($pg['id']) && 'animate-spin'" class="flex"><x-icone nome="chip-sparkles" /></span>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <p x-show="erroSugestao" x-cloak class="mt-2 text-legenda text-erro" x-text="erroSugestao"></p>
                        <p class="mt-2 text-legenda text-texto-apoio">Pode deixar em branco a página que não precisa aparecer no Google.</p>
                    </x-card>
                @endif

                <div class="flex items-center justify-between gap-4">
                    @if ($base === 'p')
                        <x-link-botao href="/" tipo="secundario" esq="nav-inicio" class="h-11">Ir para o início</x-link-botao>
                    @else
                        <span></span>
                    @endif
                    <button type="submit" class="{{ \App\View\Ui::botao('primario', 'h-11') }}" :disabled="!texto.trim() || sugerindo">Ir para as perguntas <x-icone nome="icon-arrow-right-white" /></button>
                </div>
                <p class="text-center text-legenda text-texto-2">Você pode mudar essas informações quando quiser em “{{ $base === 'c' ? 'Minha empresa' : 'Empresa' }}”.</p>
            </form>
        @endif
    </div>
</x-dynamic-component>
