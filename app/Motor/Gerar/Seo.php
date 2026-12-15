<?php

namespace App\Motor\Gerar;

use App\Motor\Base\Perfil;
use App\Motor\IA\ClienteIA;
use App\Motor\IA\Esquema;
use App\Motor\IA\Pedido;
use Illuminate\Support\Str;

/** Palavra-chave de cada página: sugestão pela IA, campo onde ela entra (título principal) e conferência. */
final class Seo
{
    public const MAX = 60;

    private const PALAVRAS_VAZIAS = ['de', 'da', 'do', 'das', 'dos', 'em', 'no', 'na', 'nos', 'nas', 'para', 'pra', 'com', 'e', 'a', 'o', 'as', 'os', 'um', 'uma', 'perto', 'mim'];

    private const SISTEMA_SUGESTAO = <<<'TXT'
Você sugere, para cada página de um site, a busca principal que um cliente faria no Google para encontrar aquela página.
Regras:
- Português do Brasil, de 2 a 5 palavras, em minúsculas, do jeito que as pessoas digitam (ex.: "arquiteto em aracaju", "clínica de fisioterapia boituva").
- Quando a empresa atende uma cidade ou região, inclua a cidade nas páginas principais (início, serviços, contato).
- Use só o ramo, os serviços e a região informados. Não use o nome da empresa.
- Não repita a mesma busca em duas páginas.
- Em "pagina", repita exatamente o id da página (o texto antes do primeiro |).
Responda só com o JSON pedido.
TXT;

    /** @return array<int, array{id: string, nome: string, secoes: string[]}> */
    public static function paginas(array $schema): array
    {
        $out = [];
        foreach ($schema['pages'] ?? [] as $p) {
            if (($p['id'] ?? '') === 'global') {
                continue;
            }
            $out[] = ['id' => (string) $p['id'], 'nome' => (string) $p['nome'], 'secoes' => array_map(fn ($s) => (string) $s['nome'], $p['secoes'] ?? [])];
        }

        return $out;
    }

    /** @return array<string, string> paginaId => busca */
    public static function limpar(array $palavras, array $schema): array
    {
        $ids = array_column(self::paginas($schema), 'id');
        $out = [];
        foreach ($palavras as $id => $v) {
            $v = trim(preg_replace('/\s+/u', ' ', (string) $v));
            if (in_array((string) $id, $ids, true) && $v !== '') {
                $out[(string) $id] = mb_substr($v, 0, self::MAX);
            }
        }

        return $out;
    }

    /** @return array{palavras: array<string, string>, uso: array} */
    public static function sugerir(array $perfil, array $schema, ClienteIA $ia, ?string $pagina = null, array $atuais = []): array
    {
        $paginas = self::paginas($schema);
        if ($pagina !== null) {
            $paginas = array_values(array_filter($paginas, fn ($p) => $p['id'] === $pagina));
            if (! $paginas) {
                throw new \InvalidArgumentException('Página desconhecida.');
            }
        }
        $linhas = array_map(fn ($p) => "- {$p['id']} | {$p['nome']} | seções: ".implode(', ', $p['secoes']), $paginas);
        $usuario = "Empresa:\n".Perfil::texto($perfil)."\n\nPáginas do site (id | nome | seções):\n".implode("\n", $linhas);
        $usadas = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $atuais)));
        if ($pagina !== null && $usadas) {
            $usuario .= "\n\nSugira uma busca diferente para esta página. Não repita nenhuma destas, que já estão em uso ou foram descartadas: \"".implode('", "', $usadas).'".';
        }
        $r = $ia->gerarJSON(new Pedido('palavras', self::SISTEMA_SUGESTAO, $usuario,
            Esquema::obj(['paginas' => Esquema::lista(Esquema::obj(['pagina' => Esquema::str(), 'busca' => Esquema::str()]))]), esforco: 'low'));
        $chave = fn (string $t) => Str::lower(Str::ascii(trim($t)));
        $porChave = [];
        foreach ($paginas as $p) {
            $porChave[$chave($p['id'])] = $p['id'];
            $porChave[$chave($p['nome'])] ??= $p['id'];
        }
        $palavras = [];
        foreach ($r['dados']['paginas'] as $i => $x) {
            $id = $porChave[$chave($x['pagina'])] ?? $porChave[$chave(explode('|', $x['pagina'])[0])] ?? null;
            if ($id === null && count($r['dados']['paginas']) === count($paginas)) {
                $id = $paginas[$i]['id'];
            }
            if ($id !== null) {
                $palavras[$id] ??= mb_strtolower($x['busca']);
            }
        }

        return ['palavras' => self::limpar($palavras, $schema), 'uso' => $r['uso']];
    }

    /** Item que leva a palavra-chave da página: o primeiro título escrito pelo Gerador que tenha espaço para ela. */
    public static function alvo(array $ctx, string $paginaId): ?string
    {
        $palavra = $ctx['base']['palavrasChave'][$paginaId] ?? null;
        if (! $palavra) {
            return null;
        }
        $textos = array_values(array_filter($ctx['campos'], fn ($c) => $c['pagina']['id'] === $paginaId
            && ! in_array($c['classificacao'], ['automatico', 'arquivo', 'fato'], true)
            && $c['campo']['k'] === 'T' && $c['limiteValido']));
        foreach ($textos as $c) {
            if ((int) $c['campo']['max'] >= mb_strlen($palavra) + 10) {
                return "{$c['fkey']}.1";
            }
        }

        return null;
    }

    public static function palavraDoItem(array $ctx, array $campo, string $ikey): ?string
    {
        $pid = $campo['pagina']['id'];

        return self::alvo($ctx, $pid) === $ikey ? $ctx['base']['palavrasChave'][$pid] : null;
    }

    private static function normalizar(string $t): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]+/', ' ', Str::lower(Str::ascii($t)))));
    }

    /** A busca aparece inteira ou com todas as palavras importantes (aceita variações como arquiteto/arquitetura). */
    public static function contem(string $texto, string $palavra): bool
    {
        $t = self::normalizar($texto);
        $p = self::normalizar($palavra);
        if ($p === '' || str_contains(" {$t} ", " {$p} ")) {
            return true;
        }
        $doTexto = explode(' ', $t);
        foreach (explode(' ', $p) as $w) {
            if (mb_strlen($w) < 2 || in_array($w, self::PALAVRAS_VAZIAS, true)) {
                continue;
            }
            $raiz = substr($w, 0, min(strlen($w), 5));
            $achou = false;
            foreach ($doTexto as $x) {
                if (str_starts_with($x, $raiz)) {
                    $achou = true;
                    break;
                }
            }
            if (! $achou) {
                return false;
            }
        }

        return true;
    }

    public static function motivo(string $palavra): string
    {
        return "falta a busca \"{$palavra}\" (ajuda a página a aparecer no Google)";
    }
}
