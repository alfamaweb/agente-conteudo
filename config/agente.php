<?php

$caminho = fn (?string $v, string $padrao) => ! $v ? $padrao : (preg_match('#^([A-Za-z]:)?[\\\\/]#', $v) ? $v : base_path($v));

return [
    'projetos' => $caminho(env('PROJETOS_DIR'), storage_path('app/projetos')),
    'mapas' => $caminho(env('MAPAS_DIR'), base_path('mapas')),
    'limite_perguntas' => (int) env('LIMITE_PERGUNTAS', 20),
    'validade_link_dias' => (int) env('VALIDADE_LINK_DIAS', 30),
    'limite_ia_cliente' => [
        'por_minuto' => (int) env('LIMITE_IA_CLIENTE_MINUTO', 6),
        'por_dia' => (int) env('LIMITE_IA_CLIENTE_DIA', 150),
    ],
    'contato_email' => env('CONTATO_EMAIL', 'atendimento@alfamaweb.com.br'),
    'contato_whatsapp' => env('CONTATO_WHATSAPP', '557996879010'),
    'limite_versoes_por_campo' => (int) env('LIMITE_VERSOES_POR_CAMPO', 5),
    'orcamento' => [
        'tokens_mes' => (int) env('ORCAMENTO_TOKENS_MES', 0),
        'pedidos_dia' => (int) env('LIMITE_PEDIDOS_DIA', 0),
    ],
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
