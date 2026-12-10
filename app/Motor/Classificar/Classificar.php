<?php

namespace App\Motor\Classificar;

use App\Motor\IA\ClienteIA;
use App\Motor\IA\Esquema;
use App\Motor\IA\Pedido;
use App\Motor\Json;

/**
 * Classificação de cada campo: automatico, arquivo, fato ou redacao.
 * Arquivos, dados e botões vão por regra; textos (T) vão para a IA numa única chamada (na dúvida, fato).
 * O resultado fica salvo e a equipe pode corrigir (classificação diferente da sugerida = origem "equipe").
 */
final class Classificar
{
    public const VALIDAS = ['automatico', 'arquivo', 'fato', 'redacao'];

    private const SISTEMA = <<<'TXT'
Você classifica campos de texto de um site em "fato" ou "redacao".
- "fato": informação que só a empresa sabe e que não pode ser inventada: números de destaque, anos de história, quantidades, nomes de pessoas, cargos, depoimentos, preços, datas, endereços, telefones, listas de serviços ou produtos, nomes de cursos, de projetos ou de unidades.
- "redacao": texto que pode ser escrito a partir do perfil da empresa: títulos, subtítulos, chamadas, palavras curtas acima do título, parágrafos, textos de apoio, descrições, convites para contato.
Títulos e textos são "redacao", mesmo quando o exemplo cita a empresa. Só são "fato" quando o próprio campo pede um dado (número, nome, data, contato, preço).
Em "fkey", repita exatamente o fkey recebido. Em "classificacao", use só "fato" ou "redacao".
Responda só com o JSON pedido, com todos os campos recebidos.
TXT;

    private const NOME_REDACAO = '/^(t[ií]tulo|subt[ií]tulo|texto|frase|chamada|descri|par[aá]grafo|palavra curta|resumo|introdu|apresenta|slogan|legenda|convite)/iu';

    private const NOME_FATO = '/(n[uú]mero|destaque|ano|data|telefone|whats|e-?mail|endere[cç]o|pre[cç]o|valor|nome d|cargo|depoimento|cidade|uf\b|quantidade|link|url|hor[aá]rio|cnpj|cep)/iu';

    private static function normalizar(string $v): string
    {
        return strtolower(trim(strtr($v, ['ç' => 'c', 'Ç' => 'c', 'ã' => 'a', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u'])));
    }

    /** Sem resposta clara da IA, o nome do campo decide: títulos e textos o Gerador escreve; dados, o cliente informa. */
    public static function pelonome(array $c): ?string
    {
        $n = (string) ($c['campo']['n'] ?? '');
        if (preg_match(self::NOME_FATO, $n)) {
            return 'fato';
        }

        return preg_match(self::NOME_REDACAO, $n) ? 'redacao' : null;
    }

    public static function porRegra(array $c): ?array
    {
        $base = $c + ['destinoFato' => false, 'origem' => 'regra'];

        return match ($c['campo']['k']) {
            'A' => ['classificacao' => 'automatico'] + $base,
            'I', 'C' => ['classificacao' => 'arquivo'] + $base,
            'L' => ['classificacao' => 'fato'] + $base,
            'B' => array_merge($base, ['classificacao' => 'redacao', 'destinoFato' => ($c['campo']['lk']['t'] ?? null) === 'ext']),
            default => null,
        };
    }

    /** @return array{campos: array, uso: array} */
    public static function comIA(array $campos, ClienteIA $ia): array
    {
        $regra = array_map([self::class, 'porRegra'], $campos);
        $textos = array_values(array_filter($campos, fn ($c, $i) => $regra[$i] === null, ARRAY_FILTER_USE_BOTH));
        $uso = [];
        $resposta = [];
        if ($textos) {
            $lista = array_map(fn ($c) => [
                'fkey' => $c['fkey'], 'pagina' => $c['pagina']['nome'], 'secao' => $c['secao']['nome'], 'campo' => $c['campo']['n'],
                'exemplo' => $c['campo']['ex'] ?? '', 'dica' => $c['campo']['tip'] ?? '',
            ], $textos);
            $esquema = Esquema::obj(['campos' => Esquema::lista(Esquema::obj(['fkey' => Esquema::str(), 'classificacao' => Esquema::str()]))]);
            $r = $ia->gerarJSON(new Pedido('classificar', self::SISTEMA, "Classifique estes campos:\n".json_encode($lista, JSON_PRETTY_PRINT | Json::FLAGS), $esquema, esforco: 'low'));
            $uso[] = $r['uso'];
            foreach ($r['dados']['campos'] as $i => $x) {
                $v = self::normalizar($x['classificacao']);
                $fk = trim(preg_replace('/^\s*fkey\s*/i', '', $x['fkey']));
                $resposta[$fk] = str_starts_with($v, 'reda') ? 'redacao' : (str_starts_with($v, 'fat') ? 'fato' : null);
            }
            if (! array_intersect_key($resposta, array_flip(array_column($textos, 'fkey'))) && count($r['dados']['campos']) === count($textos)) {
                $resposta = [];
                foreach ($textos as $i => $c) {
                    $v = self::normalizar($r['dados']['campos'][$i]['classificacao']);
                    $resposta[$c['fkey']] = str_starts_with($v, 'reda') ? 'redacao' : (str_starts_with($v, 'fat') ? 'fato' : null);
                }
            }
        }
        $out = [];
        foreach ($campos as $i => $c) {
            $daIA = $resposta[$c['fkey']] ?? null;
            $pelonome = self::pelonome($c);
            $out[] = $regra[$i] ?? $c + [
                'classificacao' => $pelonome === 'redacao' && $daIA !== 'redacao' && ! preg_match('/\d/', (string) ($c['campo']['ex'] ?? '')) ? 'redacao' : ($daIA ?? $pelonome ?? 'fato'),
                'destinoFato' => false, 'origem' => 'ia',
            ];
        }

        return ['campos' => $out, 'uso' => $uso];
    }

    /**
     * Usa a classificação já salva (inclusive as correções da equipe) ou classifica e salva.
     *
     * @param  array<string, array{classificacao: string, sugerido: string, origem: string}>  $salvas  por fkey
     * @param  callable(array): void  $salvar  recebe [{fkey, classificacao, sugerido, origem}]
     * @return array{campos: array, uso: array}
     */
    public static function carregarOuClassificar(array $campos, array $salvas, callable $salvar, ClienteIA $ia): array
    {
        $completo = $salvas && array_reduce($campos, fn ($ok, $c) => $ok && in_array($salvas[$c['fkey']]['classificacao'] ?? null, self::VALIDAS, true), true);
        if ($completo) {
            return ['uso' => [], 'campos' => array_map(function ($c) use ($salvas) {
                $s = $salvas[$c['fkey']];

                return $c + [
                    'classificacao' => $s['classificacao'],
                    'destinoFato' => self::porRegra($c)['destinoFato'] ?? false,
                    'origem' => $s['classificacao'] !== $s['sugerido'] ? 'equipe' : $s['origem'],
                ];
            }, $campos)];
        }
        $r = self::comIA($campos, $ia);
        $salvar(array_map(fn ($c) => [
            'fkey' => $c['fkey'], 'classificacao' => $c['classificacao'], 'sugerido' => $c['classificacao'], 'origem' => $c['origem'] === 'ia' ? 'ia' : 'regra',
        ], $r['campos']));

        return $r;
    }
}
