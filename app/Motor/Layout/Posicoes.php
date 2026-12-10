<?php

namespace App\Motor\Layout;

use App\Motor\IA\ClienteIA;
use App\Motor\IA\Esquema as E;
use App\Motor\IA\Pedido;

/** Acha no print de uma seção onde está o texto de exemplo de cada campo, para a prévia escrever o texto novo por cima dele. */
final class Posicoes
{
    public const MAX_ITENS = 12;

    private const SISTEMA = <<<'TXT'
Você recebe o print de uma parte de um site e a lista dos textos que aparecem nela.
Para cada campo, ache no print onde está o texto (o exemplo mostra o texto do primeiro item; campos que se repetem, como títulos de cards, aparecem uma vez por card).
Devolva uma caixa por ocorrência visível, na ordem de leitura (de cima para baixo, da esquerda para a direita), justa nas letras do texto: do topo da primeira linha ao pé da última, da primeira à última letra.
"box_2d" é [ymin, xmin, ymax, xmax], normalizado de 0 a 1000 em relação ao print inteiro.
"lido" é o texto que você leu dentro da caixa. "linhas" é quantas linhas o texto ocupa no print. "alinhamento" é esquerda, centro ou direita. "negrito" diz se a letra é grossa.
Um botão é a caixa só do texto do botão, sem o fundo dele.
Se não achar o texto de um campo, devolva a lista de itens vazia. Não invente caixas.
Responda só com o JSON pedido.
TXT;

    /** @param array<int, array{fkey: string, nome: string, k: string, exemplo: string, itens: int}> $campos */
    public static function pedido(array $campos, string $jpegBase64): Pedido
    {
        $linhas = array_map(fn ($c) => "- campo {$c['fkey']} | {$c['nome']} | ".($c['k'] === 'B' ? 'botão' : 'texto')." | aparece {$c['itens']} vez(es) | exemplo: \"{$c['exemplo']}\"", $campos);
        $caixa = E::obj(['box_2d' => E::lista(E::num()), 'lido' => E::str(''), 'linhas' => E::num(), 'alinhamento' => E::str('esquerda'), 'negrito' => E::bool()]);

        return new Pedido(
            'posicoes', self::SISTEMA, "Campos desta parte:\n".implode("\n", $linhas),
            E::obj(['campos' => E::lista(E::obj(['fkey' => E::str(), 'itens' => E::lista($caixa)]))]),
            null, 'low', [['tipo' => 'image/jpeg', 'base64' => $jpegBase64]],
        );
    }

    /**
     * Converte as caixas (0 a 1000 no recorte) em posições da página, no mesmo formato do "pos" do mapa.
     *
     * @return array<string, array<int, array>> fkey => posições dos itens
     */
    public static function converter(array $dados, array $fkeys, float $largura, float $y0, float $altura): array
    {
        $out = [];
        foreach ($dados['campos'] ?? [] as $c) {
            if (! in_array($c['fkey'], $fkeys, true)) {
                continue;
            }
            $itens = [];
            foreach (array_slice($c['itens'], 0, self::MAX_ITENS) as $i) {
                if (count($i['box_2d']) !== 4) {
                    continue;
                }
                [$t, $e, $b, $d] = array_map(fn ($v) => max(0, min(1000, $v)), $i['box_2d']);
                if ($b - $t < 3 || $d - $e < 3) {
                    continue;
                }
                $h = ($b - $t) / 1000 * $altura;
                $w = ($d - $e) / 1000 * $largura;
                $linhas = max(1, (int) round($i['linhas']));
                $lado = $h > $w * 1.8 ? $w : $h;
                $itens[] = [
                    'x' => round($e / 1000 * $largura, 1), 'y' => round($y0 + $t / 1000 * $altura, 1),
                    'w' => round(($d - $e) / 1000 * $largura, 1), 'h' => round($h, 1),
                    'fs' => round(max(8, min(96, $lado / $linhas / 1.2)), 1), 'peso' => $i['negrito'] ? 700 : 400,
                    'alinhar' => match ($i['alinhamento']) { 'centro' => 'center', 'direita' => 'right', default => 'left' },
                    'achado' => true,
                ];
            }
            if ($itens) {
                $out[$c['fkey']] = $itens;
            }
        }

        return $out;
    }

    public static function localizar(ClienteIA $ia, array $campos, string $jpegBase64, float $largura, float $y0, float $altura): array
    {
        if (! $campos) {
            return [];
        }
        $dados = $ia->gerarJSON(self::pedido($campos, $jpegBase64))['dados'];

        return self::converter($dados, array_column($campos, 'fkey'), $largura, $y0, $altura);
    }
}
