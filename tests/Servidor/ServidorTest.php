<?php

namespace Tests\Servidor;

use App\Motor\IA\Demo;
use App\Motor\Mapa\ErroPacote;
use App\Servidor\Convite;
use App\Servidor\Edicoes;
use App\Servidor\Fluxo;
use App\Servidor\Geracao;
use App\Servidor\Imagens;
use App\Servidor\Mapas as MapasPasta;
use App\Models\Projeto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Ajuda\Mapas;
use Tests\TestCase;

class ServidorTest extends TestCase
{
    use RefreshDatabase;

    private string $raiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = sys_get_temp_dir().'/projetos-'.bin2hex(random_bytes(4));
        config(['agente.projetos' => $this->raiz]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->raiz);
        parent::tearDown();
    }

    private function iel(string $nome = 'IEL'): Projeto
    {
        return Projeto::criar($nome, file_get_contents(Mapas::IEL));
    }

    public function test_cria_abre_e_lista_projetos(): void
    {
        $p = $this->iel('Instituto Ação!');
        $this->assertSame('instituto-acao', $p->slug);
        $this->assertSame('instituto-acao-2', $this->iel('Instituto Ação!')->slug);
        $this->assertNotEmpty($p->schema()['pages']);
        $this->assertFileExists("{$p->dir}/pacote.zip");
        $this->assertNotEmpty(glob("{$p->dir}/capturas/*.jpg"));
        $this->assertSame('empresa', Projeto::abrir('instituto-acao')->etapa);
        $this->assertNull(Projeto::abrir('../fora'));
        $this->assertCount(2, Projeto::listar());
        $p->definirEtapa('textos');
        $this->assertSame('textos', Projeto::abrir($p->slug)->etapa);
        $this->assertNull($p->caminhoCaptura('../pacote'));
        $p->delete();
        $this->assertDirectoryDoesNotExist($p->dir);
    }

    public function test_zip_invalido_nao_deixa_lixo(): void
    {
        try {
            Projeto::criar('Ruim', 'não é zip');
            $this->fail('devia recusar');
        } catch (ErroPacote) {
            $this->assertSame([], Projeto::listar());
            $this->assertDirectoryDoesNotExist($this->raiz.'/ruim');
        }
    }

    public function test_pasta_de_mapas_cria_um_projeto_por_conteudo(): void
    {
        $pasta = $this->raiz.'-mapas';
        File::ensureDirectoryExists($pasta);
        copy(Mapas::IEL, "{$pasta}/pacote-iel.zip");
        file_put_contents("{$pasta}/quebrado.zip", 'x');
        $r = MapasPasta::sincronizar($pasta);
        $this->assertCount(1, $r['criados']);
        $this->assertSame('quebrado.zip', $r['erros'][0]['arquivo']);
        $this->assertCount(0, MapasPasta::sincronizar($pasta)['criados']);
        File::deleteDirectory($pasta);
    }

    public function test_convite_guarda_so_o_hash_e_o_novo_derruba_o_antigo(): void
    {
        $p = $this->iel();
        $this->assertFalse(Convite::existe($p));
        $a = Convite::gerar($p);
        $this->assertGreaterThanOrEqual(32, strlen($a));
        $this->assertTrue(Convite::valido($p, $a));
        $this->assertNotSame($a, $p->fresh()->convite_hash);
        $this->assertFalse(Convite::valido($p, 'errado'));
        $this->assertFalse(Convite::valido($p, null));
        Convite::gerar($p);
        $this->assertFalse(Convite::valido($p, $a));
        Convite::registrarEnvio($p);
        $this->assertFalse(Convite::envio($p)['visto']);
        Convite::marcarVisto($p);
        $this->assertTrue(Convite::envio($p)['visto']);
    }

    public function test_imagens(): void
    {
        $p = $this->iel();
        $png = "\x89PNG\r\n\x1A\n".str_repeat("\0", 20);
        $jpg = "\xFF\xD8\xFF\xE0".str_repeat("\0", 20);
        Imagens::salvar($p, 'home.1.1.1', 'desktop', 'a.png', $png);
        $nova = Imagens::salvar($p, 'home.1.1.1', 'desktop', 'a.jpg', $jpg);
        $this->assertSame('home.1.1.1.jpg', $nova['arquivo']);
        $this->assertNull(Imagens::arquivo($p, 'home.1.1.1.png'));
        Imagens::salvar($p, 'home.1.1.1', 'celular', 'b.png', $png);
        $this->assertEqualsCanonicalizing(['home.1.1.1', 'home.1.1.1.m'], array_keys(Imagens::lista($p)));
        $zip = Imagens::zip($p, fn () => 'Foto de fundo');
        $tmp = tempnam(sys_get_temp_dir(), 'z');
        file_put_contents($tmp, $zip);
        $z = new \ZipArchive;
        $z->open($tmp);
        $this->assertNotFalse($z->locateName('home.1.1.1 - Foto de fundo (celular).png'));
        $z->close();
        Imagens::remover($p, 'home.1.1.1', 'celular');
        $this->assertSame(['home.1.1.1'], array_keys(Imagens::lista($p)));
        $this->assertNull(Imagens::arquivo($p, '../projeto.json'));
        foreach ([['x.png', 'não é imagem', 'Formato'], ['x.png', '', 'vazio']] as [$n, $b, $msg]) {
            try {
                Imagens::salvar($p, 'home.1.1.1', 'desktop', $n, $b);
                $this->fail('devia recusar');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }
        $this->expectExceptionMessage('inválido');
        Imagens::salvar($p, '../../fora', 'desktop', 'x.png', $png);
    }

    public function test_respostas_validas_ficam_e_refazer_nao_apaga(): void
    {
        $p = $this->iel();
        $ia = new Demo;
        Fluxo::salvarPerfil($p, ['nome' => 'I', 'ramo' => 'Escolas', 'regiao' => 'A', 'sobre' => 'S', 'oQueFaz' => 'C', 'publico' => 'J', 'diferencial' => 'P', 'tom' => 'T', 'objetivo' => 'O']);
        $q = Fluxo::perguntas($p, $ia);
        $repetivel = null;
        foreach (Fluxo::campos($p, $ia) as $c) {
            if (\App\Motor\Mapa\Chaves::qtyInfo($c['campo']['q'] ?? null)['flex'] && collect($q['perguntas'])->contains(fn ($x) => in_array($c['fkey'], $x['fkeys'], true))) {
                $repetivel = $c;
                break;
            }
        }
        $this->assertNotNull($repetivel, 'o mapa do IEL tem campo repetível perguntado');
        $fk = $repetivel['fkey'];
        $sufixo = $repetivel['destinoFato'] ? '.u' : '';
        $base = Fluxo::salvarRespostas($p, [
            'contexto' => [], 'enviarDepois' => ['inventado.1.1'], 'paginasPuladas' => ['nao-existe'],
            'quantidades' => [$fk => 2, 'inventado.1.1' => 9],
            'fatos' => ["{$fk}.1{$sufixo}" => 'um', "{$fk}.2{$sufixo}" => 'dois', "{$fk}.3{$sufixo}" => 'fora da quantidade', 'inventado.1.1.1' => 'x'],
        ]);
        $this->assertSame(2, $base['quantidades'][$fk]);
        $this->assertSame('dois', $base['fatos']["{$fk}.2{$sufixo}"]);
        $this->assertArrayNotHasKey("{$fk}.3{$sufixo}", $base['fatos']);
        $this->assertArrayNotHasKey('inventado.1.1.1', $base['fatos']);
        $this->assertArrayNotHasKey('inventado.1.1', $base['quantidades']);
        $this->assertNotContains('inventado.1.1', $base['enviarDepois']);
        $this->assertSame([], $base['paginasPuladas']);

        Fluxo::salvarRespostas($p, ['contexto' => [], 'enviarDepois' => [], 'paginasPuladas' => [], 'quantidades' => [$fk => 1], 'fatos' => []]);
        $this->assertArrayNotHasKey("{$fk}.2{$sufixo}", Fluxo::base($p)['fatos'], 'diminuir a quantidade tira os itens a mais');

        Fluxo::salvarRespostas($p, ['contexto' => [], 'enviarDepois' => [], 'paginasPuladas' => ['home'], 'quantidades' => [$fk => 2], 'fatos' => ["{$fk}.2{$sufixo}" => 'dois']]);
        Fluxo::perguntas($p, $ia, true);
        $depois = Fluxo::base($p);
        $this->assertSame('um', $depois['fatos']["{$fk}.1{$sufixo}"]);
        $this->assertSame('dois', $depois['fatos']["{$fk}.2{$sufixo}"]);
        $this->assertSame(2, $depois['quantidades'][$fk]);
        $this->assertSame(['home'], $depois['paginasPuladas']);
    }

    public function test_avisa_quando_a_fila_nao_esta_rodando(): void
    {
        $p = $this->iel();
        \App\Models\Geracao::updateOrCreate(['projeto_id' => $p->id], ['estado' => 'na_fila', 'batimento' => now()->subMinutes(3)]);
        $e = Geracao::estado($p);
        $this->assertSame('fila_parada', $e['estado']);
        $this->assertStringContainsString('Gerar o conteúdo de novo', $e['mensagem']);
        $this->assertTrue($e['reiniciar']);
        \App\Models\Geracao::updateOrCreate(['projeto_id' => $p->id], ['estado' => 'na_fila', 'batimento' => now()]);
        $this->assertSame('ja_rodando', Geracao::iniciar($p));
    }

    public function test_trabalho_esperando_na_fila_comeca_sozinho_sem_clicar_de_novo(): void
    {
        config(['queue.default' => 'database']);
        $p = $this->iel();
        Geracao::iniciar($p);
        $this->travel(1)->minutes();
        $this->assertSame('na_fila', Geracao::estado($p)['estado']);
        $this->travel(2)->minutes();
        $e = Geracao::estado($p);
        $this->assertSame('fila_parada', $e['estado']);
        $this->assertFalse($e['reiniciar']);
        $this->assertStringContainsString('começa sozinha', $e['mensagem']);
    }

    public function test_fluxo_completo_com_demo(): void
    {
        $p = $this->iel();
        $ia = new Demo;
        Fluxo::salvarPerfil($p, ['nome' => 'Instituto', 'ramo' => 'Educação', 'regiao' => 'Aracaju', 'sobre' => 'Formamos.', 'oQueFaz' => 'Cursos', 'publico' => 'Jovens', 'diferencial' => 'Perto', 'tom' => 'Próximo', 'objetivo' => 'Contatos', 'extra' => 'ignorado']);
        $this->assertArrayNotHasKey('extra', Fluxo::perfil($p));
        $this->assertStringContainsString('demonstração', Fluxo::resumo($p, $ia));
        $q = Fluxo::perguntas($p, $ia);
        $this->assertNotEmpty($q['perguntas']);
        $primeira = collect($q['perguntas'])->firstWhere('camada', 3);
        $base = Fluxo::salvarRespostas($p, ['contexto' => [], 'fatos' => [], 'enviarDepois' => $primeira['fkeys'], 'quantidades' => [], 'paginasPuladas' => []]);
        $this->assertContains($primeira['fkeys'][0], $base['enviarDepois']);

        Geracao::rodar($p, fn () => $ia);
        $this->assertSame('concluido', Geracao::estado($p)['estado']);
        $this->assertNotEmpty(Geracao::resultados($p));

        $vista = Fluxo::vistaTextos($p, $ia);
        $campo = collect($vista['paginas'])->flatMap(fn ($pg) => collect($pg['secoes'])->flatMap(fn ($s) => $s['campos']))->first(fn ($c) => $c['editavel'] && $c['k'] === 'T');
        $e = Fluxo::editar($p, $ia, $campo['ikey'], str_repeat('a', 2), null);
        $this->assertSame('revisar', $e['situacao']['tipo']);
        $this->assertSame('aa', collect(Fluxo::resultadosComEdicoes($p))->flatMap(fn ($r) => $r['campos'])->firstWhere('ikey', $campo['ikey'])['texto']);
        Fluxo::ajustar($p, $campo['ikey'], 'mais_simples', $ia);
        $this->assertSame('ajuste', Edicoes::ler($p)[$campo['ikey']]['origem']);
        Edicoes::descartar($p, $campo['ikey']);
        $this->assertArrayNotHasKey($campo['ikey'], Edicoes::ler($p));

        Edicoes::aprovar($p, 'home.1');
        Edicoes::aprovar($p, 'home.1');
        $this->assertSame(['home.1'], Edicoes::aprovacoes($p));

        $campoImagem = collect($vista['paginas'])->flatMap(fn ($pg) => collect($pg['secoes'])->flatMap(fn ($s) => $s['campos']))->first(fn ($c) => $c['k'] === 'I');
        Imagens::salvar($p, $campoImagem['ikey'], 'desktop', 'foto.png', "\x89PNG\r\n\x1A\n".str_repeat("\0", 20));
        $x = Fluxo::exportacao($p, $ia);
        $linha = collect(json_decode($x['json'], true)['linhas'])->firstWhere('chave', $campoImagem['ikey']);
        $this->assertSame("{$campoImagem['ikey']} - {$campoImagem['nome']}.png", $linha['arquivo_computador']);
        $this->assertSame('ok', $linha['situacao']);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $x['csv']);
        $this->assertStringContainsString('# Relatório da geração', $x['relatorio']);
        $this->assertStringStartsWith('PK', ($x['docx'])());

        $wp = tempnam(sys_get_temp_dir(), 'wp');
        file_put_contents($wp, ($x['wordpress'])());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($wp) === true);
        $j = json_decode($zip->getFromName('respostas.json'), true);
        $chave = $campoImagem['ikey'].'|c';
        $this->assertSame('agente-de-conteudo', $j['origem']);
        $this->assertNotEmpty($j['respostas']['v']);
        $this->assertSame('foto.png', $j['arquivos'][$chave]['nome']);
        $this->assertNotFalse($zip->getFromName($j['arquivos'][$chave]['caminho']));
        $this->assertNotFalse($zip->getFromName('respostas.csv'));
        $zip->close();
        @unlink($wp);
    }

    public function test_foto_e_nome_de_cada_item_tem_a_mesma_quantidade(): void
    {
        $q = '1 por linha de produto (o layout mostra 4)';
        $schema = ['pages' => [['id' => 'home', 'secoes' => [['nome' => 'Linhas', 'campos' => [
            ['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 10, 'max' => 20],
            ['k' => 'I', 'n' => 'Foto de cada linha', 'q' => $q],
            ['k' => 'T', 'n' => 'Nome de cada linha', 'q' => $q, 'min' => 10, 'max' => 20],
        ]]]]]];

        $this->assertSame(['home.1.3' => 4, 'home.1.2' => 4], Fluxo::ligarQuantidades($schema, ['home.1.3' => 4]));
        $this->assertSame([], Fluxo::ligarQuantidades($schema, []));
    }

    public function test_botao_pode_levar_a_pagina_que_nao_esta_no_mapa(): void
    {
        $schema = ['pages' => [
            ['id' => 'home', 'nome' => 'Início', 'secoes' => [['nome' => 'Portfólio', 'campos' => [
                ['k' => 'B', 'n' => 'Botão', 'lk' => ['t' => 'int', 'd' => 'Empreendimentos']],
                ['k' => 'B', 'n' => 'WhatsApp', 'lk' => ['t' => 'ext', 'd' => 'link do WhatsApp']],
            ]]]],
            ['id' => 'global', 'nome' => 'Em todas as páginas', 'secoes' => []],
        ]];

        $this->assertSame(['Início', 'Empreendimentos'], \App\Motor\Mapa\Chaves::paginasDoSite($schema));
    }
}
