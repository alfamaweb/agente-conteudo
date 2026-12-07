<?php

namespace Tests\Motor;

use App\Motor\Gerar\Secao;
use App\Motor\IA\ErroCotaEsgotada;
use App\Motor\IA\Falso;
use App\Motor\Mapa\Chaves;
use Tests\TestCase;

class SecaoTest extends TestCase
{
    private static function schema(): array
    {
        return ['slug' => 't', 'site' => 'Site', 'config' => [], 'pages' => [
            ['id' => 'home', 'nome' => 'Home', 'img' => 'home', 'W' => 1600, 'H' => 900, 'secoes' => [
                ['nome' => 'Banner', 'y' => 0, 'h' => 100, 'campos' => [
                    ['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 10, 'max' => 60, 'ex' => 'Sua empresa. Novas possibilidades de crescimento.', 'tip' => 'curto'],
                    ['k' => 'T', 'n' => 'Texto', 'q' => '1', 'min' => 20, 'max' => 120, 'ex' => 'Um texto de exemplo'],
                    ['k' => 'B', 'n' => 'Botão', 'q' => '1', 'min' => 5, 'max' => 25, 'ex' => 'Saiba mais', 'lk' => ['t' => 'int', 'd' => 'página de contato']],
                    ['k' => 'B', 'n' => 'Portal', 'q' => '1', 'min' => 5, 'max' => 25, 'ex' => 'Acesse', 'lk' => ['t' => 'ext', 'd' => 'portal']],
                    ['k' => 'I', 'n' => 'Foto do banner', 'q' => '1 imagem', 'd' => '100 × 100 px', 'm' => 'mesmo arquivo', 'f' => 'WebP'],
                ]],
                ['nome' => 'Números', 'y' => 100, 'h' => 100, 'campos' => [
                    ['k' => 'T', 'n' => 'Destaque', 'q' => '3', 'min' => 2, 'max' => 10, 'ex' => '+55 anos'],
                    ['k' => 'L', 'n' => 'Telefone', 'q' => '1', 'desc' => '(00) 0000-0000'],
                ]],
                ['nome' => 'Ruim', 'y' => 200, 'h' => 100, 'campos' => [
                    ['k' => 'T', 'n' => 'Título quebrado', 'q' => '1', 'min' => 30, 'max' => 30, 'ex' => 'x'],
                    ['k' => 'T', 'n' => 'Subtítulo', 'q' => '1', 'min' => 5, 'max' => 40, 'ex' => 'x'],
                ]],
            ]],
            ['id' => 'contato', 'nome' => 'Contato', 'img' => 'contato', 'W' => 1600, 'H' => 900, 'secoes' => [['nome' => 'Topo', 'y' => 0, 'h' => 100, 'campos' => [['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 5, 'max' => 40, 'ex' => 'x']]]]],
        ]];
    }

    private static function base(array $p = []): array
    {
        return $p + [
            'perfil' => ['nome' => 'Instituto Exemplo', 'ramo' => 'Educação', 'regiao' => 'Aracaju', 'sobre' => 'Formamos profissionais há 20 anos.', 'oQueFaz' => 'Cursos', 'publico' => 'Jovens', 'diferencial' => 'Perto de você', 'tom' => 'Próximo', 'objetivo' => 'Receber contatos', 'resumo' => 'Resumo do Instituto Exemplo.'],
            'contexto' => [['paginaId' => 'home', 'pergunta' => 'O que oferecem?', 'resposta' => 'Cursos de qualificação.']],
            'fatos' => ['home.1.4.1.u' => 'https://portal.exemplo.org', 'home.2.1.1' => '+20 anos', 'home.2.1.2' => '', 'home.2.1.3' => '3 mil alunos', 'home.2.2.1' => '(79) 3000-0000'],
            'enviarDepois' => [], 'quantidades' => [], 'paginasPuladas' => [],
        ];
    }

    private static function ctx(array $p = []): array
    {
        $classes = ['home.2.1' => 'fato', 'home.2.2' => 'fato'];
        $campos = array_map(fn ($c) => $c + [
            'classificacao' => $classes[$c['fkey']] ?? ($c['campo']['k'] === 'I' ? 'arquivo' : ($c['campo']['k'] === 'L' ? 'fato' : 'redacao')),
            'destinoFato' => $c['campo']['k'] === 'B' && ($c['campo']['lk']['t'] ?? null) === 'ext', 'origem' => 'regra',
        ], Chaves::listarCampos(self::schema()));

        return ['schema' => self::schema(), 'campos' => $campos, 'base' => self::base($p), 'jaEscrito' => ['Home / Outra: Um título já usado']];
    }

    private static function okBanner(array $troca = []): array
    {
        $campos = [
            ['chave' => 'home.1.1.1', 'texto' => 'Cursos para o seu futuro', 'porque' => 'Direto ao ponto.'],
            ['chave' => 'home.1.2.1', 'texto' => 'Aprenda com quem forma profissionais há 20 anos em Aracaju.', 'porque' => 'Usa o diferencial.'],
            ['chave' => 'home.1.3.1', 'texto' => 'Fale conosco', 'destino' => 'Contato', 'porque' => 'Convite.'],
            ['chave' => 'home.1.4.1', 'texto' => 'Acesse o portal', 'porque' => 'Leva ao portal.'],
        ];

        return ['campos' => array_map(fn ($c) => array_merge($c, $troca[$c['chave']] ?? []), $campos), 'sugestoesImagem' => [['chave' => 'home.1.5.1', 'sugestao' => 'Foto de alunos em aula, com luz natural.']]];
    }

    private static function por(array $r): array
    {
        return array_column($r['campos'], null, 'ikey');
    }

    public function test_uma_chamada_por_secao_com_tudo_no_pedido(): void
    {
        $ia = new Falso(['secao' => [self::okBanner()]]);
        $r = Secao::gerar(self::ctx(), 'home.1', $ia);
        $this->assertCount(1, $ia->chamadas);
        $u = $ia->chamadas[0]['usuario'];
        foreach (['home.1.1.1', 'Sua empresa. Novas possibilidades de crescimento.', 'Contato', 'Cursos de qualificação.', 'Um título já usado'] as $t) {
            $this->assertStringContainsString($t, $u);
        }
        $this->assertMatchesRegularExpression('/mínimo 10.*máximo 60/s', $u);
        $this->assertStringContainsString('Resumo do Instituto Exemplo.', $ia->chamadas[0]['sistemaContexto']);
        $this->assertSame('pronta', $r['status']);
        $c = self::por($r);
        $this->assertSame(['tipo' => 'ok'], $c['home.1.1.1']['situacao']);
        $this->assertSame('Direto ao ponto.', $c['home.1.1.1']['porque']);
        $this->assertSame('Contato', $c['home.1.3.1']['destino']);
        $this->assertSame(['tipo' => 'ok'], $c['home.1.3.1']['situacao']);
        $this->assertSame('https://portal.exemplo.org', $c['home.1.4.1']['destino']);
        $this->assertSame(['tipo' => 'ok'], $c['home.1.4.1']['situacao']);
        $this->assertSame([['ikey' => 'home.1.5.1', 'sugestao' => 'Foto de alunos em aula, com luz natural.']], $r['sugestoesImagem']);
        $this->assertSame(['tipo' => 'vazio'], $c['home.1.5.1']['situacao']);
    }

    public function test_corrige_so_o_campo_fora_do_limite(): void
    {
        $ia = new Falso(['secao' => [self::okBanner(['home.1.1.1' => ['texto' => str_repeat('x', 70)]])], 'corrigir' => [['campos' => [['chave' => 'home.1.1.1', 'texto' => 'Cursos para crescer']]]]]);
        $r = Secao::gerar(self::ctx(), 'home.1', $ia);
        $this->assertSame(['secao', 'corrigir'], array_column($ia->chamadas, 'tipo'));
        $this->assertStringNotContainsString('home.1.2.1', $ia->chamadas[1]['usuario']);
        $this->assertStringContainsString('70 caracteres', $ia->chamadas[1]['usuario']);
        $this->assertSame('Cursos para crescer', self::por($r)['home.1.1.1']['texto']);
        $this->assertCount(2, $r['uso']);
    }

    public function test_depois_de_duas_correcoes_fica_para_revisar(): void
    {
        $longo = ['campos' => [['chave' => 'home.1.1.1', 'texto' => str_repeat('y', 65)]]];
        $ia = new Falso(['secao' => [self::okBanner(['home.1.1.1' => ['texto' => str_repeat('x', 70)]])], 'corrigir' => [$longo, $longo]]);
        $c = self::por(Secao::gerar(self::ctx(), 'home.1', $ia))['home.1.1.1'];
        $this->assertSame(['tipo' => 'revisar', 'motivo' => '65 caracteres: use de 10 a 60'], $c['situacao']);
    }

    public function test_chave_extra_ignorada_e_faltante_vira_revisar(): void
    {
        $sem2 = self::okBanner();
        $sem2['campos'] = array_values(array_filter($sem2['campos'], fn ($c) => $c['chave'] !== 'home.1.2.1'));
        $sem2['campos'][] = ['chave' => 'home.9.9.9', 'texto' => 'intruso', 'porque' => ''];
        $so1 = ['campos' => [['chave' => 'home.1.1.1', 'texto' => 'Outro título aqui', 'porque' => '']], 'sugestoesImagem' => []];
        $ia = new Falso(['secao' => [$sem2, $so1, $so1]]);
        $c = self::por(Secao::gerar(self::ctx(), 'home.1', $ia));
        $this->assertArrayNotHasKey('home.9.9.9', $c);
        $this->assertGreaterThan(1, count($ia->chamadas));
        $this->assertSame(['tipo' => 'revisar', 'motivo' => 'o agente não escreveu este campo'], $c['home.1.2.1']['situacao']);
        $this->assertSame('Cursos para o seu futuro', $c['home.1.1.1']['texto']);
    }

    public function test_validacoes_de_invencao_nome_exemplo_e_destino(): void
    {
        $gerar = fn (array $troca, array $ctx = []) => self::por(Secao::gerar($ctx ?: self::ctx(), 'home.1', new Falso(['secao' => [self::okBanner($troca)]])));
        $this->assertSame(['tipo' => 'revisar', 'motivo' => 'possível fato inventado: 55'], $gerar(['home.1.2.1' => ['texto' => 'Há 55 anos formando profissionais em Aracaju.']])['home.1.2.1']['situacao']);
        $nome = $gerar(['home.1.2.1' => ['texto' => 'Cursos em parceria com a Petrobras para você.']])['home.1.2.1'];
        $this->assertSame(['tipo' => 'ok'], $nome['situacao']);
        $this->assertSame(['conferir nome: Petrobras'], $nome['alertas']);
        $this->assertSame(['tipo' => 'revisar', 'motivo' => 'texto copiado do exemplo do mapa'], $gerar(['home.1.1.1' => ['texto' => 'Sua empresa, novas possibilidades de crescimento']])['home.1.1.1']['situacao']);
        $this->assertSame(['tipo' => 'revisar', 'motivo' => 'informe a página de destino'], $gerar(['home.1.3.1' => ['destino' => 'Blog']])['home.1.3.1']['situacao']);
        $ctx = self::ctx();
        unset($ctx['base']['fatos']['home.1.4.1.u']);
        $this->assertSame('informe o endereço completo, começando com https://', $gerar([], $ctx)['home.1.4.1']['situacao']['motivo']);
    }

    public function test_fatos_vem_da_base_sem_ia(): void
    {
        $ia = new Falso([]);
        $c = self::por(Secao::gerar(self::ctx(['enviarDepois' => ['home.2.2']]), 'home.2', $ia));
        $this->assertCount(0, $ia->chamadas);
        $this->assertSame('+20 anos', $c['home.2.1.1']['texto']);
        $this->assertSame(['tipo' => 'depois'], $c['home.2.1.2']['situacao']);
        $this->assertSame(['tipo' => 'revisar', 'motivo' => '12 caracteres: use de 2 a 10'], $c['home.2.1.3']['situacao']);
        $this->assertSame(['tipo' => 'depois'], $c['home.2.2.1']['situacao']);
    }

    public function test_limite_invalido_e_pagina_pulada(): void
    {
        $ia = new Falso(['secao' => [['campos' => [['chave' => 'home.3.2.1', 'texto' => 'Um bom subtítulo', 'porque' => '']], 'sugestoesImagem' => []]]]);
        $c = self::por(Secao::gerar(self::ctx(), 'home.3', $ia));
        $this->assertStringNotContainsString('home.3.1.1', $ia->chamadas[0]['usuario']);
        $this->assertSame(['tipo' => 'revisar', 'motivo' => 'limite inválido no mapa'], $c['home.3.1.1']['situacao']);

        $ia = new Falso(['secao' => [self::okBanner()]]);
        Secao::gerar(self::ctx(['paginasPuladas' => ['home']]), 'home.1', $ia);
        $this->assertStringNotContainsString('Cursos de qualificação.', $ia->chamadas[0]['usuario']);
        $this->assertSame(['tipo' => 'depois'], self::por(Secao::gerar(self::ctx(['paginasPuladas' => ['home']]), 'home.2', new Falso([])))['home.2.1.1']['situacao']);
    }

    public function test_falhas_da_ia(): void
    {
        $falha = fn () => throw new \RuntimeException('servidor fora');
        $ia = new Falso(['secao' => [$falha, $falha, $falha]]);
        $r = Secao::gerar(self::ctx(), 'home.1', $ia);
        $this->assertSame('erro', $r['status']);
        $this->assertStringContainsString('servidor fora', $r['erro']);
        $this->assertCount(3, $ia->chamadas);

        $ia = new Falso(['secao' => [fn () => throw new \RuntimeException('instável'), self::okBanner()]]);
        $this->assertSame('pronta', Secao::gerar(self::ctx(), 'home.1', $ia)['status']);

        $this->expectException(ErroCotaEsgotada::class);
        Secao::gerar(self::ctx(), 'home.1', new Falso(['secao' => [fn () => throw new ErroCotaEsgotada]]));
    }

    public function test_hash_da_entrada(): void
    {
        $h1 = Secao::hashEntrada(self::ctx(), 'home.2', 'm');
        $outro = self::ctx();
        $outro['base']['fatos']['home.2.1.1'] = '+25 anos';
        $this->assertNotSame($h1, Secao::hashEntrada($outro, 'home.2', 'm'));
        $igual = self::ctx();
        $igual['base']['fatos']['home.1.4.1.u'] = 'https://outro.exemplo.org';
        $this->assertSame($h1, Secao::hashEntrada($igual, 'home.2', 'm'));
        $this->assertNotSame(Secao::hashEntrada(self::ctx(), 'home.1', 'a'), Secao::hashEntrada(self::ctx(), 'home.1', 'b'));
    }
}
