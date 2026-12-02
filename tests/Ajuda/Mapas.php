<?php

namespace Tests\Ajuda;

use App\Motor\Mapa\Chaves;

final class Mapas
{
    public const IEL = __DIR__.'/../fixtures/pacote-iel.zip';

    public static function campo(array $c, string $pagina = 'home', int $secao = 1, int $idx = 1): array
    {
        $f = $c + ['n' => "Campo {$c['k']}", 'q' => '1', 'min' => 5, 'max' => 50, 'ex' => 'exemplo'];
        $s = ['nome' => 'Seção', 'y' => 0, 'h' => 100, 'campos' => [$f]];
        $p = ['id' => $pagina, 'nome' => ucfirst($pagina), 'img' => $pagina, 'W' => 1600, 'H' => 900, 'secoes' => [$s]];

        return ['fkey' => "{$pagina}.{$secao}.{$idx}", 'pagina' => $p, 'secaoIdx' => $secao, 'secao' => $s, 'campoIdx' => $idx, 'campo' => $f, 'limiteValido' => true];
    }

    public static function mini(): array
    {
        return ['slug' => 'mini', 'site' => 'Mini', 'config' => [], 'pages' => [
            ['id' => 'global', 'nome' => 'Em todas as páginas', 'img' => 'global', 'W' => 1600, 'H' => 500, 'secoes' => [
                ['nome' => 'Rodapé', 'y' => 0, 'h' => 100, 'campos' => [['k' => 'T', 'n' => 'Frase do rodapé', 'q' => '1', 'min' => 10, 'max' => 60, 'ex' => 'x']]],
            ]],
            ['id' => 'home', 'nome' => 'Home', 'img' => 'home', 'W' => 1600, 'H' => 900, 'secoes' => [
                ['nome' => 'Banner', 'y' => 0, 'h' => 100, 'campos' => [
                    ['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 10, 'max' => 60, 'ex' => 'x'],
                    ['k' => 'I', 'n' => 'Foto', 'q' => '1 imagem', 'd' => '100 × 100 px', 'm' => 'mesmo arquivo', 'f' => 'WebP'],
                ]],
                ['nome' => 'Números', 'y' => 100, 'h' => 100, 'campos' => [['k' => 'T', 'n' => 'Destaque', 'q' => '1', 'min' => 2, 'max' => 12, 'ex' => '+10 anos']]],
                ['nome' => 'Notícias', 'y' => 200, 'h' => 100, 'campos' => [['k' => 'A', 'n' => 'Cards', 'desc' => 'automático']]],
            ]],
            ['id' => 'sobre', 'nome' => 'Sobre', 'img' => 'sobre', 'W' => 1600, 'H' => 900, 'secoes' => [
                ['nome' => 'Topo', 'y' => 0, 'h' => 100, 'campos' => [['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 10, 'max' => 60, 'ex' => 'x']]],
            ]],
        ]];
    }

    public static function miniCampos(): array
    {
        return array_map(fn ($c) => $c + [
            'classificacao' => $c['fkey'] === 'home.2.1' ? 'fato' : ($c['campo']['k'] === 'I' ? 'arquivo' : 'redacao'),
            'destinoFato' => false, 'origem' => 'regra',
        ], Chaves::listarCampos(self::mini()));
    }

    public static function miniBase(array $p = []): array
    {
        return $p + [
            'perfil' => ['nome' => 'Instituto Exemplo', 'ramo' => 'Educação', 'regiao' => 'Aracaju', 'sobre' => 'Formamos profissionais.', 'oQueFaz' => 'Cursos', 'publico' => 'Jovens', 'diferencial' => 'Perto', 'tom' => 'Próximo', 'objetivo' => 'Contatos', 'resumo' => 'Resumo.'],
            'contexto' => [], 'fatos' => ['home.2.1.1' => '+20 anos'], 'enviarDepois' => [], 'quantidades' => [], 'paginasPuladas' => [],
        ];
    }

    /** Zip de teste com schema.json e capturas. */
    public static function zip(array $schema, array $extras = []): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'mdc');
        $z = new \ZipArchive;
        $z->open($tmp, \ZipArchive::OVERWRITE);
        $z->addFromString('schema.json', json_encode($schema, JSON_UNESCAPED_UNICODE));
        foreach ($extras as $n => $c) {
            $z->addFromString($n, $c);
        }
        $z->close();
        $b = file_get_contents($tmp);
        unlink($tmp);

        return $b;
    }
}
