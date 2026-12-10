<?php

namespace Tests\Telas;

use App\Models\ConsumoIA;
use App\Models\Projeto;
use App\Models\User;
use App\Motor\IA\Fabrica;
use App\Motor\IA\Pedido;
use App\Motor\IA\Uso;
use App\Servidor\Consumo;
use App\Servidor\PreparoPerguntas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Ajuda\Mapas;
use Tests\TestCase;

class AcessoEChaveTest extends TestCase
{
    use RefreshDatabase;

    private string $raiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = sys_get_temp_dir().'/acesso-'.bin2hex(random_bytes(4));
        config(['agente.projetos' => $this->raiz, 'agente.mapas' => $this->raiz.'-mapas', 'agente.ia.provedor' => 'demo']);
    }

    protected function tearDown(): void
    {
        Consumo::para(null);
        File::deleteDirectory($this->raiz);
        parent::tearDown();
    }

    private function comGoogle(array $usuario): void
    {
        config(['services.google' => ['client_id' => 'id-teste', 'client_secret' => 'segredo-teste', 'dominio' => 'alfamaweb.com.br']]);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token-teste']),
            'openidconnect.googleapis.com/*' => Http::response($usuario),
        ]);
    }

    private function voltarDoGoogle(): \Illuminate\Testing\TestResponse
    {
        $ida = $this->get('/entrar/google');
        parse_str(parse_url($ida->headers->get('Location'), PHP_URL_QUERY), $q);

        return $this->get('/entrar/google/retorno?code=codigo-teste&state='.$q['state']);
    }

    public function test_login_com_google_aceita_so_o_dominio_da_alfama(): void
    {
        $this->comGoogle(['sub' => 'g-1', 'email' => 'Thalitat@alfamaweb.com.br', 'email_verified' => true, 'hd' => 'alfamaweb.com.br', 'name' => 'Thalita']);
        $this->get('/entrar')->assertOk()->assertSee('Entrar com Google')->assertDontSee('Senha');
        $this->post('/entrar', ['email' => 'x@alfamaweb.com.br', 'senha' => 'qualquer'])->assertNotFound();
        $this->get('/entrar/google')->assertRedirectContains('accounts.google.com')->assertRedirectContains('hd=alfamaweb.com.br');

        $this->voltarDoGoogle()->assertRedirect('/');
        $u = User::where('email', 'thalitat@alfamaweb.com.br')->firstOrFail();
        $this->assertAuthenticatedAs($u);
        $this->assertSame('g-1', $u->google_id);
        $this->assertNull($u->password);
    }

    public function test_login_com_google_recusa_outro_dominio_e_estado_errado(): void
    {
        $this->comGoogle(['sub' => 'g-2', 'email' => 'alguem@gmail.com', 'email_verified' => true, 'name' => 'Alguém']);
        $this->voltarDoGoogle()->assertRedirect('/entrar')->assertSessionHas('erro', 'Entre com a sua conta @alfamaweb.com.br.');
        $this->assertGuest();

        $this->comGoogle(['sub' => 'g-3', 'email' => 'falso@alfamaweb.com.br', 'email_verified' => true]);
        $this->voltarDoGoogle()->assertRedirect('/entrar');
        $this->assertGuest();

        $this->get('/entrar/google');
        $this->get('/entrar/google/retorno?code=x&state=forjado')->assertRedirect('/entrar')->assertSessionHas('erro');
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_chave_do_cliente_fica_criptografada_e_substitui_a_da_alfama(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $chave = 'chave-do-cliente-'.str_repeat('a', 24);
        $this->actingAs(User::factory()->create());

        $this->postJson("/p/{$p->slug}/convite", ['chave' => 'curta'])->assertStatus(422);
        $this->postJson("/p/{$p->slug}/convite", ['chave' => $chave])->assertOk()->assertJson(['chavePropria' => true]);
        $this->assertSame($chave, $p->fresh()->chave_ia);
        $this->assertStringNotContainsString($chave, (string) DB::table('projetos')->where('id', $p->id)->value('chave_ia'));
        $this->assertArrayNotHasKey('chave_ia', $p->fresh()->toArray());

        config(['agente.ia' => ['provedor' => 'openai-compat', 'base_url' => 'https://ia.teste/v1/', 'api_key' => 'chave-da-alfama', 'modelo' => 'modelo-teste'] + config('agente.ia')]);
        Http::fake(['ia.teste/*' => Http::response(['error' => ['message' => 'pedido recusado']], 400)]);
        Consumo::para($p->fresh());
        try {
            Fabrica::doAmbiente()->gerarJSON(new Pedido('teste', 'sistema', 'usuario', ['type' => 'object']));
        } catch (\Throwable) {
        }
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', "Bearer {$chave}"));

        config(['agente.orcamento.tokens_mes' => 10]);
        Consumo::registrar(Uso::novo('openai-compat', 'modelo-teste', 'secao', 500, 500));
        $this->assertSame('cliente', ConsumoIA::first()->chave);
        $this->assertSame(0, Consumo::tokensDoMes());
        $this->assertNull(Consumo::bloqueio());

        $this->postJson("/p/{$p->slug}/chave", ['chave' => ''])->assertOk()->assertJson(['chavePropria' => false]);
        $this->assertNull($p->fresh()->chave_ia);
    }

    public function test_perguntas_sao_preparadas_na_fila_e_o_erro_tem_saida(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $this->actingAs(User::factory()->create());
        $this->post("/p/{$p->slug}/empresa", ['nome' => 'Instituto', 'ramo' => 'Escolas', 'regiao' => 'Aracaju', 'sobre' => 'Formamos.', 'oQueFaz' => 'Cursos', 'publico' => 'Jovens', 'diferencial' => 'Perto', 'tom' => 'Próximo e acolhedor', 'objetivo' => 'Só conhecer a empresa']);

        config(['agente.ia.provedor' => 'openai-compat', 'agente.ia.api_key' => null]);
        $this->get("/p/{$p->slug}/perguntas")->assertOk()->assertSee('Tentar de novo')->assertSee('LLM_');
        $this->getJson("/p/{$p->slug}/perguntas/estado")->assertOk()->assertJson(['estado' => 'erro']);

        config(['agente.ia.provedor' => 'demo']);
        $this->postJson("/p/{$p->slug}/perguntas/refazer")->assertOk();
        $this->getJson("/p/{$p->slug}/perguntas/estado")->assertJson(['estado' => 'pronto']);
        $this->get("/p/{$p->slug}/perguntas")->assertOk()->assertSee('formPerguntas', false)->assertDontSee('Tentar de novo');
    }

    public function test_avisa_quando_a_fila_das_perguntas_nao_esta_rodando(): void
    {
        config(['queue.default' => 'database']);
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $this->actingAs(User::factory()->create());
        PreparoPerguntas::iniciar($p);
        $this->getJson("/p/{$p->slug}/perguntas/estado")->assertJson(['estado' => 'preparando'])->assertJsonMissingPath('aviso');
        $this->travel(2)->minutes();
        $this->getJson("/p/{$p->slug}/perguntas/estado")->assertJson(['estado' => 'preparando', 'aviso' => PreparoPerguntas::AVISO_FILA]);
    }
}
