<?php

namespace Tests\Motor;

use App\Motor\Exportar\Exportar;
use App\Motor\Gerar\Executar;
use App\Motor\IA\Demo;
use App\Motor\IA\Falso;
use App\Motor\Mapa\Chaves;
use App\Motor\Perguntas\Perguntas;
use Tests\Ajuda\Mapas;
use Tests\TestCase;

class PerguntasExportarTest extends TestCase
{
    private const PERFIL = ['nome' => 'Instituto Exemplo', 'ramo' => 'Educação', 'regiao' => 'Aracaju/SE', 'sobre' => 'Formamos profissionais.', 'oQueFaz' => 'Cursos e estágios', 'publico' => 'Estudantes e empresas', 'diferencial' => 'Atendimento próximo', 'tom' => 'Próximo e acolhedor', 'objetivo' => 'Receber contatos'];

    private static function cc(string $k, string $cl, string $pg, int $s, int $i, array $extra = []): array
    {
        return Mapas::campo(['k' => $k, 'n' => "{$k}{$s}.{$i}"] + $extra, $pg, $s, $i) + ['classificacao' => $cl, 'destinoFato' => $k === 'B' && ($extra['lk']['t'] ?? null) === 'ext', 'origem' => 'regra'];
    }

    private static function campos(): array
    {
        return [
            self::cc('T', 'redacao', 'sobre', 1, 1), self::cc('T', 'redacao', 'sobre', 1, 2), self::cc('T', 'redacao', 'sobre', 2, 1),
            self::cc('T', 'fato', 'sobre', 2, 2),
            self::cc('T', 'redacao', 'home', 1, 1), self::cc('T', 'fato', 'home', 2, 1), self::cc('L', 'fato', 'home', 2, 2),
            self::cc('T', 'fato', 'home', 3, 1, ['q' => '1 por vaga']),
            self::cc('B', 'redacao', 'home', 4, 1, ['lk' => ['t' => 'ext', 'd' => 'portal']]),
            self::cc('T', 'redacao', 'global', 1, 1),
            self::cc('I', 'arquivo', 'fotos', 1, 1),
        ];
    }

    private const RESPOSTA = ['paginas' => [
        ['paginaId' => 'home', 'contexto' => [['texto' => 'O que a empresa oferece?', 'respondidaPeloPerfil' => false], ['texto' => 'Qual o nome?', 'respondidaPeloPerfil' => true]],
            'grupos' => [['grupoId' => 'home.2', 'texto' => 'Quais são os números e o telefone?'], ['grupoId' => 'home.3', 'texto' => 'Quais vagas quer mostrar?'], ['grupoId' => 'home.4', 'texto' => 'Qual o endereço do portal?']]],
        ['paginaId' => 'sobre', 'contexto' => [['texto' => 'Como a empresa começou?', 'respondidaPeloPerfil' => false]], 'grupos' => [['grupoId' => 'sobre.2', 'texto' => 'Quantos alunos já formou?']]],
        ['paginaId' => 'global', 'contexto' => [['texto' => 'Qual frase resume a empresa?', 'respondidaPeloPerfil' => false]], 'grupos' => []],
    ]];

    public function test_ordem_e_grupos_das_perguntas(): void
    {
        $this->assertSame(['home', 'sobre', 'global'], Perguntas::ordemDePrioridade(self::campos()));
        $r = Perguntas::gerar(self::campos(), self::PERFIL, new Falso(['perguntas' => [self::RESPOSTA]]));
        $home = array_values(array_filter($r['perguntas'], fn ($p) => $p['paginaId'] === 'home'));
        $this->assertSame([3, 3, 3, 2], array_column($home, 'camada'));
        $this->assertSame(['home.2.1', 'home.2.2'], $home[0]['fkeys']);
        $this->assertSame('Quais são os números e o telefone?', $home[0]['texto']);
        $this->assertTrue(collect($r['perguntas'])->firstWhere('id', 'home:3:2')['pedeQuantidade']);
        $this->assertSame(['home.4.1'], collect($r['perguntas'])->firstWhere('id', 'home:3:3')['fkeys']);

        $corte = Perguntas::gerar(self::campos(), self::PERFIL, new Falso(['perguntas' => [self::RESPOSTA]]), 4);
        $this->assertCount(4, $corte['perguntas']);
        $base = Perguntas::montarBaseModelo($corte, self::PERFIL, self::campos());
        $this->assertSame('', $base['fatos']['home.4.1.1.u']);
        $this->assertSame(1, $base['quantidades']['home.3.1']);
        $this->assertContains('sobre.2.2', $base['enviarDepois']);
    }

    public function test_aceita_ids_com_rotulo_e_por_posicao(): void
    {
        $resposta = self::RESPOSTA;
        $resposta['paginas'][0]['paginaId'] = 'Página home';
        $resposta['paginas'][0]['grupos'] = array_map(fn ($g) => ['grupoId' => 'grupo '.$g['grupoId'], 'texto' => $g['texto']], $resposta['paginas'][0]['grupos']);
        $resposta['paginas'][1]['grupos'][0]['grupoId'] = 'qualquer coisa';
        $r = Perguntas::gerar(self::campos(), self::PERFIL, new Falso(['perguntas' => [$resposta]]));
        $this->assertSame('Quais são os números e o telefone?', collect($r['perguntas'])->firstWhere('id', 'home:3:1')['texto']);
        $this->assertSame('Quantos alunos já formou?', collect($r['perguntas'])->firstWhere('id', 'sobre:3:1')['texto']);
    }

    public function test_pergunta_reserva_quando_a_ia_nao_escreve(): void
    {
        $r = Perguntas::gerar(self::campos(), self::PERFIL, new Falso(['perguntas' => [['paginas' => []]]]));
        $this->assertSame('Informe, por favor: T2.1, L2.2.', $r['perguntas'][0]['texto']);
    }

    public function test_geracao_completa_com_demo_e_exportacao(): void
    {
        $salvas = [];
        $ler = function (string $id) use (&$salvas) {
            return $salvas[$id] ?? null;
        };
        $gravar = function (array $r) use (&$salvas) {
            $salvas[$r['secaoId']] = $r;
        };
        $schema = Mapas::mini();
        $r = Executar::executar($schema, Mapas::miniCampos(), Mapas::miniBase(), new Demo, $ler, $gravar);
        $this->assertSame(['home.1', 'home.2', 'sobre.1', 'global.1'], array_column($r['resultados'], 'secaoId'));
        foreach ($r['resultados'] as $s) {
            $this->assertSame('pronta', $s['status']);
        }
        $this->assertSame('pronta', $salvas['home.1']['status']);

        $chamadas = 0;
        Executar::executar($schema, Mapas::miniCampos(), Mapas::miniBase(), new Demo, $ler, $gravar, function () use (&$chamadas) {
            $chamadas++;
        });
        $this->assertSame(0, $chamadas, 'seções prontas com o mesmo hash não são geradas de novo');

        $e = Executar::montarEntrada($schema, Mapas::miniCampos(), Mapas::miniBase(), $r['resultados']);
        $linhas = Exportar::linhas($e);
        $this->assertSame(Exportar::COLUNAS, array_keys($linhas[0]));
        $destaque = collect($linhas)->firstWhere('chave', 'home.2.1.1');
        $this->assertSame('+20 anos', $destaque['valor']);
        $this->assertSame('ok', $destaque['situacao']);
        $this->assertSame('vazio', collect($linhas)->firstWhere('chave', 'home.1.2.1')['situacao']);
        $csv = Exportar::csv($linhas);
        $this->assertStringStartsWith("\xEF\xBB\xBFchave;pagina;secao", $csv);
        $json = json_decode(Exportar::json('Mini', $e), true);
        $this->assertSame('+20 anos', $json['respostas']['v']['home.2.1.1']['t']);
        $this->assertSame(1, $json['versao']);
    }

    public function test_demo_respeita_os_limites(): void
    {
        foreach ([[5, 12], [10, 60], [40, 41], [100, 300]] as [$min, $max]) {
            $t = Demo::textoDeTamanho($min, $max, 'Título');
            $this->assertGreaterThanOrEqual($min, mb_strlen($t));
            $this->assertLessThanOrEqual($max, mb_strlen($t));
        }
        $this->assertSame(['global.1.1', 'home.1.1', 'home.2.1', 'sobre.1.1'], array_values(array_filter(array_column(Chaves::listarCampos(Mapas::mini()), 'fkey'), fn ($k) => $k !== 'home.1.2')));
    }
}
