<?php

namespace App\Motor\IA;

final class Pedido
{
    /**
     * @param  string|null  $sistemaContexto  parte cacheável (perfil): o openai-compat só concatena, o anthropic marca com cache_control
     * @param  array<int, array{tipo: string, base64: string}>  $imagens  imagens enviadas junto com o texto do usuário
     */
    public function __construct(
        public readonly string $tipo,
        public readonly string $sistemaFixo,
        public readonly string $usuario,
        public readonly array $esquema,
        public readonly ?string $sistemaContexto = null,
        public readonly string $esforco = 'medium',
        public readonly array $imagens = [],
    ) {}
}
