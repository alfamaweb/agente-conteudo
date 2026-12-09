<?php

namespace App\Motor\Gerar;

use App\Motor\Base\Perfil;
use App\Motor\IA\ClienteIA;
use App\Motor\IA\Esquema;
use App\Motor\IA\Pedido;
use App\Motor\Mapa\Chaves;

/** Ajustes sob demanda num campo: "Mais curto", "Outra versão", "Mais simples". Passam pela mesma validação da geração. */
final class Ajustar
{
    public const PEDIDOS = ['mais_curto', 'outra_versao', 'mais_simples'];

    private static function instrucao(string $pedido, int $n, int $min): string
    {
        return match ($pedido) {
            'mais_curto' => "Deixe o texto mais curto. Hoje ele tem {$n} caracteres; não fique abaixo do mínimo {$min}.",
            'outra_versao' => 'Escreva outra versão, diferente da atual, com o mesmo sentido.',
            'mais_simples' => 'Deixe o texto mais simples, com palavras do dia a dia e frases curtas.',
        };
    }

    /** @return array{campo: array, uso: array} */
    public static function campo(array $ctx, array $atual, string $pedido, ClienteIA $ia): array
    {
        if (! in_array($pedido, self::PEDIDOS, true)) {
            throw new \InvalidArgumentException('Pedido de ajuste desconhecido.');
        }
        $campo = null;
        foreach ($ctx['campos'] as $c) {
            if ($c['fkey'] === $atual['fkey']) {
                $campo = $c;
                break;
            }
        }
        if (! $campo) {
            throw new \RuntimeException("campo {$atual['fkey']} não está no mapa");
        }
        $f = $campo['campo'];
        $textoAtual = trim((string) ($atual['texto'] ?? ''));
        $usuario = implode("\n", [
            "Página: {$campo['pagina']['nome']} | Seção: {$campo['secao']['nome']} | Campo: {$f['n']}",
            "Limite: mínimo {$f['min']} e máximo {$f['max']} caracteres.",
            "Texto atual: \"{$textoAtual}\"",
            self::instrucao($pedido, mb_strlen($textoAtual), (int) ($f['min'] ?? 0)),
            ...(($busca = Seo::palavraDoItem($ctx, $campo, $atual['ikey'])) ? ["Mantenha a busca \"{$busca}\" no texto, de forma natural."] : []),
        ]);
        $r = $ia->gerarJSON(new Pedido('ajustar', Prompts::REGRAS_REDACAO, $usuario,
            Esquema::obj(['texto' => Esquema::str(), 'porque' => Esquema::str()]), "Sobre a empresa:\n".Perfil::texto($ctx['base']['perfil'])));
        $texto = trim($r['dados']['texto']);
        $id = Chaves::secaoId($campo);
        $avaliado = Secao::avaliarTexto($campo, $atual['ikey'], $texto, $atual['destino'] ?? null, $r['dados']['porque'],
            Secao::fontes($ctx), Chaves::paginasDoSite($ctx['schema']), Secao::itensDaSecao($ctx, $id), Seo::palavraDoItem($ctx, $campo, $atual['ikey']));
        if ($pedido === 'outra_versao' && $texto === $textoAtual) {
            $avaliado['situacao'] = ['tipo' => 'revisar', 'motivo' => 'o agente repetiu o texto'];
        }

        return ['campo' => $avaliado, 'uso' => $r['uso']];
    }
}
