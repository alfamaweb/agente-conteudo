<?php

namespace Tests\Motor;

use App\Motor\Gerar\Secao;
use App\Motor\Gerar\Seo;
use App\Motor\IA\Demo;
use App\Motor\IA\Falso;
use App\Motor\Mapa\Chaves;
use Tests\TestCase;

class SeoTest extends TestCase
{
    private static function schema(): array
    {
        return ['slug' => 't', 'site' => 'Site', 'config' => [], 'pages' => [
            ['id' => 'global', 'nome' => 'Partes comuns', 'secoes' => [['nome' => 'Rodapé', 'campos' => [['k' => 'T', 'n' => 'Frase', 'q' => '1', 'min' => 5, 'max' => 60, 'ex' => 'x']]]]],
            ['id' => 'home', 'nome' => 'Home', 'secoes' => [
                ['nome' => 'Banner', 'campos' => [
                    ['k' => 'T', 'n' => 'Selo', 'q' => '1', 'min' => 3, 'max' => 15, 'ex' => 'Novo'],
                    ['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 10, 'max' => 70, 'ex' => 'Um título de exemplo'],
                    ['k' => 'T', 'n' => 'Texto', 'q' => '1', 'min' => 20, 'max' => 160, 'ex' => 'Um texto de exemplo'],
                ]],
            ]],
            ['id' => 'contato', 'nome' => 'Contato', 'secoes' => [['nome' => 'Topo', 'campos' => [['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 5, 'max' => 40, 'ex' => 'x']]]]],
        ]];
    }

    private static function ctx(array $palavras = ['home' => 'arquiteto em aracaju']): array
    {
        $campos = array_map(fn ($c) => $c + ['classificacao' => 'redacao', 'destinoFato' => false, 'origem' => 'regra'], Chaves::listarCampos(self::schema()));

        return ['schema' => self::schema(), 'campos' => $campos, 'jaEscrito' => [], 'base' => [
            'perfil' => ['nome' => 'Estúdio Exemplo', 'ramo' => 'Arquitetura', 'regiao' => 'Aracaju/SE', 'sobre' => 'Projetos residenciais.', 'oQueFaz' => 'Projetos', 'publico' => 'Famílias', 'diferencial' => 'Visualização em 3D', 'tom' => 'Sofisticado', 'objetivo' => 'Pedir orçamento'],
            'contexto' => [], 'fatos' => [], 'enviarDepois' => [], 'quantidades' => [], 'paginasPuladas' => [], 'palavrasChave' => $palavras,
        ]];
    }

    private static function resposta(string $titulo): array
    {
        return ['campos' => [
            ['chave' => 'home.1.1.1', 'texto' => 'Exclusivo', 'porque' => 'Curto.'],
            ['chave' => 'home.1.2.1', 'texto' => $titulo, 'porque' => 'Usa a busca.'],
            ['chave' => 'home.1.3.1', 'texto' => 'Projetos residenciais com visualização em 3D antes da obra.', 'porque' => 'Diferencial.'],
        ], 'sugestoesImagem' => []];
    }

    public function test_contem_aceita_variacoes_e_acentos(): void
    {
        $this->assertTrue(Seo::contem('Arquitetura de alto padrão em Aracaju', 'arquiteto em aracaju'));
        $this->assertTrue(Seo::contem('Clínica de fisioterapia em Boituva', 'clinica fisioterapia boituva'));
        $this->assertFalse(Seo::contem('Projetos para quem valoriza cada espaço', 'arquiteto em aracaju'));
    }

    public function test_alvo_e_o_primeiro_titulo_com_espaco_e_ignora_partes_comuns(): void
    {
        $this->assertSame('home.1.2.1', Seo::alvo(self::ctx(), 'home'));
        $this->assertNull(Seo::alvo(self::ctx(), 'contato'));
        $this->assertSame(['home', 'contato'], array_column(Seo::paginas(self::schema()), 'id'));
        $this->assertSame(['home' => 'arquiteto em aracaju'], Seo::limpar(['home' => '  arquiteto   em aracaju ', 'global' => 'x', 'contato' => ''], self::schema()));
    }

    public function test_pede_a_busca_no_titulo_e_corrige_quando_falta(): void
    {
        $ia = new Falso([
            'secao' => [self::resposta('Projetos para quem valoriza cada espaço')],
            'corrigir' => [['campos' => [['chave' => 'home.1.2.1', 'texto' => 'Arquiteto em Aracaju para quem valoriza cada espaço']]]],
        ]);
        $r = Secao::gerar(self::ctx(), 'home.1', $ia);
        $this->assertStringContainsString('"arquiteto em aracaju"', $ia->chamadas[0]['usuario']);
        $this->assertStringContainsString('campo chave home.1.2.1', $ia->chamadas[0]['usuario']);
        $this->assertStringContainsString('precisa conter a busca', $ia->chamadas[1]['usuario']);
        $c = array_column($r['campos'], null, 'ikey');
        $this->assertSame(['tipo' => 'ok'], $c['home.1.2.1']['situacao']);
    }

    public function test_marca_para_revisar_quando_a_busca_continua_faltando(): void
    {
        $sem = 'Projetos para quem valoriza cada espaço';
        $ia = new Falso(['secao' => [self::resposta($sem)], 'corrigir' => [['campos' => [['chave' => 'home.1.2.1', 'texto' => $sem]]], ['campos' => [['chave' => 'home.1.2.1', 'texto' => $sem]]]]]);
        $c = array_column(Secao::gerar(self::ctx(), 'home.1', $ia)['campos'], null, 'ikey');
        $this->assertSame('revisar', $c['home.1.2.1']['situacao']['tipo']);
        $this->assertStringContainsString('arquiteto em aracaju', $c['home.1.2.1']['situacao']['motivo']);
        $this->assertSame(['tipo' => 'ok'], $c['home.1.3.1']['situacao']);
    }

    public function test_sem_busca_nada_muda(): void
    {
        $ia = new Falso(['secao' => [self::resposta('Projetos para quem valoriza cada espaço')]]);
        $r = Secao::gerar(self::ctx([]), 'home.1', $ia);
        $this->assertCount(1, $ia->chamadas);
        $this->assertStringNotContainsString('Google', $ia->chamadas[0]['usuario']);
        $this->assertNotSame(Secao::hashEntrada(self::ctx([]), 'home.1', 'm'), Secao::hashEntrada(self::ctx(), 'home.1', 'm'));
        $this->assertSame(Secao::hashEntrada(self::ctx([]), 'contato.1', 'm'), Secao::hashEntrada(self::ctx(), 'contato.1', 'm'));
    }

    public function test_sugestao_pelo_demo_inclui_a_cidade(): void
    {
        $r = Seo::sugerir(self::ctx()['base']['perfil'], self::schema(), new Demo);
        $this->assertSame(['home', 'contato'], array_keys($r['palavras']));
        $this->assertStringContainsString('aracaju', $r['palavras']['home']);
    }

    public function test_sugestao_aceita_o_nome_da_pagina_no_lugar_do_id(): void
    {
        $ia = new Falso(['palavras' => [['paginas' => [['pagina' => 'Home', 'busca' => 'Arquiteto em Aracaju'], ['pagina' => 'contato | Contato', 'busca' => 'contato arquiteto aracaju']]]]]);
        $r = Seo::sugerir(self::ctx()['base']['perfil'], self::schema(), $ia);
        $this->assertSame(['home' => 'arquiteto em aracaju', 'contato' => 'contato arquiteto aracaju'], $r['palavras']);
    }

    public function test_sugere_de_novo_so_uma_pagina_sem_repetir_as_buscas(): void
    {
        $ia = new Falso(['palavras' => [['paginas' => [['pagina' => 'contato', 'busca' => 'Falar com arquiteto em aracaju']]]]]);
        $r = Seo::sugerir(self::ctx()['base']['perfil'], self::schema(), $ia, 'contato', ['arquiteto em aracaju', 'contato arquiteto aracaju']);

        $this->assertSame(['contato' => 'falar com arquiteto em aracaju'], $r['palavras']);
        $this->assertStringNotContainsString('home | Home', $ia->chamadas[0]['usuario']);
        $this->assertStringContainsString('"contato arquiteto aracaju"', $ia->chamadas[0]['usuario']);
        $this->expectException(\InvalidArgumentException::class);
        Seo::sugerir(self::ctx()['base']['perfil'], self::schema(), $ia, 'nao-existe');
    }
}
