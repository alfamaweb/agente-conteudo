@php
    $tipos = ['redacao' => 'O Gerador escreve', 'fato' => 'O cliente informa', 'arquivo' => 'Arquivo (imagem/ícone)', 'automatico' => 'Automático do site'];
    $porPagina = collect($campos)->groupBy(fn ($c) => $c['pagina']['nome']);
@endphp
<x-layouts.projeto :p="$p" base="p" etapa="textos" titulo="Tipo dos campos">
    <x-titulo :trilha="$trilha" apoio="Cada campo é escrito pelo Gerador ou informado pelo cliente. Corrija se algum estiver errado.">Tipo dos campos</x-titulo>
    @if ($erro)<x-aviso tom="vermelho">{{ $erro }}</x-aviso>@endif
    @if (session('ok'))<div class="mb-4"><x-aviso tom="verde">{{ session('ok') }}</x-aviso></div>@endif
    <form method="post" action="/p/{{ $p->slug }}/campos" class="flex flex-col gap-6">
        @csrf
        @foreach ($porPagina as $nome => $lista)
            <x-card class="overflow-x-auto">
                <h2 class="mb-4 text-h4 font-medium">{{ $nome }}</h2>
                <table class="w-full text-left text-corpo">
                    <thead class="text-legenda uppercase text-texto-apoio"><tr><th class="py-2 pr-4">Parte</th><th class="py-2 pr-4">Campo</th><th class="py-2 pr-4">Exemplo do layout</th><th class="py-2">Tipo</th></tr></thead>
                    <tbody>
                        @foreach ($lista as $c)
                            <tr class="border-t border-borda align-top">
                                <td class="py-2 pr-4 text-texto-2">{{ $c['secao']['nome'] }}</td>
                                <td class="py-2 pr-4 font-medium">{{ $c['campo']['n'] }} @if ($c['origem'] === 'equipe')<x-etiqueta tom="roxo">corrigido</x-etiqueta>@endif</td>
                                <td class="max-w-[380px] py-2 pr-4 text-pequeno text-texto-2">{{ \Illuminate\Support\Str::limit($c['campo']['ex'] ?? '', 120) }}</td>
                                <td class="py-2">
                                    @if (in_array($c['campo']['k'], ['T', 'L'], true))
                                        <select name="classificacao[{{ $c['fkey'] }}]" class="h-9 rounded-ctl border border-borda-campo bg-surface px-2 text-corpo">
                                            @foreach (['redacao', 'fato'] as $t)<option value="{{ $t }}" @selected($c['classificacao'] === $t)>{{ $tipos[$t] }}</option>@endforeach
                                        </select>
                                    @else
                                        <span class="text-texto-2">{{ $tipos[$c['classificacao']] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-card>
        @endforeach
        <div class="flex justify-between">
            <x-link-botao :href="'/p/'.$p->slug.'/textos'" tipo="secundario" esq="icon-arrow-left">Voltar ao conteúdo</x-link-botao>
            <button type="submit" class="{{ \App\View\Ui::botao() }}">Salvar tipos</button>
        </div>
    </form>
</x-layouts.projeto>
