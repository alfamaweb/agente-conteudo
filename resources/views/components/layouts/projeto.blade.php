@props(['p', 'base' => 'p', 'etapa', 'titulo' => null])
@php
    $cliente = $base === 'c';
    $rotulos = ['empresa' => 'Sua empresa', 'perguntas' => 'Perguntas', 'textos' => 'Textos prontos', 'usar' => 'Aprovar e usar'];
    $etapas = [...\App\Models\Projeto::ETAPAS, 'usar'];
    $iSalva = array_search($p->etapa, $etapas, true);
    $iAtual = array_search($etapa, $etapas, true);
    $passos = array_map(fn ($e, $i) => [
        'rotulo' => $rotulos[$e], 'href' => "/{$base}/{$p->slug}/{$e}",
        'estado' => $e === $etapa ? 'atual' : ($i < $iAtual || $i <= $iSalva ? 'feito' : 'proximo'),
    ], $etapas, array_keys($etapas));
    $menu = [
        ['rotulo' => $cliente ? 'Minha empresa' : 'Empresa', 'href' => "/{$base}/{$p->slug}/empresa", 'icone' => 'nav-empresa'],
        ['rotulo' => 'Perguntas', 'href' => "/{$base}/{$p->slug}/perguntas", 'icone' => 'icon-message'],
        ['rotulo' => $cliente ? 'Meu conteúdo' : 'Conteúdo', 'href' => "/{$base}/{$p->slug}/textos", 'icone' => 'nav-textos', 'tambem' => "/{$base}/{$p->slug}/usar"],
    ];
    $partes = $p->secoesGeradas()->distinct()->count('secao_id');
    $projeto = [
        'nome' => $p->nome,
        'partes' => $partes,
        'aprovadas' => min($partes, $p->aprovacoes()->count()),
        'validade' => $cliente ? \App\Servidor\Convite::validade($p)?->format('d/m/Y') : null,
        'enviado' => $p->enviado_em?->format('d/m/Y'),
    ];
@endphp
<x-layouts.casca :menu="$menu" :cliente="$cliente" :projeto="$projeto" :titulo="$titulo ?? $p->nome">
    <x-slot:barra><div data-barra data-tutorial="etapas"><x-stepper :passos="$passos" :concluido="$p->etapa === 'textos' && $projeto['partes'] > 0 && $projeto['aprovadas'] === $projeto['partes']" /></div></x-slot:barra>
    {{ $slot }}
</x-layouts.casca>
