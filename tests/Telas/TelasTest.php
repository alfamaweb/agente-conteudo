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
        $this->get("/p/{$p->slug}/empresa")->assertOk()->assertSee('Vamos conhecer a sua empresa')->assertSee('Passo 1 de 3')->assertDontSee('Novo cliente')->assertDontSee('Resumo da empresa');

        $this->post("/p/{$p->slug}/empresa", ['nome' => 'Instituto'])->assertSessionHas('erro');
        $this->post("/p/{$p->slug}/empresa", self::PERFIL)->assertRedirect();
        $this->get("/p/{$p->slug}/empresa")->assertSee('Resumo da empresa')->assertSee('demonstração');
        $this->post("/p/{$p->slug}/resumo", ['resumo' => 'Resumo conferido.'])->assertRedirect("/p/{$p->slug}/perguntas");

        $this->get("/p/{$p->slug}/perguntas")->assertOk()->assertSee('formPerguntas', false);
        $this->postJson("/p/{$p->slug}/perguntas", ['fatos' => [], 'seguir' => true])->assertOk()->assertJson(['ir' => "/p/{$p->slug}/textos"]);

        $this->postJson("/p/{$p->slug}/gerar")->assertOk()->assertJson(['estado' => 'iniciada']);
        $this->getJson("/p/{$p->slug}/estado")->assertOk()->assertJson(['estado' => 'concluido']);
        $this->get("/p/{$p->slug}/textos")->assertOk()->assertSee('Seus textos estão prontos!')->assertSee('Partes da página')->assertSee('Continuar para aprovação');
        $this->get("/p/{$p->slug}/textos?pagina=home&parte=home.2")->assertOk()->assertSee('Escolher na biblioteca de ícones');

        $this->postJson("/p/{$p->slug}/aprovar", ['secao' => 'home.1', 'aprovar' => true])->assertOk();
        $this->get("/p/{$p->slug}/textos")->assertDontSee('Tudo aprovado!');
        foreach ($this->getJson("/p/{$p->slug}/estado")->json('secoes') as $s) {
            $this->postJson("/p/{$p->slug}/aprovar", ['secao' => $s['id'], 'aprovar' => true])->assertOk();
        }
        $this->get("/p/{$p->slug}/textos")->assertOk()->assertSee('Tudo aprovado!')->assertSee('Continuar para aprovar e usar');
        $this->get("/p/{$p->slug}/usar")->assertOk()->assertSee('Aprovar e usar')->assertSee('Pacote para o WordPress')->assertSee('Copiar todos os textos')->assertDontSee('Partes da página');
        $this->get("/p/{$p->slug}/empresa")->assertOk()->assertSee('Mudou algo importante');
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
        $this->withCookie(AcessoCliente::cookie($p->slug), $codigo)->get("/c/{$p->slug}/empresa")->assertRedirect("/c/{$p->slug}/usar");
        $this->withCookie(AcessoCliente::cookie($p->slug), $codigo)->get("/c/{$p->slug}/usar")->assertOk()->assertSee('Agora é com a nossa equipe')->assertDontSee('Enviar para a Alfama');
        $this->withCredentials()->withCookie(AcessoCliente::cookie($p->slug), $codigo)->postJson("/c/{$p->slug}/editar", ['ikey' => 'x', 'texto' => 'y'])->assertForbidden();
        $this->withCookie(AcessoCliente::cookie($p->slug), $codigo)->get("/c/{$p->slug}/baixar/textos.docx")->assertNotFound();

        Convite::gerar($p);
        $this->withCredentials()->withCookie(AcessoCliente::cookie($p->slug), $codigo)->postJson("/c/{$p->slug}/enviar")->assertForbidden();
    }

    public function test_tutorial_abre_sozinho_so_para_o_cliente(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $codigo = Convite::gerar($p);
        $this->withCookie(AcessoCliente::cookie($p->slug), $codigo)->get("/c/{$p->slug}/empresa")->assertOk()
            ->assertSee('data-tela="empresa" data-auto="1"', false)->assertSee('Como usar')->assertSee('Bem-vindo ao Gerador de Conteúdo');
        $this->equipe()->get("/p/{$p->slug}/empresa")->assertOk()->assertSee('data-auto="0"', false)->assertSee('Como usar');
        $this->get('/')->assertOk()->assertSee('data-tela="inicio" data-auto="1"', false)->assertSee('Como usar')->assertSee('Ver o tutorial');
    }

    public function test_link_do_cliente_vence_e_uso_da_ia_tem_limite(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $codigo = Convite::gerar($p);
        $cookie = AcessoCliente::cookie($p->slug);
        config(['agente.limite_ia_cliente.por_minuto' => 2]);
        for ($i = 0; $i < 2; $i++) {
            $this->withCredentials()->withCookie($cookie, $codigo)->postJson("/c/{$p->slug}/ajustar", ['ikey' => 'x', 'pedido' => 'x'])->assertStatus(422);
        }
        $this->withCredentials()->withCookie($cookie, $codigo)->postJson("/c/{$p->slug}/ajustar", ['ikey' => 'x', 'pedido' => 'x'])
            ->assertStatus(429)->assertJsonPath('erro', fn ($m) => str_contains($m, 'limite de pedidos'));

        $this->travel(config('agente.validade_link_dias') + 1)->days();
        $this->withCookie($cookie, $codigo)->get("/c/{$p->slug}/empresa")->assertForbidden()->assertSee('Este link venceu');
        $this->get("/c/{$p->slug}/entrar?codigo={$codigo}")->assertForbidden();
        $this->assertTrue(Convite::vencido($p->fresh()));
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

    public function test_uso_da_ia_aparece_no_painel_e_orcamento_pausa_a_ia(): void
    {
        \App\Servidor\Consumo::para(null);
        \App\Servidor\Consumo::registrar(\App\Motor\IA\Uso::novo('openai-compat', 'gemini-teste', 'secao', 1200, 300));
        \App\Servidor\Consumo::registrar(\App\Motor\IA\Uso::novo('openai-compat', 'gemini-teste', 'secao'));

        $this->assertSame(1500, \App\Servidor\Consumo::tokensDoMes());
        $this->equipe()->get('/uso')->assertOk()->assertSee('1.500')->assertSee('Sem cliente');
        $this->assertNull(\App\Servidor\Consumo::bloqueio());

        config(['agente.orcamento.tokens_mes' => 1000]);
        $this->assertStringContainsString('orçamento', \App\Servidor\Consumo::bloqueio());
        $this->get('/')->assertOk()->assertSee('O orçamento do mês acabou');
    }

    public function test_cliente_tem_limite_de_novas_versoes_por_campo_e_equipe_libera_mais(): void
    {
        $p = Projeto::criar('IEL', file_get_contents(Mapas::IEL));
        $codigo = Convite::gerar($p);
        $cookie = AcessoCliente::cookie($p->slug);
        config(['agente.limite_versoes_por_campo' => 2]);

        \App\Servidor\Versoes::gastar($p, 'home.1.1.1');
        \App\Servidor\Versoes::gastar($p, 'home.1.1.1');
        $this->assertSame(['usadas' => 2, 'total' => 2, 'restantes' => 0], \App\Servidor\Versoes::deCampo($p, 'home.1.1.1'));
        $this->withCredentials()->withCookie($cookie, $codigo)->postJson("/c/{$p->slug}/ajustar", ['ikey' => 'home.1.1.1', 'pedido' => 'mais_curto'])
            ->assertStatus(422)->assertJsonPath('erro', fn ($m) => str_contains($m, 'novas versões'));

        $this->equipe()->postJson("/p/{$p->slug}/versoes/liberar", ['ikey' => 'home.1.1.1'])->assertOk();
        $this->assertSame(['usadas' => 2, 'total' => 4, 'restantes' => 2], \App\Servidor\Versoes::deCampo($p, 'home.1.1.1'));
        $this->assertSame(2, \App\Servidor\Versoes::deCampo($p, 'home.1.2.1')['restantes']);
    }
}
