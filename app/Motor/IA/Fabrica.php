<?php

namespace App\Motor\IA;

use App\Servidor\Consumo;

/** Escolhe o provedor de IA pelo .env (LLM_PROVIDER), sem mudar código. A Claude só roda com LIBERAR_GASTO=1. Cliente com chave própria usa a dele no lugar da chave da Alfama. */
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

        return self::provedorAtivo() === 'demo' ? null : Consumo::bloqueio();
    }

    /** @return array{texto: string, tom: string} */
    public static function aviso(): array
    {
        return match (self::provedorAtivo()) {
            'demo' => ['texto' => 'Modo demonstração: conteúdo de exemplo, sem IA', 'tom' => 'verde'],
            'anthropic' => ['texto' => self::bloqueio() ? 'Claude bloqueada' : 'Claude: gera custo', 'tom' => 'vermelho'],
            default => self::bloqueio() ? ['texto' => 'IA pausada: limite atingido', 'tom' => 'vermelho'] : ['texto' => 'IA conectada', 'tom' => 'verde'],
        };
    }

    public static function doAmbiente(): ClienteIA
    {
        if ($b = self::bloqueio()) {
            throw new ErroConfiguracao($b);
        }
        $c = config('agente.ia');
        $doCliente = Consumo::chaveDoCliente();

        $ia = match (self::provedorAtivo()) {
            'openai-compat' => new OpenAICompat(self::exigir($c['base_url'], 'LLM_BASE_URL'), $doCliente ?? self::exigir($c['api_key'], 'LLM_API_KEY'), self::exigir($c['modelo'], 'LLM_MODEL')),
            'demo' => new Demo,
            'anthropic' => new Anthropic($doCliente ?? self::exigir($c['anthropic_key'], 'ANTHROPIC_API_KEY'), self::exigir($c['anthropic_modelo'], 'ANTHROPIC_MODEL')),
            default => throw new ErroConfiguracao('LLM_PROVIDER inválido: "'.self::provedorAtivo().'". Use openai-compat, demo ou anthropic.'),
        };

        return new Registrado($ia, [Consumo::class, 'registrar']);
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
