<?php

namespace Tests\Telas;

use App\Models\User;
use App\Motor\IA\Fabrica;
use App\Servidor\ConfigIA;
use App\Servidor\Consumo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConfiguracoesTest extends TestCase
{
    use RefreshDatabase;

    private const CHAVE = 'chave-nova-do-painel-1234567890abcd';

    protected function setUp(): void
    {
        parent::setUp();
        config(['agente.ia.provedor' => 'demo']);
    }

    private bool $iaOk = true;

    private function iaResponde(bool $ok = true): void
    {
        $this->iaOk = $ok;
        Http::fake(['generativelanguage.googleapis.com/*' => fn () => $this->iaOk
            ? Http::response(['choices' => [['message' => ['content' => '{"ok": true}']]], 'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 2]])
            : Http::response(['error' => ['message' => 'API key not valid']], 400)]);
    }

    public function test_tela_pede_login_e_mostra_o_que_vem_do_env(): void
    {
        $this->get('/configuracoes')->assertRedirect('/entrar');
        $this->actingAs(User::factory()->create())->get('/configuracoes')->assertOk()
            ->assertSee('Configurações da IA')->assertSee('Vindo do .env');
    }

    public function test_salvar_testa_a_chave_guarda_criptografada_e_passa_a_valer(): void
    {
        $u = User::factory()->create(['email' => 'thalitat@alfamaweb.com.br']);
        $this->actingAs($u);
        $corpo = ['opcao' => 'gemini', 'modelo' => 'gemini-flash-lite-latest', 'chave' => self::CHAVE, 'tokens_mes' => 2000000, 'pedidos_dia' => 300];

        $this->iaResponde(false);
        $this->postJson('/configuracoes', $corpo)->assertStatus(422)->assertJsonPath('erro', fn ($m) => str_contains($m, 'API key not valid'));
        $this->assertSame(0, DB::table('configuracoes')->count());

        $this->iaResponde();
        $this->postJson('/configuracoes/testar', $corpo)->assertOk();
        $this->postJson('/configuracoes', $corpo)->assertOk();

        $this->assertStringNotContainsString(self::CHAVE, (string) DB::table('configuracoes')->where('nome', 'chave')->value('valor'));
        $ia = ConfigIA::ia();
        $this->assertSame('openai-compat', $ia['provedor']);
        $this->assertSame(self::CHAVE, $ia['api_key']);
        $this->assertSame(['tokens_mes' => 2000000, 'pedidos_dia' => 300], ConfigIA::orcamento());
        $this->assertSame('openai-compat', Fabrica::provedorAtivo());

        $pagina = $this->get('/configuracoes')->assertOk()->assertSee('Definido nesta tela')->assertSee('…abcd')->assertSee('thalitat@alfamaweb.com.br');
        $pagina->assertDontSee(self::CHAVE);

        Consumo::para(null);
        Fabrica::doAmbiente()->gerarJSON(new \App\Motor\IA\Pedido('teste', 's', 'u', \App\Motor\IA\Esquema::obj(['ok' => \App\Motor\IA\Esquema::bool()])));
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer '.self::CHAVE));
    }

    public function test_chave_em_branco_mantem_a_atual_e_remover_volta_para_o_env(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'quem@alfamaweb.com.br']));
        $this->iaResponde();
        $this->postJson('/configuracoes', ['opcao' => 'gemini', 'modelo' => 'gemini-flash-lite-latest', 'chave' => self::CHAVE])->assertOk();
        $this->postJson('/configuracoes', ['opcao' => 'gemini', 'modelo' => 'gemini-flash-latest', 'chave' => '', 'tokens_mes' => 0])->assertOk();
        $this->assertSame(self::CHAVE, ConfigIA::ia()['api_key']);
        $this->assertSame('gemini-flash-latest', ConfigIA::ia()['modelo']);
        $this->assertSame('Gerador conectado (plano de teste)', Fabrica::aviso()['texto']);
        $this->postJson('/configuracoes', ['opcao' => 'gemini', 'modelo' => 'gemini-flash-latest', 'plano_pago' => true])->assertOk();
        $this->assertSame('Gerador conectado', Fabrica::aviso()['texto']);

        config(['agente.ia.api_key' => 'chave-do-env']);
        $this->get('/configuracoes')->assertSee('Salva por quem@alfamaweb.com.br')->assertSee('Sim, remover');
        $this->postJson('/configuracoes/chave/remover')->assertOk();
        $this->assertSame('chave-do-env', ConfigIA::ia()['api_key']);
        $this->assertSame('quem@alfamaweb.com.br', DB::table('configuracoes_registro')->orderByDesc('id')->value('por'));
        $this->get('/configuracoes')->assertSee('Chave removida')->assertDontSee('Salva por');
        $this->assertGreaterThanOrEqual(3, DB::table('configuracoes_registro')->count());
    }

    public function test_demo_nao_pede_chave_e_campo_errado_e_recusado(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/configuracoes', ['opcao' => 'demo'])->assertOk();
        $this->assertSame('demo', Fabrica::provedorAtivo());
        $this->postJson('/configuracoes', ['opcao' => 'outro', 'base_url' => 'https://servidor-qualquer.test/v1/', 'modelo' => 'x', 'chave' => self::CHAVE])
            ->assertStatus(422)->assertJsonPath('erro', 'Escolha um provedor da lista.');
        $this->postJson('/configuracoes', ['opcao' => 'qualquer'])->assertStatus(422);

        $this->iaResponde();
        $this->postJson('/configuracoes', ['opcao' => 'gemini', 'base_url' => 'https://servidor-qualquer.test/v1/', 'modelo' => 'gemini-flash-lite-latest', 'chave' => self::CHAVE])->assertOk();
        $this->assertSame(ConfigIA::GEMINI_URL, ConfigIA::ia()['base_url']);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'servidor-qualquer'));
    }
}
