<?php

$caminho = fn (?string $v, string $padrao) => ! $v ? $padrao : (preg_match('#^([A-Za-z]:)?[\\\\/]#', $v) ? $v : base_path($v));

return [
    'projetos' => $caminho(env('PROJETOS_DIR'), storage_path('app/projetos')),
    'mapas' => $caminho(env('MAPAS_DIR'), base_path('mapas')),
    'limite_perguntas' => (int) env('LIMITE_PERGUNTAS', 20),
    'tentativas_correcao' => 2,
    'tentativas_ia' => 2,
    'ia' => [
        'provedor' => env('LLM_PROVIDER', 'openai-compat'),
        'base_url' => env('LLM_BASE_URL'),
        'api_key' => env('LLM_API_KEY'),
        'modelo' => env('LLM_MODEL'),
        'anthropic_key' => env('ANTHROPIC_API_KEY'),
        'anthropic_modelo' => env('ANTHROPIC_MODEL'),
        'liberar_gasto' => env('LIBERAR_GASTO') === '1' || env('LIBERAR_GASTO') === 1 || env('LIBERAR_GASTO') === true,
    ],
];
