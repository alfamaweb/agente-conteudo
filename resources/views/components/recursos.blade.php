@php
    $v = fn (string $arquivo) => asset($arquivo).'?v='.(@filemtime(public_path($arquivo)) ?: 0);
    $modulos = [
        'alpine' => 'js/vendor/alpine.esm.min.js',
        'editor-textos' => 'js/editor-textos.js',
        'form-perguntas' => 'js/form-perguntas.js',
        'painel-geracao' => 'js/painel-geracao.js',
        'tutorial' => 'js/tutorial.js',
    ];
@endphp
<link rel="stylesheet" href="{{ $v('css/app.css') }}">
<script type="importmap">{!! json_encode(['imports' => array_map($v, $modulos)], JSON_UNESCAPED_SLASHES) !!}</script>
<script type="module" src="{{ $v('js/app.js') }}"></script>
