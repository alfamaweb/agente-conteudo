<?php

namespace Tests\Telas;

use App\Models\User;
use App\Servidor\Consumo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RenovacaoTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_diz_quando_cada_limite_renova_no_horario_de_brasilia(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 15:00', 'UTC'));
        config(['agente.ia.provedor' => 'openai-compat', 'agente.ia.base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai/']);
        $r = Consumo::renovacoes();

        $this->assertSame('amanhã às 5h', Consumo::quando($r['provedor']));
        $this->assertSame('amanhã às 0h', Consumo::quando($r['dia']));
        $this->assertSame('em 31/12 às 21h', Consumo::quando($r['mes']));
        $this->assertStringContainsString('Volta a funcionar amanhã às 5h', Consumo::mensagemCota());
    }

    public function test_cliente_ve_pausa_com_hora_e_equipe_ve_como_renovar(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 15:00', 'UTC'));
        config(['agente.orcamento' => ['tokens_mes' => 0, 'pedidos_dia' => 1]]);
        \App\Models\ConsumoIA::create(['origem' => 'equipe', 'chave' => 'alfama', 'provedor' => 'x', 'modelo' => 'x', 'tipo' => 'x', 'entrada' => 1, 'saida' => 1, 'cache_leitura' => 0, 'cache_escrita' => 0, 'custo_usd' => 0, 'ms' => 1, 'criado_em' => now()]);

        Consumo::para(null, 'cliente');
        $this->assertStringContainsString('volta a funcionar amanhã às 0h', Consumo::bloqueio());
        Consumo::para(null, 'equipe');
        $this->assertStringContainsString('Renova amanhã às 0h', Consumo::bloqueio());

        $this->actingAs(User::factory()->create())->get('/uso')->assertOk()->assertSee('Quando renova')->assertSee('Pedidos do dia')->assertSee('amanhã às 0h');
    }
}
