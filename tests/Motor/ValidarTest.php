<?php

namespace Tests\Motor;

use App\Motor\Mapa\Chaves;
use App\Motor\Mapa\ErroPacote;
use App\Motor\Mapa\Pacote;
use App\Motor\Validar\Invencao;
use App\Motor\Validar\Validar;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Ajuda\Mapas;
use Tests\TestCase;

class ValidarTest extends TestCase
{
    private const F = ['A empresa tem 20 anos e mais de 7 mil alunos. Telefone (79) 3226-7400. contato@exemplo.org'];

    public function test_tamanho_conta_sem_espacos_das_pontas_e_acento_vale_1(): void
    {
        $this->assertSame(['ok' => true, 'n' => 4], Validar::tamanho('  ação  ', 3, 4));
        $this->assertSame(['ok' => false, 'n' => 82, 'motivo' => '82 caracteres: use de 30 a 50'], Validar::tamanho(str_repeat('x', 82), 30, 50));
        $this->assertTrue(Validar::tamanho(str_repeat('x', 10), 10, 20)['ok']);
        $this->assertTrue(Validar::tamanho(str_repeat('x', 20), 10, 20)['ok']);
    }

    public function test_destino_interno_e_externo(): void
    {
        $this->assertTrue(Validar::destino(['t' => 'int'], 'contato', ['Home', 'Contato'])['ok']);
        $this->assertSame(['ok' => false, 'motivo' => 'informe a página de destino'], Validar::destino(['t' => 'int'], 'Blog', ['Home']));
        $this->assertFalse(Validar::destino(['t' => 'int'], '', ['Home'])['ok']);
        $this->assertTrue(Validar::destino(['t' => 'ext'], 'https://iel.org.br', [])['ok']);
        $this->assertFalse(Validar::destino(['t' => 'ext'], 'iel.org.br', [])['ok']);
    }

    public function test_vazamento_do_exemplo(): void
    {
        $this->assertTrue(Validar::vazouExemplo('Conheça: sua empresa, novas possibilidades de crescimento hoje', 'Sua empresa. Novas possibilidades de crescimento.'));
        $this->assertFalse(Validar::vazouExemplo('Soluções para a sua empresa crescer', 'Sua empresa. Novas possibilidades.'));
        $this->assertFalse(Validar::vazouExemplo('qualquer texto com muitas palavras aqui mesmo', null));
    }

    public function test_dado_por_formato(): void
    {
        $tel = ['k' => 'L', 'n' => 'Telefone', 'desc' => '(00) 0000-0000'];
        $this->assertTrue(Validar::dado($tel, '(79) 3226-7400')['ok']);
        $this->assertSame('use o formato (00) 0000-0000', Validar::dado($tel, '79 3226')['motivo']);
        $this->assertFalse(Validar::dado(['k' => 'L', 'n' => 'Site', 'lk' => ['t' => 'ext', 'd' => 'x']], 'site.com')['ok']);
    }

    public static function naoAcusa(): array
    {
        return [
            '+20 quando o fato é 20' => ['Há +20 anos ao seu lado'],
            'por extenso' => ['Vinte anos de história'],
            '7.000 = 7 mil' => ['Mais de 7.000 alunos formados'],
            'telefone com outra pontuação' => ['Ligue 79 3226 7400'],
            '24h e 7 dias permitidos' => ['Atendimento 24h, 7 dias por semana'],
            'passos = itens da seção' => ['Em 3 passos simples'],
            'e-mail em maiúsculas' => ['Escreva para CONTATO@exemplo.org'],
            'artigo um/uma' => ['Uma empresa feita para um futuro melhor'],
            '100% permitido' => ['Atendimento 100% digital'],
        ];
    }

    #[DataProvider('naoAcusa')]
    public function test_falsos_positivos(string $texto): void
    {
        $this->assertSame([], Invencao::conferir($texto, self::F, 3)['inventados']);
    }

    public static function acusa(): array
    {
        return [
            ['Há 55 anos ao seu lado', ['55']],
            ['Em 5 passos simples', ['5']],
            ['Ligue (79) 99999-0000', ['(79) 99999-0000']],
            ['Veja em https://outro.com.br', ['https://outro.com.br']],
            ['Escreva para vendas@outra.com', ['vendas@outra.com']],
            ['Trinta anos de história', ['Trinta']],
        ];
    }

    #[DataProvider('acusa')]
    public function test_invencoes(string $texto, array $esperado): void
    {
        $this->assertSame($esperado, Invencao::conferir($texto, self::F, 3)['inventados']);
    }

    public function test_nomes_e_numeros(): void
    {
        $this->assertSame(['Petrobras'], Invencao::conferir('Parceria com a Petrobras em Sergipe', ['Atuamos em Sergipe'], 1)['nomesAConferir']);
        $this->assertSame([], Invencao::conferir('Soluções para você. Cursos para todos', [], 1)['nomesAConferir']);
        $this->assertSame([], Invencao::conferir('FALE COM A NOSSA EQUIPE AGORA', [], 1)['nomesAConferir']);
        $this->assertSame([], Invencao::conferir('Fale Conosco', [], 1)['nomesAConferir']);
        $this->assertSame([], Invencao::conferir('Nosso Galão 20L', [], 1)['nomesAConferir']);
        $this->assertEquals([25], Invencao::extrairNumeros('vinte e cinco'));
        $this->assertEquals([1500000], Invencao::extrairNumeros('1,5 milhão de m²'));
        $this->assertEquals([7000], Invencao::extrairNumeros('+7 mil'));
        $this->assertEquals([1500], Invencao::extrairNumeros('1.500 alunos'));
    }

    public function test_qty_info(): void
    {
        $this->assertSame(['flex' => false, 'max' => 4, 'init' => 4], Chaves::qtyInfo('4 imagens'));
        $this->assertSame(['flex' => true, 'max' => INF, 'init' => 1], Chaves::qtyInfo('1 por vaga'));
        $this->assertSame(['flex' => true, 'max' => 6, 'init' => 1], Chaves::qtyInfo('até 6'));
        $this->assertSame(['flex' => true, 'max' => INF, 'init' => 1], Chaves::qtyInfo('quantos precisar'));
        $this->assertSame(['flex' => false, 'max' => 3, 'init' => 3], Chaves::qtyInfo('3 escolhidos por você'));
        $this->assertSame(['flex' => false, 'max' => 1, 'init' => 1], Chaves::qtyInfo(null));
    }

    public function test_chaves_do_iel_e_campos_automaticos(): void
    {
        $c = array_values(array_filter(Chaves::listarCampos(Pacote::ler(Mapas::IEL)['schema']), fn ($x) => $x['pagina']['id'] === 'home'));
        $this->assertSame('home.1.1', $c[0]['fkey']);
        $this->assertSame(['home.1.1.1', 'home.1.1.2', 'home.1.1.3', 'home.1.1.4'], Chaves::listarItens($c[0]));
        $this->assertSame('home.1', Chaves::secaoId($c[0]));

        $mini = ['pages' => [['id' => 'p', 'nome' => 'P', 'W' => 1600, 'H' => 900, 'secoes' => [['nome' => 'S', 'y' => 0, 'campos' => [
            ['k' => 'A', 'n' => 'Automático'], ['k' => 'T', 'n' => 'Vaga', 'q' => '1 por vaga', 'min' => 5, 'max' => 20], ['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 20, 'max' => 10],
        ]]]]]];
        $cs = Chaves::listarCampos($mini);
        $this->assertSame(['p.1.2', 'p.1.3'], array_column($cs, 'fkey'));
        $this->assertSame(['p.1.2.1', 'p.1.2.2', 'p.1.2.3'], Chaves::listarItens($cs[0], 3));
        $this->assertFalse($cs[1]['limiteValido']);
    }

    public function test_pacote_invalido(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'z');
        file_put_contents($tmp, Mapas::zip(['pages' => [['id' => 'Home Page', 'secoes' => [['campos' => [['k' => 'X']]]]]]]));
        try {
            Pacote::ler($tmp);
            $this->fail('devia recusar');
        } catch (ErroPacote $e) {
            $this->assertStringContainsString('id de página inválido', $e->problemas[0]);
            $this->assertStringContainsString('tipo "X" desconhecido', $e->problemas[1]);
        }
        file_put_contents($tmp, 'não é zip');
        $this->expectException(ErroPacote::class);
        Pacote::ler($tmp);
    }
}
