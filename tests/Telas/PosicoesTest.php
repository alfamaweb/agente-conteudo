<?php

namespace Tests\Telas;

use App\Models\Projeto;
use App\Models\User;
use App\Motor\IA\Falso;
use App\Motor\Layout\Posicoes as Localizar;
use App\Servidor\Posicoes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Ajuda\Mapas;
use Tests\TestCase;

class PosicoesTest extends TestCase
{
    use RefreshDatabase;

    private string $raiz;

    private const JPEG = "\xFF\xD8\xFF\xE0print";

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = sys_get_temp_dir().'/posicoes-'.bin2hex(random_bytes(4));
        config(['agente.projetos' => $this->raiz, 'agente.mapas' => $this->raiz.'-mapas', 'agente.ia.provedor' => 'demo']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->raiz);
        parent::tearDown();
    }

    public function test_converte_caixas_do_recorte_para_a_pagina(): void
    {
        $dados = ['campos' => [
            ['fkey' => 'home.1.2', 'itens' => [['box_2d' => [100, 50, 200, 550], 'lido' => '', 'linhas' => 2, 'alinhamento' => 'centro', 'negrito' => true]]],
            ['fkey' => 'outro.1.1', 'itens' => [['box_2d' => [0, 0, 10, 10], 'lido' => '', 'linhas' => 1, 'alinhamento' => 'esquerda', 'negrito' => false]]],
            ['fkey' => 'home.1.3', 'itens' => [['box_2d' => [500, 10, 501, 900], 'lido' => '', 'linhas' => 1, 'alinhamento' => 'esquerda', 'negrito' => false]]],
        ]];
        $pos = Localizar::converter($dados, ['home.1.2', 'home.1.3'], 1600, 142, 744);

        $this->assertSame(['home.1.2'], array_keys($pos));
        $p = $pos['home.1.2'][0];
        $this->assertEquals([80.0, 216.4, 800.0, 74.4, 31.0, 700, 'center'], [$p['x'], $p['y'], $p['w'], $p['h'], $p['fs'], $p['peso'], $p['alinhar']]);
    }

    public function test_acha_as_posicoes_uma_vez_por_secao(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $campos = Posicoes::semPosicao($p, 'home.1');
        $this->assertNotEmpty($campos);
        $this->assertTrue(Posicoes::precisa($p, 'home.1'));

        $ia = new Falso(['posicoes' => [['campos' => [['fkey' => $campos[0]['fkey'], 'itens' => [['box_2d' => [100, 100, 150, 400], 'lido' => '', 'linhas' => 1, 'alinhamento' => 'esquerda', 'negrito' => false]]]]]]]);
        $achadas = Posicoes::localizar($p, $ia, 'home.1', self::JPEG);
        $this->assertCount(1, $achadas[$campos[0]['fkey']]);
        $this->assertStringContainsString($campos[0]['exemplo'], $ia->chamadas[0]['usuario']);

        $this->assertEquals($achadas, Posicoes::localizar($p, $ia, 'home.1', self::JPEG));
        $this->assertCount(1, $ia->chamadas);
        $this->assertFalse(Posicoes::precisa($p, 'home.1'));
    }

    public function test_rota_recusa_print_invalido_e_guarda_secao_sem_resultado(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $this->actingAs(User::factory()->create());
        $this->postJson("/p/{$p->slug}/posicoes", ['secao' => 'home.1', 'imagem' => base64_encode('nada')])->assertStatus(422);
        $this->postJson("/p/{$p->slug}/posicoes", ['secao' => 'nao.9', 'imagem' => 'data:image/jpeg;base64,'.base64_encode(self::JPEG)])->assertStatus(422);
        $this->postJson("/p/{$p->slug}/posicoes", ['secao' => 'home.1', 'imagem' => 'data:image/jpeg;base64,'.base64_encode(self::JPEG)])->assertOk()->assertJson(['posicoes' => []]);
        $this->assertArrayHasKey('home.1', Posicoes::ler($p));
    }
}
