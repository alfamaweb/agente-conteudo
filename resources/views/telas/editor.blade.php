@php
    $bt = \App\View\Ui::class;
    $secoesPg = $pagina['secoes'];
    $secao = collect($secoesPg)->firstWhere('id', $parte) ?? collect($secoesPg)->firstWhere('aprovada', false) ?? $secoesPg[0];
    $iSecao = array_search($secao['id'], array_column($secoesPg, 'id'), true);
    $proxima = collect(array_slice($secoesPg, $iSecao + 1))->firstWhere('aprovada', false) ?? collect($secoesPg)->first(fn ($s) => ! $s['aprovada'] && $s['id'] !== $secao['id']);
    $link = fn ($id) => "{$rota}/textos?pagina={$pagina['id']}&parte=".urlencode($id);
    $editaveis = array_values(array_filter($secao['campos'], fn ($c) => $c['editavel']));
    $foraDoLimite = count(array_filter($editaveis, fn ($c) => $c['min'] !== null && $c['max'] !== null && (mb_strlen(trim((string) $c['texto'])) < $c['min'] || mb_strlen(trim((string) $c['texto'])) > $c['max'])));
    $inventados = count(array_filter($secao['campos'], fn ($c) => $c['situacao']['tipo'] === 'revisar' && stripos($c['situacao']['motivo'], 'invent') !== false));
    $nomes = array_sum(array_map(fn ($c) => count($c['alertas']), $secao['campos']));
    $porque = collect($secao['campos'])->first(fn ($c) => $c['porque'] && stripos($c['porque'], 'demonstra') === false)['porque'] ?? collect($secao['campos'])->first(fn ($c) => $c['porque'])['porque'] ?? null;
    $editados = array_filter($secao['campos'], fn ($c) => $c['editado']);
    $busca = $secao['busca'] ?? null;
    $textoBusca = $busca ? (collect($secao['campos'])->firstWhere('ikey', $busca['ikey'])['texto'] ?? '') : '';
    $noGoogle = $busca ? \App\Motor\Gerar\Seo::contem((string) $textoBusca, $busca['palavra']) : null;
    $metricas = [
        ...($busca ? [['Aparecer no Google', $noGoogle ? "Usa \"{$busca['palavra']}\"" : "Falta \"{$busca['palavra']}\" no título", $noGoogle, $noGoogle ? 'Ótimo' : 'Revisar']] : []),
        ['Cabe no layout', $foraDoLimite ? "{$foraDoLimite} campo(s) fora do limite" : 'Todos os campos dentro do limite', $foraDoLimite === 0, $foraDoLimite ? 'Revisar' : 'Sim'],
        ['Dados conferidos', $inventados ? 'Há número ou contato que não foi informado' : 'Nenhum dado inventado', $inventados === 0, $inventados ? 'Revisar' : 'Ótimo'],
        ['Nomes para conferir', $nomes ? 'Confira os nomes próprios marcados' : 'Nada para conferir', $nomes === 0, $nomes ? (string) $nomes : 'Ok'],
        ['Aprovação', $secao['aprovada'] ? 'Esta parte já foi aprovada' : 'Dá para aprovar o resto depois', $secao['aprovada'] ? true : null, $secao['aprovada'] ? 'Aprovada' : 'Pendente'],
    ];
    $dados = [
        'rota' => $rota, 'campos' => $secao['campos'], 'foco' => $editaveis[0]['ikey'] ?? null,
        'pagina' => ['W' => $pagina['W'], 'img' => $pagina['img'] ? "{$rota}/captura/{$pagina['img']}" : null, 'nome' => $pagina['nome']],
        'secao' => ['id' => $secao['id'], 'y' => $secao['y'], 'h' => $secao['h'], 'nome' => $secao['nome'], 'localizar' => $secao['localizar'] ?? false],
        'proxima' => $proxima ? $link($proxima['id']) : null,
    ];
    $pedidos = ['mais_curto' => 'Mais curto', 'mais_simples' => 'Mais simples', 'outra_versao' => 'Outra versão'];
    $dicasPedido = ['mais_curto' => 'O Gerador reescreve este campo com menos palavras', 'mais_simples' => 'O Gerador reescreve este campo com palavras mais simples', 'outra_versao' => 'O Gerador escreve uma versão diferente deste campo'];
    $kb = fn ($n) => $n > 1048576 ? number_format($n / 1048576, 1, ',', '').' MB' : max(1, (int) round($n / 1024)).' KB';
@endphp
<div data-editor class="flex flex-1 scroll-mt-4 items-start gap-5" x-data="editorTextos(@js($dados))" :data-rascunho="temRascunho() ? 1 : 0">
    <nav data-tutorial="textos-partes" class="sticky top-4 flex w-[232px] shrink-0 flex-col gap-1 rounded-card bg-surface p-3">
        <x-sobrelinha class="mb-1">Partes da página</x-sobrelinha>
        @foreach ($secoesPg as $s)
            @php($ehAtual = $s['id'] === $secao['id'])
            <a href="{{ $link($s['id']) }}" data-parcial class="flex w-full items-center gap-2 rounded-ctl p-2.5 text-left text-corpo font-medium {{ $ehAtual ? 'border border-primaria bg-primaria-suave text-texto' : ($s['aprovada'] ? 'border border-transparent text-texto hover:bg-canvas' : 'border border-transparent text-texto-2 hover:bg-canvas') }}">
                @if ($s['aprovada'])<x-icone nome="part-check" />@else<x-icone :nome="$ehAtual ? 'part-todo-ativo' : 'part-todo'" :tamanho="14" class="mx-px" />@endif
                <span class="min-w-0 flex-1">{{ $s['nome'] }}</span>
                @if ($s['status'] === 'erro')<span class="text-legenda text-erro">erro</span>@endif
            </a>
        @endforeach
    </nav>

    <section class="flex min-w-0 flex-1 flex-col gap-6 rounded-card bg-surface px-6 py-5">
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
            <h2 class="text-[17px] font-medium text-texto">{{ $secao['nome'] }}</h2>
            <x-selo tom="roxo">Parte {{ $iSecao + 1 }} de {{ count($secoesPg) }}</x-selo>
            @if ($secao['aprovada'])<x-selo tom="verde">Aprovada</x-selo>@endif
        </div>
        @if ($secao['status'] === 'erro')<x-aviso tom="vermelho">Esta parte deu erro ao gerar. Use “Continuar” no painel acima para tentar de novo.</x-aviso>@endif

        <div class="flex flex-col gap-6">
            @php($imgsPorCampo = collect($secao['campos'])->filter(fn ($c) => in_array($c['k'], ['I', 'C'], true))->groupBy('fkey'))
            @foreach ($secao['campos'] as $c)
                @php($grupoImg = in_array($c['k'], ['I', 'C'], true) ? $imgsPorCampo[$c['fkey']] : null)
                @php($paginado = $grupoImg && $grupoImg->count() > 1)
                @php($rotulo = $c['nome'].($c['item'] > 1 && ! $paginado ? " ({$c['item']})" : ''))
                @php($ik = $c['ikey'])
                @if (in_array($c['k'], ['I', 'C'], true))
                    @php($t = $c['tamanho'] ?? [])
                    @php($ehIcone = $c['k'] === 'C' || preg_match('/[íi]cone/iu', $c['nome']))
                    @php($celularSeparado = ! empty($t['celular']) && stripos($t['celular'], 'mesmo') === false)
                    @if ($paginado && $c['item'] === 1)
                        <div class="flex flex-col gap-2">
                            <x-sobrelinha class="text-texto-2">{{ $c['nome'] }} <span class="normal-case tracking-normal text-texto-apoio">· {{ $grupoImg->count() }} imagens</span></x-sobrelinha>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($grupoImg as $g)
                                    @php($enviada = ! empty($g['imagens']['desktop']))
                                    <button type="button" @click="pagImg[@js($g['fkey'])] = {{ $g['item'] }}"
                                        :class="(pagImg[@js($g['fkey'])] ?? 1) === {{ $g['item'] }} ? 'border-primaria bg-primaria-suave text-texto' : 'border-borda bg-surface text-texto-2 hover:bg-canvas'"
                                        class="flex items-center gap-1.5 rounded-ctl border px-2.5 py-1.5 text-legenda font-medium">
                                        @if ($enviada)<x-icone nome="part-check" :tamanho="12" />@else<span class="text-texto-apoio">{{ $g['item'] }}</span>@endif
                                        {{ $g['de'] ?? "Imagem {$g['item']}" }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="flex flex-col gap-2" @if ($paginado) x-show="(pagImg[@js($c['fkey'])] ?? 1) === {{ $c['item'] }}" x-cloak @endif>
                        @if ($paginado)
                            <span class="text-legenda text-texto-2">Imagem {{ $c['item'] }} de {{ $grupoImg->count() }}@if (! empty($c['de'])) · <b class="font-medium text-texto">{{ $c['de'] }}</b>@endif</span>
                        @else
                            <x-sobrelinha class="text-texto-2">{{ $rotulo }}@if (! empty($c['de']))<span class="normal-case tracking-normal text-texto"> · {{ $c['de'] }}</span>@endif</x-sobrelinha>
                        @endif
                        @if (! empty($t['dica']) || ! empty($t['formato']))
                            <p class="text-legenda text-texto-apoio">{{ collect([$t['dica'] ?? null, ! empty($t['formato']) ? "Formato: {$t['formato']}" : null])->filter()->join(' · ') }}</p>
                        @endif
                        @foreach (array_filter(['desktop' => [$celularSeparado ? 'Computador' : null, $t['computador'] ?? null], 'celular' => $celularSeparado ? ['Celular', $t['celular']] : null]) as $versao => [$tituloV, $recomendado])
                            @php($atualImg = $c['imagens'][$versao] ?? null)
                            @php($kv = "{$ik}:{$versao}")
                            <div class="flex flex-col gap-1.5">
                                @if ($tituloV)<span class="text-legenda font-medium text-texto-2">{{ $tituloV }}</span>@endif
                                @if ($atualImg)
                                    <div class="flex items-center gap-3 rounded-ctl border border-borda bg-surface p-2">
                                        <a href="{{ $atualImg['url'] }}" target="_blank" rel="noreferrer" class="flex h-16 w-24 shrink-0 items-center justify-center overflow-hidden rounded-[6px] bg-[repeating-conic-gradient(#e9ecef_0_25%,#fff_0_50%)] bg-[length:12px_12px]">
                                            <img src="{{ $atualImg['url'] }}" alt="" class="max-h-full max-w-full object-contain" x-init="$el.complete ? conferirImagem(@js($ik), @js($versao), $el, @js($recomendado), @js($atualImg['nome'])) : $el.addEventListener('load', () => conferirImagem(@js($ik), @js($versao), $el, @js($recomendado), @js($atualImg['nome'])))">
                                        </a>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-pequeno font-medium text-texto">{{ $atualImg['nome'] }}</p>
                                            <p class="text-legenda text-texto-apoio">{{ $kb($atualImg['bytes']) }}</p>
                                        </div>
                                        @if ($ehIcone)
                                            <button type="button" class="rounded-ctl px-2 py-1 text-legenda font-medium uppercase text-primaria hover:bg-primaria-suave" @click="abrirBiblioteca(@js($ik), @js($versao))">Biblioteca</button>
                                        @endif
                                        <label class="cursor-pointer rounded-ctl px-2 py-1 text-legenda font-medium uppercase text-primaria hover:bg-primaria-suave">
                                            Trocar
                                            <input type="file" accept="image/*,.ico,.svg" class="sr-only" @change="enviarImagem(@js($ik), @js($versao), $event.target.files[0])">
                                        </label>
                                        <button type="button" class="rounded-ctl px-2 py-1 text-legenda font-medium uppercase text-texto-2 hover:bg-muted" @click="removerImagem(@js($ik), @js($versao))">Remover</button>
                                    </div>
                                @else
                                    <label data-tutorial="textos-imagem" @dragover.prevent="arrastando = @js($kv)" @dragleave="arrastando = null" @drop.prevent="arrastando = null; enviarImagem(@js($ik), @js($versao), $event.dataTransfer.files[0])"
                                        :class="arrastando === @js($kv) ? 'border-primaria bg-primaria-suave' : 'border-borda-campo bg-canvas hover:border-primaria'"
                                        class="flex cursor-pointer flex-col items-center gap-1 rounded-ctl border border-dashed px-4 py-5 text-center transition-colors">
                                        <span class="text-corpo font-medium text-primaria" x-text="salvando === @js($kv) ? 'Enviando…' : 'Escolher imagem'"></span>
                                        <span class="text-legenda text-texto-apoio">ou arraste o arquivo para cá{{ $recomendado ? " · ideal: {$recomendado}" : '' }}</span>
                                        <input type="file" accept="image/*,.ico,.svg" class="sr-only" @change="enviarImagem(@js($ik), @js($versao), $event.target.files[0])">
                                    </label>
                                    @if ($ehIcone)
                                        <button type="button" class="flex items-center justify-center gap-2 rounded-ctl border border-borda bg-surface px-4 py-2.5 text-corpo font-medium text-texto hover:border-primaria hover:text-primaria" @click="abrirBiblioteca(@js($ik), @js($versao))">
                                            <x-icone nome="chip-sparkles" /> Escolher na biblioteca de ícones
                                        </button>
                                    @endif
                                @endif
                                <p x-show="avisosImagem[@js($kv)]" x-cloak class="text-legenda text-atencao" x-text="avisosImagem[@js($kv)]"></p>
                                <p x-show="erros[@js($kv)]" x-cloak class="text-legenda text-erro" x-text="erros[@js($kv)]"></p>
                            </div>
                        @endforeach
                    </div>
                @elseif (! $c['editavel'])
                    <div class="flex flex-col gap-2">
                        <x-sobrelinha class="text-texto-2">{{ $rotulo }}</x-sobrelinha>
                        <div class="rounded-ctl border border-dashed border-borda bg-canvas px-4 py-3.5">
                            @if ($c['texto'])<p class="text-botao text-texto">{{ $c['texto'] }}</p>
                            @else<p class="text-corpo text-texto-apoio">{{ $c['situacao']['tipo'] === 'depois' ? 'A enviar depois.' : 'Ainda sem conteúdo.' }}</p>@endif
                        </div>
                    </div>
                @else
                    @php($grande = ($c['max'] ?? 0) > 120)
                    @php($titulo = preg_match('/^t[ií]tulo/iu', $c['nome']) && ($c['max'] ?? 0) <= 90)
                    <div class="flex flex-col gap-2">
                        <x-sobrelinha class="text-texto-2">{{ $rotulo }}</x-sobrelinha>
                        <textarea data-tutorial="textos-campo" x-model="rascunho[@js($ik)].texto" @focus="foco = @js($ik)" rows="{{ $grande ? 4 : ($titulo ? 2 : 1) }}"
                            :class="!cabe(@js($ik)) ? 'border-erro shadow-[0_0_0_3px_rgba(208,24,42,0.12)]' : (foco === @js($ik) ? 'border-primaria' : 'border-borda')"
                            class="w-full resize-y rounded-ctl border transition-[border-color,box-shadow] bg-surface px-4 py-3.5 text-texto outline-none {{ $titulo ? 'text-h2 font-medium' : ($c['k'] === 'B' ? 'text-corpo font-medium' : 'text-botao') }}"></textarea>
                        @if ($c['k'] === 'B')
                            @if ($c['botaoInterno'])
                                <select x-model="rascunho[@js($ik)].destino" @focus="foco = @js($ik)" class="h-10 rounded-ctl border border-borda bg-surface px-3 text-corpo">
                                    <option value="">Página de destino do botão…</option>
                                    @foreach ($nomesPaginas as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                                </select>
                            @else
                                <input x-model="rascunho[@js($ik)].destino" @focus="foco = @js($ik)" placeholder="https://… (endereço do link)" class="h-10 rounded-ctl border border-borda bg-surface px-3 text-corpo">
                            @endif
                        @endif
                        <div class="flex flex-wrap items-center gap-3">
                            @if ($c['min'] !== null && $c['max'] !== null)
                                <span class="flex items-center gap-3">
                                    <span class="flex items-center gap-1.5 text-legenda font-medium" :class="contador(@js($ik)).depois ? 'text-texto-apoio' : (contador(@js($ik)).ok ? 'text-sucesso' : 'text-erro')">
                                        <img x-show="contador(@js($ik)).ok && !contador(@js($ik)).depois" src="/icones/meta-check.svg" alt="" width="14" height="14">
                                        <span x-text="contador(@js($ik)).rotulo"></span>
                                    </span>
                                    <span class="text-legenda text-texto-apoio" x-text="contador(@js($ik)).apoio"></span>
                                </span>
                            @endif
                            @if ($c['editado'])<span class="text-legenda font-medium text-roxo">Editado</span>@endif
                            @if ($c['situacao']['tipo'] === 'revisar')<span class="text-legenda font-medium text-erro">Revisar: {{ $c['situacao']['motivo'] }}</span>@endif
                            @if ($c['alertas'])<span class="text-legenda text-atencao">{{ implode(' · ', $c['alertas']) }}</span>@endif
                            <button type="button" x-show="mudou(@js($ik))" x-cloak @click="salvar(@js($ik))" class="ml-auto rounded-ctl bg-primaria px-3 py-1 text-legenda font-medium uppercase text-white hover:bg-primaria-escura hover:shadow-sm" x-text="salvando === @js($ik) ? 'Salvando…' : 'Salvar'"></button>
                        </div>
                        @php($ver = $versoes[$ik] ?? ['usadas' => 0, 'total' => $limiteVersoes, 'restantes' => $limiteVersoes])
                        <div class="flex flex-wrap items-center gap-1.5" data-tutorial="textos-ajustes">
                            @if (! $cliente || $ver['restantes'] > 0)
                                @foreach ($pedidos as $id => $rot)
                                    <button type="button" :disabled="pendente" @click="ajustar(@js($id), @js($ik))" :data-ativo="pendente && ajustando === @js($ik) && pedidoAjuste === @js($id) ? '' : null" title="{{ $dicasPedido[$id] }}" class="chip-ia text-legenda font-medium"><x-icone nome="chip-sparkles" :tamanho="12" /> {{ $rot }}</button>
                                @endforeach
                            @endif
                            <span x-show="pendente && ajustando === @js($ik)" x-cloak class="text-legenda text-primaria">O Gerador está reescrevendo…</span>
                            @if ($cliente)
                                <span x-show="!(pendente && ajustando === @js($ik))" class="text-legenda {{ $ver['restantes'] ? 'text-texto-apoio' : 'text-atencao' }}">
                                    @if ($ver['restantes'] === 0) Você usou as {{ $ver['total'] }} novas versões deste campo. Edite o texto à mão ou peça ajuda à equipe.
                                    @elseif ($ver['restantes'] === 1) Resta 1 nova versão neste campo
                                    @else Restam {{ $ver['restantes'] }} novas versões neste campo @endif
                                </span>
                            @elseif ($ver['usadas'])
                                <span class="text-legenda {{ $ver['restantes'] ? 'text-texto-apoio' : 'text-atencao' }}">O cliente usou {{ $ver['usadas'] }} de {{ $ver['total'] }} versões</span>
                                @if ($ver['restantes'] === 0)
                                    <button type="button" :disabled="pendente" @click="liberarVersoes(@js($ik))" class="rounded-ctl px-2 py-1 text-legenda font-medium uppercase text-primaria hover:bg-primaria-suave">Liberar mais {{ $limiteVersoes }}</button>
                                @endif
                            @endif
                        </div>
                        <p x-show="erros[@js($ik)]" x-cloak class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erros[@js($ik)]"></p>
                    </div>
                @endif
            @endforeach
        </div>

        <p x-show="erro" x-cloak class="rounded-card px-4 py-3 text-corpo {{ $bt::TONS['vermelho'] }}" x-text="erro"></p>
        @unless ($secao['aprovada'])
            <p x-show="foraDoLimite()" x-cloak x-transition.opacity class="flex items-start gap-2 rounded-card bg-erro-suave px-4 py-3 text-corpo text-erro"><span class="mt-0.5 size-4 shrink-0 bg-erro" style="mask: url('/icones/dica-alert.svg') center / contain no-repeat; -webkit-mask: url('/icones/dica-alert.svg') center / contain no-repeat"></span> Para aprovar, deixe os campos marcados em vermelho dentro do limite de letras do layout.</p>
        @endunless
        <div class="flex flex-wrap justify-end gap-2">
            @if ($editados)
                <button type="button" class="{{ $bt::botao('secundario') }}" :disabled="pendente" @click="desfazerTudo()"><x-icone nome="icon-undo" /> Desfazer mudanças</button>
            @endif
            @if ($secao['aprovada'])
                <button type="button" class="{{ $bt::botao('secundario') }}" :disabled="pendente" @click="aprovar(false)">Desaprovar</button>
            @else
                <button type="button" data-tutorial="textos-aprovar" class="{{ $bt::botao() }}" :disabled="pendente || foraDoLimite()" @click="aprovar(true)"><x-icone nome="icon-check-white" /> Aprovar esta parte</button>
            @endif
        </div>
    </section>

    <aside class="sticky top-4 flex w-[300px] shrink-0 flex-col gap-4">
        <div class="flex flex-col gap-3 rounded-card bg-surface p-6" data-tutorial="textos-layout">
            <div class="flex items-center justify-between gap-2">
                <p class="text-grande font-medium text-texto">No layout</p>
                <label x-show="noLayout().length || campos.some(c => c.imagens?.desktop)" class="flex items-center gap-1.5 text-legenda text-texto-2"><input type="checkbox" x-model="mostrar"> Conteúdo novo</label>
            </div>
            @if ($pagina['img'] && $secao['y'] !== null && $secao['h'])
                <button type="button" @click="abrirLupa()" class="group relative w-full cursor-zoom-in overflow-hidden rounded-ctl border border-borda bg-muted" :style="estiloRecorte" aria-label="Ver maior: {{ $secao['nome'] }}">
                    <template x-if="mostrar">
                        <div>
                            <template x-for="img in imagensNoLayout()" :key="img.ikey"><img :src="img.url" alt="" class="pointer-events-none absolute object-cover" :style="estiloCaixa(img.pos, escala, secao.y)"></template>
                            <template x-for="item in noLayout()" :key="item.ikey"><div class="pointer-events-none absolute overflow-visible" :style="estiloTexto(item, escala, secao.y)" x-text="item.texto"></div></template>
                        </div>
                    </template>
                    <span class="absolute right-2 top-2 rounded-full bg-black/60 px-2 py-1 text-legenda text-white opacity-80 group-hover:opacity-100">🔍 Ver maior</span>
                </button>
                <p x-show="localizando" x-cloak class="text-legenda text-texto-apoio">Procurando no layout onde fica cada texto…</p>
                <p x-show="!localizando && noLayout().length" class="text-legenda text-texto-apoio">O texto novo aparece no lugar do texto atual do layout. Muda enquanto você digita.</p>
            @else
                <div class="flex h-32 w-full items-center justify-center rounded-ctl bg-muted text-legenda text-texto-apoio">Sem recorte do layout</div>
            @endif
        </div>
        <div class="flex flex-col gap-3.5 rounded-card bg-surface p-6" data-tutorial="textos-qualidade">
            <p class="text-grande font-medium text-texto">Como está este texto</p>
            @foreach ($metricas as [$tit, $apoio, $ok, $valor])
                <div class="flex flex-col gap-1">
                    <div class="flex items-center justify-between">
                        <span class="text-corpo font-medium text-texto">{{ $tit }}</span>
                        <x-selo :tom="$ok === null ? 'neutro' : ($ok ? 'verde' : 'laranja')" :pequeno="true">{{ $valor }}</x-selo>
                    </div>
                    <span class="text-legenda text-texto-apoio">{{ $apoio }}</span>
                </div>
            @endforeach
        </div>
        @if ($porque)
            <div class="flex flex-col gap-2 rounded-card bg-surface p-6">
                <span class="flex items-center gap-2 text-corpo font-medium text-texto"><x-icone nome="why-sparkles" /> Por que escrevemos assim?</span>
                <p class="text-legenda text-texto-2">{{ $porque }}</p>
            </div>
        @endif
        @if ($secao['sugestoes'])
            <div class="flex flex-col gap-2 rounded-card bg-surface p-6">
                <span class="text-corpo font-medium text-texto">Sugestão de imagem</span>
                @foreach ($secao['sugestoes'] as $x)<p class="text-legenda text-texto-2">{{ $x['sugestao'] }}</p>@endforeach
            </div>
        @endif
    </aside>

    <template x-teleport="body">
        <div x-show="biblioteca" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[rgba(15,23,42,0.55)] p-4" @keydown.escape.window="biblioteca = null">
            <div class="flex h-[88vh] w-full max-w-[1180px] flex-col overflow-hidden rounded-card bg-surface shadow-[0px_12px_32px_rgba(0,0,0,0.25)]" @click.outside="biblioteca = null">
                <div class="flex items-center justify-between gap-4 border-b border-borda px-5 py-3">
                    <div>
                        <p class="text-grande font-medium text-texto">Biblioteca de ícones</p>
                        <p class="text-legenda text-texto-2">Busque, escolha o estilo e a cor, clique no ícone e depois em "Usar este ícone".</p>
                    </div>
                    <button type="button" class="{{ $bt::botao('secundario') }}" @click="biblioteca = null">Fechar</button>
                </div>
                <template x-if="bibliotecaAberta"><iframe src="/biblioteca-icones/index.html?embed=1" title="Biblioteca de ícones" class="w-full flex-1 border-0"></iframe></template>
            </div>
        </div>
    </template>
    <template x-teleport="body">
        <div x-show="lupa" x-cloak x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex flex-col bg-black/80" @click="lupa = false" @keydown.escape.window="lupa = false" role="dialog" aria-modal="true">
            <div class="flex items-center justify-between gap-4 px-6 py-3 text-white" @click.stop>
                <span class="text-corpo font-medium">{{ $secao['nome'] }}</span>
                <div class="flex items-center gap-2">
                    <label x-show="noLayout().length || imagensNoLayout().length" class="mr-4 flex items-center gap-2 text-corpo"><input type="checkbox" x-model="mostrarNaLupa"> Mostrar o conteúdo novo</label>
                    <button type="button" class="h-9 rounded-ctl bg-white/15 px-3" @click="largura = Math.max(600, largura - 200)">−</button>
                    <span class="w-14 text-center text-corpo" x-text="`${Math.round(largura / 10)}%`"></span>
                    <button type="button" class="h-9 rounded-ctl bg-white/15 px-3" @click="largura = Math.min(2400, largura + 200)">+</button>
                    <button type="button" class="ml-4 h-9 rounded-ctl bg-white px-4 text-corpo font-medium uppercase text-texto" @click="lupa = false">Fechar</button>
                </div>
            </div>
            <div class="flex-1 overflow-auto" id="rolagem-lupa" @click.stop>
                <div class="relative mx-auto" :style="`width: ${largura}px`">
                    <img :src="pagina.img" :alt="`Layout de ${pagina.nome}`" :style="`width: ${largura}px; display: block`">
                    <div x-show="mostrarNaLupa && fundoEnviado" class="pointer-events-none absolute left-0" :style="`top: ${secao.y * k}px; height: ${secao.h * k}px; width: ${largura}px; background: linear-gradient(rgba(0,0,0,.25), rgba(0,0,0,.25)), url(${fundoEnviado}) center / cover no-repeat`"></div>
                    <template x-if="mostrarNaLupa">
                        <div><template x-for="img in imagensNoLayout()" :key="img.ikey"><img :src="img.url" alt="" class="pointer-events-none absolute object-cover" :style="estiloCaixa(img.pos, k, 0)"></template><template x-for="item in noLayout()" :key="item.ikey"><div class="pointer-events-none absolute overflow-visible" :style="estiloTexto(item, k, 0)" x-text="item.texto"></div></template></div>
                    </template>
                    <div class="pointer-events-none absolute left-0 border-2 border-primaria" :style="`top: ${secao.y * k}px; height: ${secao.h * k}px; width: ${largura}px; box-shadow: 0 0 0 9999px rgba(0,0,0,.45)`"></div>
                </div>
            </div>
        </div>
    </template>
</div>
