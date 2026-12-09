<?php

namespace App\Servidor;

use App\Motor\IA\Esquema;
use App\Motor\IA\Fabrica;
use App\Motor\IA\Pedido;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Provedor, modelo, chave e orçamento da IA editados pela tela "Configurações da IA".
 * O que foi salvo na tela vale mais que o .env; o .env é a reserva enquanto a tela estiver vazia.
 * A chave fica criptografada com a APP_KEY e nunca volta inteira para a tela.
 */
final class ConfigIA
{
    public const GEMINI_URL = 'https://generativelanguage.googleapis.com/v1beta/openai/';

    /** Endereços fixos: pela tela só dá para escolher provedores desta lista. Endereço diferente, só pelo .env (infra). */
    public const URLS = [
        'gemini' => self::GEMINI_URL,
        'openai' => 'https://api.openai.com/v1/',
        'openrouter' => 'https://openrouter.ai/api/v1/',
        'groq' => 'https://api.groq.com/openai/v1/',
    ];

    public const OPCOES = [
        'gemini' => 'Gemini (Google)',
        'claude' => 'Claude (Anthropic)',
        'openai' => 'OpenAI',
        'openrouter' => 'OpenRouter',
        'groq' => 'Groq',
        'demo' => 'Demonstração (sem IA)',
    ];

    public const MODELOS = [
        'gemini' => ['gemini-flash-lite-latest', 'gemini-flash-latest', 'gemini-pro-latest'],
        'claude' => ['claude-sonnet-5-5', 'claude-opus-5-5'],
    ];

    /** @return array<string, ?string> */
    public static function salvas(): array
    {
        try {
            $linhas = DB::table('configuracoes')->pluck('valor', 'nome')->all();
        } catch (QueryException) {
            return [];
        }
        if (isset($linhas['chave'])) {
            try {
                $linhas['chave'] = Crypt::decryptString($linhas['chave']);
            } catch (DecryptException) {
                $linhas['chave'] = null;
                $linhas['chave_ilegivel'] = '1';
            }
        }

        return $linhas;
    }

    public static function opcaoDe(string $provedor, ?string $baseUrl): string
    {
        return match ($provedor) {
            'anthropic' => 'claude',
            'demo' => 'demo',
            default => array_search(rtrim((string) $baseUrl, '/').'/', self::URLS, true) ?: 'env',
        };
    }

    /** Configuração da IA em vigor: a da tela por cima da do .env. */
    public static function ia(?array $salvas = null): array
    {
        $c = config('agente.ia');
        $s = $salvas ?? self::salvas();
        $provedor = $s['provedor'] ?? null;
        if (! $provedor) {
            return $c;
        }
        $c['provedor'] = $provedor;
        if ($provedor === 'anthropic') {
            $c['anthropic_modelo'] = ($s['modelo'] ?? null) ?: $c['anthropic_modelo'];
            $c['anthropic_key'] = ($s['chave'] ?? null) ?: $c['anthropic_key'];
            $c['liberar_gasto'] = true;
        } elseif ($provedor === 'openai-compat') {
            $c['base_url'] = ($s['base_url'] ?? null) ?: $c['base_url'];
            $c['modelo'] = ($s['modelo'] ?? null) ?: $c['modelo'];
            $c['api_key'] = ($s['chave'] ?? null) ?: $c['api_key'];
        }

        return $c;
    }

    /** Gemini sem faturamento ligado: o Google pode usar o que é enviado. Vale até alguém marcar "plano pago" na tela. */
    public static function planoDeTeste(): bool
    {
        $c = self::ia();

        return $c['provedor'] === 'openai-compat' && self::opcaoDe('openai-compat', $c['base_url']) === 'gemini' && (self::salvas()['plano_pago'] ?? '0') !== '1';
    }

    /** @return array{tokens_mes: int, pedidos_dia: int} */
    public static function orcamento(): array
    {
        $s = self::salvas();
        $padrao = config('agente.orcamento');

        return [
            'tokens_mes' => isset($s['tokens_mes']) ? (int) $s['tokens_mes'] : (int) $padrao['tokens_mes'],
            'pedidos_dia' => isset($s['pedidos_dia']) ? (int) $s['pedidos_dia'] : (int) $padrao['pedidos_dia'],
        ];
    }

    /** Resumo para a tela, sem a chave. */
    public static function vista(): array
    {
        $s = self::salvas();
        $c = self::ia($s);
        $chave = $c['provedor'] === 'anthropic' ? $c['anthropic_key'] : $c['api_key'];

        return [
            'origem' => isset($s['provedor']) ? 'painel' : 'env',
            'opcao' => self::opcaoDe($c['provedor'], $c['base_url']),
            'base_url' => $c['base_url'],
            'modelo' => $c['provedor'] === 'anthropic' ? $c['anthropic_modelo'] : $c['modelo'],
            'final_chave' => $chave ? '…'.substr($chave, -4) : null,
            'chave_ilegivel' => isset($s['chave_ilegivel']),
            'plano_pago' => ($s['plano_pago'] ?? '0') === '1',
            'orcamento' => self::orcamento(),
            'registro' => DB::table('configuracoes_registro')->orderByDesc('id')->limit(10)->get()->all(),
            'chave_por' => self::autoriaDaChave(),
        ];
    }

    /** Quem salvou a chave em uso e quando (só quando ela veio da tela). */
    private static function autoriaDaChave(): ?array
    {
        try {
            $l = DB::table('configuracoes')->where('nome', 'chave')->whereNotNull('valor')->first(['alterado_por', 'updated_at']);
        } catch (QueryException) {
            return null;
        }

        return $l ? ['por' => $l->alterado_por, 'em' => $l->updated_at] : null;
    }

    /** Converte o que veio da tela em valores salvos (provedor, base_url, modelo). */
    public static function deOpcao(string $opcao, ?string $modelo): array
    {
        return match (true) {
            isset(self::URLS[$opcao]) => ['provedor' => 'openai-compat', 'base_url' => self::URLS[$opcao], 'modelo' => $modelo],
            $opcao === 'claude' => ['provedor' => 'anthropic', 'base_url' => null, 'modelo' => $modelo],
            $opcao === 'demo' => ['provedor' => 'demo', 'base_url' => null, 'modelo' => null],
            default => throw new \DomainException('Escolha um provedor da lista.'),
        };
    }

    /** Faz um pedido curto à IA com esses valores. Lança erro com o motivo se não responder. */
    public static function testar(array $valores): void
    {
        if ($valores['provedor'] === 'demo') {
            return;
        }
        $ia = Fabrica::montar(self::ia($valores), null);
        $r = $ia->gerarJSON(new Pedido('teste', 'Responda só em JSON.', 'Responda com ok igual a true.', Esquema::obj(['ok' => Esquema::bool()])));
        if (($r['dados']['ok'] ?? null) !== true) {
            throw new \DomainException('O Gerador se conectou, mas a resposta veio diferente do esperado. Confira o modelo.');
        }
    }

    /**
     * Salva o que veio da tela. Chave em branco mantém a atual. Testa antes quando o provedor, o modelo ou a chave mudam.
     * @return string[] o que mudou, para o registro
     */
    public static function salvar(array $novo, ?string $chave, ?string $por): array
    {
        $antes = self::salvas();
        $atual = self::vista();
        $valores = $novo + ['chave' => ($chave !== null && trim($chave) !== '') ? trim($chave) : ($antes['chave'] ?? null)];
        if ($valores['provedor'] !== 'demo' && ! $valores['modelo']) {
            throw new \DomainException('Informe o modelo.');
        }
        if ($valores['provedor'] === 'openai-compat' && ! filter_var($valores['base_url'], FILTER_VALIDATE_URL)) {
            throw new \DomainException('Informe o endereço da API (começa com https://).');
        }
        if ($valores['provedor'] !== 'demo' && ! $valores['chave'] && ! self::ia($valores)[$valores['provedor'] === 'anthropic' ? 'anthropic_key' : 'api_key']) {
            throw new \DomainException('Cole a chave da IA.');
        }
        $mudouIA = ($antes['provedor'] ?? null) !== $valores['provedor'] || ($antes['base_url'] ?? null) !== $valores['base_url']
            || ($antes['modelo'] ?? null) !== $valores['modelo'] || ($antes['chave'] ?? null) !== $valores['chave'];
        if ($mudouIA) {
            self::testar($valores);
        }

        $mudancas = [];
        $opcao = self::opcaoDe($valores['provedor'], $valores['base_url']);
        if ($opcao !== $atual['opcao'] || $valores['modelo'] !== $atual['modelo']) {
            $mudancas[] = 'IA: '.(self::OPCOES[$opcao] ?? 'provedor do .env').($valores['modelo'] ? " · {$valores['modelo']}" : '');
        }
        if (($antes['chave'] ?? null) !== $valores['chave'] && $valores['chave']) {
            $mudancas[] = 'Chave trocada (termina em …'.substr($valores['chave'], -4).')';
        }
        if (array_key_exists('plano_pago', $novo) && (bool) $novo['plano_pago'] !== $atual['plano_pago']) {
            $mudancas[] = $novo['plano_pago'] ? 'Marcado como plano pago' : 'Marcado como plano gratuito (teste)';
        }
        foreach (['tokens_mes' => 'Orçamento de tokens por mês', 'pedidos_dia' => 'Limite de pedidos por dia'] as $k => $rotulo) {
            if (array_key_exists($k, $novo) && (int) $novo[$k] !== $atual['orcamento'][$k]) {
                $mudancas[] = "{$rotulo}: ".((int) $novo[$k] ?: 'sem limite');
            }
        }

        DB::transaction(function () use ($valores, $novo, $por, $mudancas) {
            $gravar = ['provedor' => $valores['provedor'], 'base_url' => $valores['base_url'], 'modelo' => $valores['modelo'],
                'chave' => $valores['chave'] ? Crypt::encryptString($valores['chave']) : null];
            foreach (['tokens_mes', 'pedidos_dia'] as $k) {
                if (array_key_exists($k, $novo)) {
                    $gravar[$k] = (string) max(0, (int) $novo[$k]);
                }
            }
            if (array_key_exists('plano_pago', $novo)) {
                $gravar['plano_pago'] = $novo['plano_pago'] ? '1' : '0';
            }
            foreach ($gravar as $nome => $valor) {
                DB::table('configuracoes')->updateOrInsert(['nome' => $nome], ['valor' => $valor, 'alterado_por' => $por, 'updated_at' => now(), 'created_at' => now()]);
            }
            foreach ($mudancas as $m) {
                DB::table('configuracoes_registro')->insert(['descricao' => $m, 'por' => $por, 'criado_em' => now()]);
            }
        });

        return $mudancas;
    }

    public static function removerChave(?string $por): void
    {
        DB::table('configuracoes')->where('nome', 'chave')->update(['valor' => null, 'alterado_por' => $por, 'updated_at' => now()]);
        DB::table('configuracoes_registro')->insert(['descricao' => 'Chave removida da tela (volta a valer a do .env, se houver)', 'por' => $por, 'criado_em' => now()]);
    }
}
