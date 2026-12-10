<?php

namespace App\Motor\IA;

/** LLM_PROVIDER=demo: respostas de exemplo geradas no código, sem nenhuma API. Lê os pedidos que o motor monta. */
final class Demo implements ClienteIA
{
    private const BASE = 'texto de demonstração escrito pelo agente para este espaço do site com palavras simples e claras';

    private const FATO = '/\d|telefone|e-mail|email|endere|data|preço|preco|valor|depoimento|nome|cargo|cidade|remunera|bolsa|vaga|link|número|numero|destaque|ano/iu';

    public function provedor(): string
    {
        return 'demo';
    }

    public function modelo(): string
    {
        return 'demo';
    }

    /** Texto sem números nem nomes próprios, com tamanho entre min e max. */
    public static function textoDeTamanho(int $min, int $max, string $rotulo = ''): string
    {
        $alvo = max($min, min($max, (int) round($min + ($max - $min) * 0.6)));
        $inicio = mb_strtolower(trim(preg_replace('/[()"]/u', '', preg_replace('/[0-9]/', '', $rotulo))));
        $t = ($inicio !== '' ? "{$inicio}: " : '').self::BASE;
        while (mb_strlen($t) < $alvo) {
            $t .= ' '.self::BASE;
        }
        $corte = mb_substr($t, 0, $alvo);
        if (preg_match('/\s+\S*$/u', $corte, $m) && mb_strlen($corte) - mb_strlen($m[0]) >= $min) {
            $corte = mb_substr($corte, 0, mb_strlen($corte) - mb_strlen($m[0]));
        }
        $t = trim($corte);
        while (mb_strlen($t) < $min) {
            $t .= 'o';
        }
        if (mb_strlen($t) > $max) {
            $t = trim(mb_substr($t, 0, $max));
        }

        return mb_strtoupper(mb_substr($t, 0, 1)).mb_substr($t, 1);
    }

    public function gerarJSON(Pedido $p): array
    {
        $u = $p->usuario;
        $dados = match ($p->tipo) {
            'classificar' => $this->classificar($u),
            'perguntas' => $this->perguntas($u),
            'secao' => $this->secao($u),
            'corrigir' => $this->corrigir($u),
            'ajustar' => $this->ajustar($u),
            'palavras' => $this->palavras($u),
            'posicoes' => ['campos' => []],
            'resumo' => ['resumo' => 'Resumo de demonstração: a empresa atende o seu público com cuidado e atenção.'],
            default => throw new \RuntimeException("provedor demo não conhece o pedido \"{$p->tipo}\""),
        };

        return ['dados' => Esquema::validar($p->esquema, $dados), 'uso' => Uso::novo('demo', 'demo', $p->tipo)];
    }

    private function classificar(string $u): array
    {
        $lista = json_decode(substr($u, strpos($u, '[')), true);

        return ['campos' => array_map(fn ($c) => ['fkey' => $c['fkey'], 'classificacao' => preg_match(self::FATO, "{$c['campo']} {$c['exemplo']}") ? 'fato' : 'redacao'], $lista)];
    }

    private function perguntas(string $u): array
    {
        $paginas = [];
        foreach (explode("\n", $u) as $linha) {
            if (preg_match('/^Página (\S+) \(/u', $linha, $m)) {
                $paginas[] = ['paginaId' => $m[1], 'contexto' => [['texto' => 'O que esta página precisa dizer sobre a empresa? (demonstração)', 'respondidaPeloPerfil' => false]], 'grupos' => []];

                continue;
            }
            if (preg_match('/^\s+- grupo (\S+) \(/u', $linha, $m) && $paginas) {
                $paginas[count($paginas) - 1]['grupos'][] = ['grupoId' => $m[1], 'texto' => 'Informe os dados desta parte do site (demonstração).'];
            }
        }

        return ['paginas' => $paginas];
    }

    private function secao(string $u): array
    {
        $paginas = preg_match('/Páginas do site \(para o destino dos botões\): (.+)/u', $u, $m) ? explode(', ', $m[1]) : [];
        preg_match_all('/^- chave (\S+) \| ([^|]+) \| mínimo (\d+) e máximo (\d+) caracteres(.*)$/mu', $u, $ms, PREG_SET_ORDER);
        $busca = preg_match('/procuram esta página no Google: "([^"]+)"\.\nUse essa busca de forma natural no campo chave (\S+) /u', $u, $b) ? [$b[2] => $b[1]] : [];
        $campos = array_map(fn ($m) => [
            'chave' => $m[1], 'texto' => self::textoDeTamanho((int) $m[3], (int) $m[4], $busca[$m[1]] ?? $m[2]),
            'destino' => str_contains($m[5], '| botão:') ? ($paginas[0] ?? '') : '',
            'porque' => 'Texto de demonstração, sem uso de IA.',
        ], $ms);
        $partes = explode('Imagens desta seção', $u);
        $bloco = isset($partes[1]) ? explode("\n\n", $partes[1])[0] : '';
        preg_match_all('/^- chave (\S+) \|/mu', $bloco, $im);

        return ['campos' => $campos, 'sugestoesImagem' => array_map(fn ($k) => ['chave' => $k, 'sugestao' => 'Foto ilustrativa com pessoas trabalhando (demonstração).'], $im[1])];
    }

    private function palavras(string $u): array
    {
        preg_match('/Ramo: (.*)/u', $u, $r);
        preg_match('/Região: (.*)/u', $u, $g);
        preg_match_all('/^- (\S+) \| ([^|]+) \|/mu', $u, $ms, PREG_SET_ORDER);
        $regiao = mb_strtolower(trim(explode('/', $g[1] ?? '')[0]));

        return ['paginas' => array_map(fn ($m) => ['pagina' => $m[1], 'busca' => trim(mb_strtolower(trim($m[2])).' '.mb_strtolower(trim($r[1] ?? '')).($regiao ? " {$regiao}" : ''))], $ms)];
    }

    private function corrigir(string $u): array
    {
        preg_match_all('/^- chave (\S+) \| ([^|]+) \| tem \d+ caracteres, precisa ficar entre (\d+) e (\d+)/mu', $u, $ms, PREG_SET_ORDER);

        return ['campos' => array_map(fn ($m) => ['chave' => $m[1], 'texto' => self::textoDeTamanho((int) $m[3], (int) $m[4], $m[2])], $ms)];
    }

    private function ajustar(string $u): array
    {
        preg_match('/mínimo (\d+) e máximo (\d+) caracteres/u', $u, $m);
        $min = (int) ($m[1] ?? 10);
        $max = (int) ($m[2] ?? 80);
        $curto = (bool) preg_match('/mais curto/iu', $u);
        $outra = (bool) preg_match('/outra versão/iu', $u);

        return [
            'texto' => self::textoDeTamanho($min, $curto ? max($min, (int) round(($min + $max) / 2)) : $max, $outra ? 'nova versão' : 'versão simples'),
            'porque' => 'Ajuste de demonstração, sem uso de IA.',
        ];
    }
}
