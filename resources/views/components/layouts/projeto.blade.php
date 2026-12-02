@props(['p', 'base' => 'p', 'etapa', 'titulo' => null])
@php
    $cliente = $base === 'c';
    $rotulos = ['empresa' => 'Sua empresa', 'perguntas' => 'Perguntas', 'textos' => 'Textos prontos'];
    $etapas = \App\Models\Projeto::ETAPAS;
    $iSalva = array_search($p->etapa, $etapas, true);
    $iAtual = array_search($etapa, $etapas, true);
    $passos = array_map(fn ($e, $i) => [
        'rotulo' => $rotulos[$e], 'href' => "/{$base}/{$p->slug}/{$e}",
        'estado' => $e === $etapa ? 'atual' : ($i < $iAtual || $i <= $iSalva ? 'feito' : 'proximo'),
    ], $etapas, array_keys($etapas));
    $menu = array_merge($cliente ? [] : [['rotulo' => 'Início', 'href' => '/', 'icone' => 'nav-inicio-ativo']], [
        ['rotulo' => 'Minha empresa', 'href' => "/{$base}/{$p->slug}/empresa", 'icone' => 'nav-empresa'],
        ['rotulo' => 'Perguntas', 'href' => "/{$base}/{$p->slug}/perguntas", 'icone' => 'icon-message'],
        ['rotulo' => 'Meus textos', 'href' => "/{$base}/{$p->slug}/textos", 'icone' => 'nav-textos'],
    ]);
@endphp
<x-layouts.casca :menu="$menu" :cliente="$cliente" :titulo="$titulo ?? $p->nome">
    <x-slot:barra><div data-barra><x-stepper :passos="$passos" /></div></x-slot:barra>
    {{ $slot }}
</x-layouts.casca>
