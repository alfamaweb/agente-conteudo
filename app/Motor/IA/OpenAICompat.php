<?php

namespace App\Motor\IA;

use Illuminate\Support\Facades\Http;

/** APIs no formato da OpenAI (Gemini, Groq, OpenRouter, Ollama). Padrão nos testes: Gemini gratuito. */
final class OpenAICompat implements ClienteIA
{
    /** @param callable(int):void|null $dormir */
    public function __construct(private string $baseUrl, private string $apiKey, private string $modelo, private $dormir = null) {}

    public function provedor(): string
    {
        return 'openai-compat';
    }

    public function modelo(): string
    {
        return $this->modelo;
    }

    private static function conteudo(Pedido $p): string|array
    {
        if (! $p->imagens) {
            return $p->usuario;
        }

        return [['type' => 'text', 'text' => $p->usuario], ...array_map(fn ($i) => ['type' => 'image_url', 'image_url' => ['url' => "data:{$i['tipo']};base64,{$i['base64']}"]], $p->imagens)];
    }

    public function gerarJSON(Pedido $p): array
    {
        $inicio = microtime(true);
        $sistema = implode("\n\n", array_filter([$p->sistemaFixo, $p->sistemaContexto]));
        $corpo = [
            'model' => $this->modelo,
            'messages' => [['role' => 'system', 'content' => $sistema], ['role' => 'user', 'content' => self::conteudo($p)]],
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => $p->tipo, 'schema' => Esquema::paraProvedor($p->esquema), 'strict' => true]],
        ];
        $r = Espera::em429(function () use ($corpo) {
            $resp = Http::withToken($this->apiKey)->acceptJson()->timeout(180)
                ->post(rtrim($this->baseUrl, '/').'/chat/completions', $corpo);
            if ($resp->failed()) {
                $msg = $resp->json('error.message') ?? $resp->json('0.error.message') ?? $resp->body();
                throw new ErroHttp($resp->status(), "{$resp->status()} ".mb_substr((string) $msg, 0, 300), $resp->header('retry-after') ?: null);
            }

            return $resp->json();
        }, $this->dormir);
        $conteudo = $r['choices'][0]['message']['content'] ?? '';
        $dados = Esquema::validar($p->esquema, Esquema::extrairJson((string) $conteudo));
        $u = $r['usage'] ?? [];

        return ['dados' => $dados, 'uso' => Uso::novo(
            'openai-compat', $this->modelo, $p->tipo, (int) ($u['prompt_tokens'] ?? 0), (int) ($u['completion_tokens'] ?? 0),
            (int) ($u['prompt_tokens_details']['cached_tokens'] ?? 0), 0, 0, (int) ((microtime(true) - $inicio) * 1000),
        )];
    }
}
