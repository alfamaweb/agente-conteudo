<?php

namespace App\View;

final class Ui
{
    private const BOTAO = [
        'primario' => 'bg-primaria text-white hover:bg-primaria-escura disabled:bg-muted disabled:text-texto-apoio',
        'secundario' => 'bg-surface text-texto border border-borda-campo hover:bg-subtle disabled:text-texto-apoio',
        'fantasma' => 'bg-surface text-primaria border border-primaria hover:bg-primaria-suave disabled:opacity-50',
        'perigo' => 'bg-surface text-erro border border-erro hover:bg-erro-suave',
    ];

    public const TONS = [
        'azul' => 'bg-primaria-suave text-primaria', 'verde' => 'bg-sucesso-suave text-sucesso', 'laranja' => 'bg-atencao-suave text-atencao',
        'vermelho' => 'bg-erro-suave text-erro', 'roxo' => 'bg-roxo-suave text-roxo', 'neutro' => 'bg-muted text-texto-2',
    ];

    public const PONTOS = ['azul' => 'dot-blue', 'verde' => 'dot-green', 'laranja' => 'dot-amber', 'vermelho' => 'dot-amber', 'roxo' => 'dot-purple', 'neutro' => 'dot-neutral'];

    public static function botao(string $tipo = 'primario', string $extra = ''): string
    {
        return 'inline-flex items-center justify-center gap-2 rounded-ctl px-5 py-2.5 text-botao font-medium uppercase whitespace-nowrap transition-colors disabled:cursor-not-allowed '.self::BOTAO[$tipo].' '.$extra;
    }

    public static function whatsapp(?string $cliente = null): string
    {
        $msg = 'Olá! Estou usando o Gerador de Conteúdo e estou com dificuldade.'.($cliente ? " Cliente: {$cliente}." : '');

        return 'https://wa.me/'.preg_replace('/\D/', '', (string) config('agente.contato_whatsapp')).'?text='.rawurlencode($msg);
    }

    public const ENTRADA = 'h-10 w-full rounded-ctl border border-borda-campo bg-surface px-3 text-corpo text-texto placeholder:text-texto-apoio';

    public const AREA = 'w-full rounded-ctl border border-borda-campo bg-surface px-3 py-2 text-corpo text-texto placeholder:text-texto-apoio';
}
