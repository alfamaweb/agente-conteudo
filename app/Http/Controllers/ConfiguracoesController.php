<?php

namespace App\Http\Controllers;

use App\Servidor\ConfigIA;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tela "Configurações da IA": provedor, modelo, chave e orçamento, sem mexer no .env. */
class ConfiguracoesController
{
    public function index()
    {
        return view('configuracoes', ['c' => ConfigIA::vista()]);
    }

    private function valores(Request $r): array
    {
        return ConfigIA::deOpcao((string) $r->input('opcao'), trim((string) $r->input('base_url')) ?: null, trim((string) $r->input('modelo')) ?: null);
    }

    private function json(callable $fn): JsonResponse
    {
        try {
            return response()->json(['ok' => true] + ($fn() ?? []));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['erro' => $e->getMessage()], 422);
        }
    }

    public function testar(Request $r)
    {
        return $this->json(function () use ($r) {
            $v = $this->valores($r);
            $chave = trim((string) $r->input('chave'));
            ConfigIA::testar($v + ['chave' => $chave !== '' ? $chave : (ConfigIA::salvas()['chave'] ?? null)]);

            return ['mensagem' => 'Gerador conectado. Pode salvar.'];
        });
    }

    public function salvar(Request $r)
    {
        return $this->json(function () use ($r) {
            $novo = $this->valores($r) + [
                'tokens_mes' => (int) $r->input('tokens_mes', 0),
                'pedidos_dia' => (int) $r->input('pedidos_dia', 0),
                'plano_pago' => $r->boolean('plano_pago'),
            ];
            $mudancas = ConfigIA::salvar($novo, $r->input('chave'), $r->user()?->email);

            return ['mensagem' => $mudancas ? 'Configurações salvas.' : 'Nada mudou.'];
        });
    }

    public function removerChave(Request $r)
    {
        return $this->json(function () use ($r) {
            ConfigIA::removerChave($r->user()?->email);

            return [];
        });
    }
}
