<?php

namespace App\Motor\IA;

use App\Servidor\ConfigIA;
use App\Servidor\Consumo;

/**
 * Escolhe o provedor de IA pela tela "Configurações da IA" ou, se ela estiver vazia, pelo .env (LLM_PROVIDER).
 * Pelo .env, a Claude só roda com LIBERAR_GASTO=1. Cliente com chave própria usa a dele no lugar da chave da Alfama.
 */
final class Fabrica
{
    public static function provedorAtivo(): string
    {
        return trim((string) ConfigIA::ia()['provedor']) ?: 'openai-compat';
    }

    public static function bloqueio(): ?string
    {
        if (self::provedorAtivo() === 'anthropic' && ! ConfigIA::ia()['liberar_gasto']) {
            return 'O provedor anthropic gera custo. Para usar, coloque LIBERAR_GASTO=1 no .env (só com o gasto liberado).';
        }

        return self::provedorAtivo() === 'demo' ? null : Consumo::bloqueio();
    }

    /** @return array{texto: string, tom: string} */
    public static function aviso(): array
    {
        return match (self::provedorAtivo()) {
            'demo' => ['texto' => 'Gerador em demonstração, sem IA', 'tom' => 'verde'],
            default => match (true) {
                (bool) self::bloqueio() => ['texto' => 'Gerador pausado: limite atingido', 'tom' => 'vermelho'],
                ConfigIA::planoDeTeste() => ['texto' => 'Gerador conectado (plano de teste)', 'tom' => 'laranja'],
                default => ['texto' => 'Gerador conectado', 'tom' => 'verde'],
            },
        };
    }

    public static function doAmbiente(): ClienteIA
    {
        if ($b = self::bloqueio()) {
            throw new ErroConfiguracao($b);
        }

        return new Registrado(self::montar(ConfigIA::ia(), Consumo::chaveDoCliente()), [Consumo::class, 'registrar']);
    }

    public static function montar(array $c, ?string $doCliente): ClienteIA
    {
        return match (trim((string) $c['provedor']) ?: 'openai-compat') {
            'openai-compat' => new OpenAICompat(self::exigir($c['base_url'], 'LLM_BASE_URL'), $doCliente ?? self::exigir($c['api_key'], 'LLM_API_KEY'), self::exigir($c['modelo'], 'LLM_MODEL')),
            'demo' => new Demo,
            'anthropic' => new Anthropic($doCliente ?? self::exigir($c['anthropic_key'], 'ANTHROPIC_API_KEY'), self::exigir($c['anthropic_modelo'], 'ANTHROPIC_MODEL')),
            default => throw new ErroConfiguracao('Provedor de IA inválido: "'.$c['provedor'].'". Use openai-compat, demo ou anthropic.'),
        };
    }

    private static function exigir(?string $v, string $nome): string
    {
        $v = trim((string) $v);
        if ($v === '') {
            throw new ErroConfiguracao("Falta {$nome}: preencha em Configurações da IA ou no .env.");
        }

        return $v;
    }
}
