<?php

namespace App\Motor\IA;

use Illuminate\Support\Facades\Http;

/** Claude pela API da Anthropic, com cache de prompt. Só é usado quando o gasto estiver liberado. */
final class Anthropic implements ClienteIA
{
    public function __construct(private string $apiKey, private string $modelo, private $dormir = null) {}

    public function provedor(): string
    {
        return 'anthropic';
    }

    public function modelo(): string
    {
        return $this->modelo;
    }

    public function gerarJSON(Pedido $p): array
    {
        $inicio = microtime(true);
        $system = [['type' => 'text', 'text' => $p->sistemaFixo]];
        if ($p->sistemaContexto) {
            $system[] = ['type' => 'text', 'text' => $p->sistemaContexto, 'cache_control' => ['type' => 'ephemeral']];
        }
        $corpo = [
            'model' => $this->modelo, 'max_tokens' => 16000, 'system' => $system,
            'messages' => [['role' => 'user', 'content' => $p->imagens
                ? [...array_map(fn ($i) => ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $i['tipo'], 'data' => $i['base64']]], $p->imagens), ['type' => 'text', 'text' => $p->usuario]]
                : $p->usuario]],
            'output_config' => ['format' => ['type' => 'json_schema', 'schema' => Esquema::paraProvedor($p->esquema)], 'effort' => $p->esforco],
        ];
        $r = Espera::em429(function () use ($corpo) {
            $resp = Http::withHeaders(['x-api-key' => $this->apiKey, 'anthropic-version' => '2023-06-01'])
                ->acceptJson()->timeout(300)->post('https://api.anthropic.com/v1/messages', $corpo);
            if ($resp->failed()) {
                throw new ErroHttp($resp->status(), "{$resp->status()} ".mb_substr((string) ($resp->json('error.message') ?? $resp->body()), 0, 300), $resp->header('retry-after') ?: null);
            }

            return $resp->json();
        }, $this->dormir);
        if (($r['stop_reason'] ?? null) === 'refusal') {
            throw new ErroResposta('A IA recusou o pedido (refusal).');
        }
        $texto = implode('', array_map(fn ($b) => $b['type'] === 'text' ? $b['text'] : '', $r['content'] ?? []));
        $dados = Esquema::validar($p->esquema, Esquema::extrairJson($texto));
        $u = $r['usage'] ?? [];
        $uso = Uso::novo('anthropic', $this->modelo, $p->tipo, (int) ($u['input_tokens'] ?? 0), (int) ($u['output_tokens'] ?? 0),
            (int) ($u['cache_read_input_tokens'] ?? 0), (int) ($u['cache_creation_input_tokens'] ?? 0), 0, (int) ((microtime(true) - $inicio) * 1000));
        $uso['custoRealUsd'] = Precos::custo(Precos::carregar(), $this->modelo, $uso) ?? 0;

        return ['dados' => $dados, 'uso' => $uso];
    }
}
