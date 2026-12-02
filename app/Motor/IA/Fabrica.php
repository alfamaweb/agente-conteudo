<?php

namespace App\Motor\IA;

/** Escolhe o provedor de IA pelo .env (LLM_PROVIDER), sem mudar código. A Claude só roda com LIBERAR_GASTO=1. */
final class Fabrica
{
    public static function provedorAtivo(): string
    {
        return trim((string) config('agente.ia.provedor')) ?: 'openai-compat';
    }

    public static function bloqueio(): ?string
    {
        if (self::provedorAtivo() === 'anthropic' && ! config('agente.ia.liberar_gasto')) {
            return 'O provedor anthropic gera custo. Para usar, coloque LIBERAR_GASTO=1 no .env (só com o gasto liberado).';
        }

        return null;
    }

    /** @return array{texto: string, tom: string} */
    public static function aviso(): array
    {
        return match (self::provedorAtivo()) {
            'demo' => ['texto' => 'Modo demonstração: textos de exemplo, sem IA', 'tom' => 'verde'],
            'anthropic' => ['texto' => self::bloqueio() ? 'Claude bloqueada (gasto não liberado)' : 'Claude: gera custo', 'tom' => 'vermelho'],
            default => ['texto' => 'IA conectada', 'tom' => 'verde'],
        };
    }

    public static function doAmbiente(): ClienteIA
    {
        if ($b = self::bloqueio()) {
            throw new ErroConfiguracao($b);
        }
        $c = config('agente.ia');

        return match (self::provedorAtivo()) {
            'openai-compat' => new OpenAICompat(self::exigir($c['base_url'], 'LLM_BASE_URL'), self::exigir($c['api_key'], 'LLM_API_KEY'), self::exigir($c['modelo'], 'LLM_MODEL')),
            'demo' => new Demo,
            'anthropic' => new Anthropic(self::exigir($c['anthropic_key'], 'ANTHROPIC_API_KEY'), self::exigir($c['anthropic_modelo'], 'ANTHROPIC_MODEL')),
            default => throw new ErroConfiguracao('LLM_PROVIDER inválido: "'.self::provedorAtivo().'". Use openai-compat, demo ou anthropic.'),
        };
    }

    private static function exigir(?string $v, string $nome): string
    {
        $v = trim((string) $v);
        if ($v === '') {
            throw new ErroConfiguracao("Falta {$nome} no .env (veja .env.example).");
        }

        return $v;
    }
}
