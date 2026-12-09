@php
    $ramos = ['Clínicas', 'Imobiliárias', 'Loteadoras', 'Construtoras', 'Incorporadoras', 'Escolas', 'Engenharia', 'Arquitetura', 'Serviços', 'Outro'];
    $tons = [
        ['Próximo e acolhedor', '"A gente cuida de cada detalhe com você."'],
        ['Sofisticado', '"Projetos exclusivos para quem valoriza cada espaço."'],
        ['Técnico e profissional', '"Soluções completas, do planejamento à entrega."'],
        ['Direto e objetivo', '"Peça seu orçamento hoje."'],
    ];
    $objetivos = ['Pedir um orçamento ou entrar em contato', 'Agendar uma visita ou consulta', 'Se cadastrar ou se inscrever', 'Só conhecer a empresa'];
    $f = array_merge($perfil, array_filter(old() ?: [], 'is_string'));
    $rotulo = 'mb-2 block text-corpo font-medium text-texto';
@endphp
<x-layouts.projeto :p="$p" :base="$base" etapa="empresa">
    <x-tutorial tela="empresa" :auto="$base === 'c'" />
    <x-titulo :trilha="$trilha" apoio="Com isso, o Gerador escreve do jeito da empresa.">
        Vamos conhecer a empresa
        <x-slot:acoes>
            @if ($base === 'p')
                <x-enviar-cliente :p="$p" />
            @endif
        </x-slot:acoes>
    </x-titulo>
    @if ($erro)<div class="mb-6"><x-aviso tom="vermelho">{{ $erro }}</x-aviso></div>@endif
    <div class="flex max-w-4xl flex-col gap-6" x-data="{ f: @js($f), salvo: @js($perfil), get mudou() { return JSON.stringify(this.f) !== JSON.stringify(this.salvo) } }">
        <x-card>
            <form method="post" action="/{{ $base }}/{{ $p->slug }}/empresa">
                @csrf
                <h2 class="mb-5 text-h4 font-medium">Sobre a empresa</h2>
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2" data-tutorial="empresa-dados">
                    <div><label for="nome" class="{{ $rotulo }}">Nome da empresa</label><input id="nome" name="nome" x-model="f.nome" class="{{ \App\View\Ui::ENTRADA }}"></div>
                    <div><label for="regiao" class="{{ $rotulo }}">Onde atende?</label><input id="regiao" name="regiao" x-model="f.regiao" placeholder="Ex.: Boituva/SP e região" class="{{ \App\View\Ui::ENTRADA }}"></div>
                </div>
                <div class="mt-5">
                    <p class="{{ $rotulo }}">Ramo</p>
                    <input type="hidden" name="ramo" :value="f.ramo">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($ramos as $r)
                            <button type="button" @click="f.ramo = @js($r)" :class="f.ramo === @js($r) ? 'border-primaria bg-primaria-suave text-primaria' : 'border-borda-campo text-texto-2'" class="h-9 rounded-full border px-4 text-pequeno font-medium">{{ $r }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="mt-5 flex flex-col gap-5">
                    <div><label for="sobre" class="{{ $rotulo }}">Conte um pouco sobre a empresa</label><textarea id="sobre" name="sobre" rows="4" x-model="f.sobre" placeholder="Do seu jeito, como se estivesse explicando para um cliente." class="{{ \App\View\Ui::AREA }}"></textarea></div>
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div><label for="oQueFaz" class="{{ $rotulo }}">O que fazem ou vendem?</label><textarea id="oQueFaz" name="oQueFaz" rows="3" x-model="f.oQueFaz" class="{{ \App\View\Ui::AREA }}"></textarea></div>
                        <div><label for="diferencial" class="{{ $rotulo }}">Por que escolhem vocês?</label><textarea id="diferencial" name="diferencial" rows="3" x-model="f.diferencial" placeholder="Atendimento, experiência, prazo…" class="{{ \App\View\Ui::AREA }}"></textarea></div>
                    </div>
                    <div><label for="publico" class="{{ $rotulo }}">Quem são os clientes?</label><input id="publico" name="publico" x-model="f.publico" class="{{ \App\View\Ui::ENTRADA }}"></div>
                </div>
                <div class="mt-6" data-tutorial="empresa-tom">
                    <p class="{{ $rotulo }}">Tom de voz</p>
                    <input type="hidden" name="tom" :value="f.tom">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach ($tons as [$valor, $exemplo])
                            <button type="button" @click="f.tom = @js($valor)" :class="f.tom === @js($valor) ? 'border-primaria bg-primaria-suave' : 'border-borda'" class="rounded-card border p-4 text-left">
                                <span class="block text-corpo font-medium">{{ $valor }}</span>
                                <span class="text-pequeno text-texto-2">{{ $exemplo }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="mt-6" data-tutorial="empresa-objetivo">
                    <p class="{{ $rotulo }}">O que o visitante deve fazer no site?</p>
                    <div class="flex flex-col gap-2">
                        @foreach ($objetivos as $o)
                            <label class="flex items-center gap-3 text-corpo"><input type="radio" name="objetivo" value="{{ $o }}" x-model="f.objetivo"> {{ $o }}</label>
                        @endforeach
                    </div>
                </div>
                @if (session('erro'))<div class="mt-6"><x-aviso tom="vermelho">{{ session('erro') }}</x-aviso></div>@endif
                <div class="mt-8 flex justify-end">
                    <button type="submit" data-tutorial="empresa-salvar" class="{{ \App\View\Ui::botao() }}" @if ($resumo !== null) :disabled="!mudou" @endif>
                        {{ $resumo === null ? 'Salvar e gerar o resumo' : 'Salvar e refazer o resumo' }}
                    </button>
                </div>
            </form>
        </x-card>

        @if ($resumo !== null)
            <x-card id="resumo">
                <form data-tutorial="empresa-resumo" method="post" action="/{{ $base }}/{{ $p->slug }}/resumo" x-data="{ texto: @js($resumo) }">
                    @csrf
                    <h2 class="mb-1 text-h4 font-medium">Resumo da empresa</h2>
                    <p class="mt-1 text-legenda text-texto-apoio">É o que o Gerador usa em todo o conteúdo. Corrija o que não estiver certo.</p>
                    <div class="mt-3"><textarea name="resumo" rows="7" x-model="texto" class="{{ \App\View\Ui::AREA }}"></textarea></div>
                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="{{ \App\View\Ui::botao() }}" :disabled="mudou || !texto.trim()">Está certo, ir para as perguntas →</button>
                    </div>
                    <p x-show="mudou" x-cloak class="mt-2 text-right text-legenda text-atencao">Salve as mudanças acima para atualizar o resumo.</p>
                </form>
            </x-card>
        @endif
    </div>
</x-layouts.projeto>
