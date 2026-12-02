<?php

namespace Tests\Telas;

use App\Http\Middleware\AcessoCliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Servidor\Convite;
use App\Models\Projeto;
use Illuminate\Support\Facades\File;
use Tests\Ajuda\Mapas;
use Tests\TestCase;

class TelasTest extends TestCase
{
    use RefreshDatabase;

    private string $raiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = sys_get_temp_dir().'/telas-'.bin2hex(random_bytes(4));
        config(['agente.projetos' => $this->raiz, 'agente.mapas' => $this->raiz.'-mapas', 'agente.ia.provedor' => 'demo']);
        $this->withoutVite();
    }

    private function equipe(): static
    {
        return $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->raiz);
        parent::tearDown();
    }

    private const PERFIL = ['nome' => 'Instituto', 'ramo' => 'Escolas', 'regiao' => 'Aracaju', 'sobre' => 'Formamos.', 'oQueFaz' => 'Cursos', 'publico' => 'Jovens', 'diferencial' => 'Perto', 'tom' => 'Próximo e acolhedor', 'objetivo' => 'Só conhecer a empresa'];

    public function test_fluxo_da_alfama_do_inicio_ao_word(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $this->equipe();
        $this->get('/')->assertOk()->assertSee('IEL')->assertSee('Falta a empresa');
        $this->get("/p/{$p->slug}/empresa")->assertOk()->assertSee('Vamos conhecer a empresa')->assertDontSee('Resumo da empresa');

        $this->post("/p/{$p->slug}/empresa", ['nome' => 'Instituto'])->assertSessionHas('erro');
        $this->post("/p/{$p->slug}/empresa", self::PERFIL)->assertRedirect();
        $this->get("/p/{$p->slug}/empresa")->assertSee('Resumo da empresa')->assertSee('demonstração');
        $this->post("/p/{$p->slug}/resumo", ['resumo' => 'Resumo conferido.'])->assertRedirect("/p/{$p->slug}/perguntas");

        $this->get("/p/{$p->slug}/perguntas")->assertOk()->assertSee('formPerguntas', false);
        $this->postJson("/p/{$p->slug}/perguntas", ['fatos' => [], 'seguir' => true])->assertOk()->assertJson(['ir' => "/p/{$p->slug}/textos"]);

        $this->postJson("/p/{$p->slug}/gerar")->assertOk()->assertJson(['estado' => 'iniciada']);
        $this->getJson("/p/{$p->slug}/estado")->assertOk()->assertJson(['estado' => 'concluido']);
        $this->get("/p/{$p->slug}/textos")->assertOk()->assertSee('Seus textos estão prontos!')->assertSee('Partes da página');

        $this->postJson("/p/{$p->slug}/aprovar", ['secao' => 'home.1', 'aprovar' => true])->assertOk();
        $this->postJson("/p/{$p->slug}/ajustar", ['ikey' => 'x', 'pedido' => 'invalido'])->assertStatus(422);
        $this->get("/p/{$p->slug}/baixar/textos.docx")->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->get("/p/{$p->slug}/baixar/imagens.zip")->assertNotFound();
        $this->get("/p/{$p->slug}/campos")->assertOk()->assertSee('Tipo dos campos');
    }

    public function test_cliente_so_entra_com_o_link_valido(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $this->get("/c/{$p->slug}/empresa")->assertForbidden()->assertSee('Link indisponível');
        $codigo = Convite::gerar($p);
        $this->get("/c/{$p->slug}/entrar?codigo=errado")->assertForbidden();
        $this->get("/c/{$p->slug}/entrar?codigo={$codigo}")->assertRedirect("/c/{$p->slug}/empresa")->assertCookie(AcessoCliente::cookie($p->slug));

        $this->withCookie(AcessoCliente::cookie($p->slug), $codigo)->get("/c/{$p->slug}/empresa")->assertOk()->assertDontSee('Novo cliente');
        $this->withCredentials()->withCookie(AcessoCliente::cookie($p->slug), $codigo)->postJson("/c/{$p->slug}/enviar")->assertOk();
        $this->assertFalse(Convite::envio($p->fresh())['visto']);
        $this->withCookie(AcessoCliente::cookie($p->slug), $codigo)->get("/c/{$p->slug}/baixar/textos.docx")->assertNotFound();

        Convite::gerar($p);
        $this->withCredentials()->withCookie(AcessoCliente::cookie($p->slug), $codigo)->postJson("/c/{$p->slug}/enviar")->assertForbidden();
    }

    public function test_area_da_alfama_pede_login(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        foreach (['/', "/p/{$p->slug}/empresa", "/p/{$p->slug}/textos", "/p/{$p->slug}/baixar/textos.docx", "/p/{$p->slug}/captura/home"] as $url) {
            $this->get($url)->assertRedirect('/entrar');
        }
        $this->postJson("/p/{$p->slug}/convite")->assertUnauthorized();

        $this->get("/p/{$p->slug}/textos");
        $u = User::factory()->create(['email' => 'equipe@alfama.test', 'password' => 'senha-segura']);
        $this->post('/entrar', ['email' => 'equipe@alfama.test', 'senha' => 'errada'])->assertSessionHas('erro');
        $this->assertGuest();
        $this->post('/entrar', ['email' => 'equipe@alfama.test', 'senha' => 'senha-segura'])->assertRedirect("/p/{$p->slug}/textos");
        $this->assertAuthenticatedAs($u);
        $this->get('/')->assertOk()->assertSee($u->name);
        $this->post('/sair')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_novo_cliente_pela_tela(): void
    {
        $this->equipe();
        $zip = \Illuminate\Http\UploadedFile::fake()->createWithContent('pacote.zip', file_get_contents(Mapas::IEL));
        $this->post('/projetos', ['nome' => 'Cliente Novo', 'arquivo' => $zip])->assertRedirect('/p/cliente-novo/empresa');
        $ruim = \Illuminate\Http\UploadedFile::fake()->createWithContent('pacote.zip', 'x');
        $this->post('/projetos', ['nome' => 'Ruim', 'arquivo' => $ruim])->assertSessionHas('erroNovo');
    }
}
