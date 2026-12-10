<?php

namespace App\Servidor;

use App\Models\Classificacao;
use App\Models\Perfil as PerfilSalvo;
use App\Models\Pergunta;
use App\Models\Projeto;
use App\Models\Resposta;
use App\Motor\Base\Perfil;
use App\Motor\Gerar\Seo;
use App\Motor\Classificar\Classificar;
use App\Motor\Exportar\Docx;
use App\Motor\Exportar\Exportar;
use App\Motor\Exportar\Relatorio;
use App\Motor\Gerar\Ajustar;
use App\Motor\Gerar\Executar;
use App\Motor\IA\ClienteIA;
use App\Motor\IA\Precos;
use App\Motor\Json;
use App\Motor\Mapa\Chaves;
use App\Motor\Perguntas\Perguntas;

/** Operações das telas sobre um projeto: classificação, perfil, resumo, perguntas, textos e exportação. */
final class Fluxo
{
    // ---------- Classificação ----------
    public static function campos(Projeto $p, ClienteIA $ia): array
    {
        $salvas = $p->classificacoes()->get()->keyBy('fkey')->map(fn ($c) => $c->only(['classificacao', 'sugerido', 'origem']))->all();

        return Classificar::carregarOuClassificar(Chaves::listarCampos($p->schema()), $salvas, function (array $itens) use ($p) {
            $p->classificacoes()->delete();
            $p->classificacoes()->createMany($itens);
        }, $ia)['campos'];
    }

    public static function corrigirClassificacao(Projeto $p, array $mudancas, ClienteIA $ia): void
    {
        self::campos($p, $ia);
        foreach ($mudancas as $fkey => $nova) {
            if (in_array($nova, Classificar::VALIDAS, true)) {
                Classificacao::where('projeto_id', $p->id)->where('fkey', $fkey)->update(['classificacao' => $nova]);
            }
        }
    }

    // ---------- Perfil e resumo ----------
    private static function hashPerfil(array $perfil): string
    {
        unset($perfil['resumo']);

        return hash('sha256', Json::texto($perfil, false));
    }

    private static function coluna(string $campo): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $campo));
    }

    public static function perfil(Projeto $p): ?array
    {
        $salvo = $p->perfil()->first();
        if (! $salvo) {
            return null;
        }
        $perfil = [];
        foreach (Perfil::CAMPOS as $k) {
            $perfil[$k] = (string) $salvo->{self::coluna($k)};
        }

        return $perfil;
    }

    public static function salvarPerfil(Projeto $p, array $perfil): void
    {
        $limpo = [];
        foreach (Perfil::CAMPOS as $k) {
            $limpo[self::coluna($k)] = trim((string) ($perfil[$k] ?? ''));
        }
        PerfilSalvo::updateOrCreate(['projeto_id' => $p->id], $limpo);
    }

    /** @return array<string, string> paginaId => busca no Google */
    public static function palavrasChave(Projeto $p): array
    {
        return (array) ($p->perfil()->first()?->palavras_chave ?? []);
    }

    public static function salvarPalavrasChave(Projeto $p, array $palavras): void
    {
        $p->perfil()->first()?->update(['palavras_chave' => Seo::limpar($palavras, $p->schema())]);
    }

    public static function resumo(Projeto $p, ClienteIA $ia): string
    {
        $perfil = self::perfil($p) ?? throw new \RuntimeException('Preencha o cadastro da empresa primeiro.');
        $salvo = $p->perfil()->first();
        if ($salvo->resumo && $salvo->resumo_hash === self::hashPerfil($perfil)) {
            return $salvo->resumo;
        }
        $r = Perfil::gerarResumo($perfil, $ia);
        $salvo->update(['resumo' => $r['resumo'], 'resumo_hash' => self::hashPerfil($perfil)]);

        return $r['resumo'];
    }

    public static function salvarResumo(Projeto $p, string $resumo): void
    {
        $perfil = self::perfil($p) ?? throw new \RuntimeException('Preencha o cadastro da empresa primeiro.');
        $p->perfil()->update(['resumo' => trim($resumo), 'resumo_hash' => self::hashPerfil($perfil)]);
    }

    // ---------- Perguntas ----------
    /** @return array{perguntas: array, foraDoLimite: array}|null */
    public static function perguntasSalvas(Projeto $p): ?array
    {
        $linhas = $p->perguntas()->get();
        if ($linhas->isEmpty()) {
            return null;
        }
        $comoArray = fn ($q) => ['id' => $q->codigo, 'camada' => $q->camada, 'paginaId' => $q->pagina_id, 'fkeys' => $q->fkeys, 'texto' => $q->texto, 'pedeQuantidade' => $q->pede_quantidade];

        return [
            'perguntas' => $linhas->where('fora_do_limite', false)->map($comoArray)->values()->all(),
            'foraDoLimite' => $linhas->where('fora_do_limite', true)->map($comoArray)->values()->all(),
        ];
    }

    private static function gravarPerguntas(Projeto $p, array $salvar): void
    {
        $p->perguntas()->delete();
        $ordem = 0;
        foreach (['perguntas' => false, 'foraDoLimite' => true] as $lista => $fora) {
            foreach ($salvar[$lista] as $q) {
                Pergunta::create([
                    'projeto_id' => $p->id, 'ordem' => $ordem++, 'codigo' => $q['id'], 'camada' => $q['camada'], 'pagina_id' => $q['paginaId'],
                    'fkeys' => $q['fkeys'], 'texto' => $q['texto'], 'pede_quantidade' => $q['pedeQuantidade'], 'fora_do_limite' => $fora,
                ]);
            }
        }
    }

    /** Base da empresa usada na geração: perfil (com resumo) e respostas às perguntas. */
    public static function base(Projeto $p): ?array
    {
        $r = $p->resposta()->first();
        if (! $r) {
            return null;
        }
        $perfil = self::perfil($p) ?? [];
        if ($resumo = $p->perfil()->value('resumo')) {
            $perfil['resumo'] = $resumo;
        }

        return [
            'perfil' => $perfil, 'contexto' => $r->contexto, 'fatos' => $r->fatos, 'enviarDepois' => $r->enviar_depois,
            'quantidades' => self::ligarQuantidades($p->schema(), (array) $r->quantidades), 'paginasPuladas' => $r->paginas_puladas,
            'palavrasChave' => self::palavrasChave($p),
        ];
    }

    /** Campos da mesma seção com a mesma regra de quantidade ("1 por linha de produto") andam juntos: a foto e o nome de cada linha. */
    public static function ligarQuantidades(array $schema, array $quantidades): array
    {
        $grupos = [];
        foreach (Chaves::listarCampos($schema) as $c) {
            $q = trim((string) ($c['campo']['q'] ?? ''));
            if ($q !== '' && Chaves::qtyInfo($q)['flex']) {
                $grupos[Chaves::secaoId($c).'|'.mb_strtolower($q)][] = $c['fkey'];
            }
        }
        foreach ($grupos as $fkeys) {
            $n = max(array_map(fn ($f) => (int) ($quantidades[$f] ?? 0), $fkeys));
            if (count($fkeys) > 1 && $n > 0) {
                foreach ($fkeys as $f) {
                    $quantidades[$f] = $n;
                }
            }
        }

        return $quantidades;
    }

    private static function gravarBase(Projeto $p, array $base): void
    {
        Resposta::updateOrCreate(['projeto_id' => $p->id], [
            'contexto' => array_values($base['contexto']), 'fatos' => $base['fatos'], 'quantidades' => $base['quantidades'],
            'enviar_depois' => array_values($base['enviarDepois']), 'paginas_puladas' => array_values($base['paginasPuladas']),
        ]);
    }

    public static function perguntas(Projeto $p, ClienteIA $ia, bool $refazer = false): array
    {
        $salvas = self::perguntasSalvas($p);
        if ($salvas && ! $refazer) {
            return $salvas;
        }
        $campos = self::campos($p, $ia);
        $perfil = self::perfil($p) + ['resumo' => self::resumo($p, $ia)];
        $r = Perguntas::gerar($campos, $perfil, $ia, config('agente.limite_perguntas', 20));
        $salvar = ['perguntas' => $r['perguntas'], 'foraDoLimite' => $r['foraDoLimite']];
        $nova = Perguntas::montarBaseModelo($salvar, $perfil, $campos);
        $antiga = self::base($p);
        self::gravarPerguntas($p, $salvar);
        self::gravarBase($p, $antiga ? self::manterRespostas($nova, $antiga) : $nova);

        return $salvar;
    }

    /** Ao refazer as perguntas, o que já foi respondido continua valendo para os mesmos campos. */
    private static function manterRespostas(array $nova, array $antiga): array
    {
        $fkey = fn (string $k) => implode('.', array_slice(explode('.', $k), 0, 3));
        $perguntados = array_flip(array_map($fkey, array_keys($nova['fatos'])));
        foreach ((array) ($antiga['quantidades'] ?? []) as $k => $n) {
            if (array_key_exists($k, $nova['quantidades'])) {
                $nova['quantidades'][$k] = $n;
            }
        }
        foreach ((array) ($antiga['fatos'] ?? []) as $k => $v) {
            if (isset($perguntados[$fkey($k)]) && trim((string) $v) !== '') {
                $nova['fatos'][$k] = $v;
            }
        }
        foreach ($nova['contexto'] as &$c) {
            foreach ($antiga['contexto'] ?? [] as $a) {
                if ($a['paginaId'] === $c['paginaId'] && $a['pergunta'] === $c['pergunta']) {
                    $c['resposta'] = $a['resposta'];
                }
            }
        }
        unset($c);
        $nova['enviarDepois'] = array_values(array_unique([...$nova['enviarDepois'], ...array_filter($antiga['enviarDepois'] ?? [], fn ($f) => isset($perguntados[$f]))]));
        $nova['paginasPuladas'] = $antiga['paginasPuladas'] ?? [];

        return $nova;
    }

    /** @param array{contexto: array, fatos: array, enviarDepois: array, quantidades: array, paginasPuladas: array} $r */
    public static function salvarRespostas(Projeto $p, array $r): array
    {
        $base = self::base($p);
        $salvas = self::perguntasSalvas($p);
        if (! $base || ! $salvas) {
            throw new \RuntimeException('Gere as perguntas primeiro.');
        }
        foreach ($base['contexto'] as &$c) {
            foreach ($salvas['perguntas'] as $q) {
                if ($q['camada'] === 2 && $q['paginaId'] === $c['paginaId'] && $q['texto'] === $c['pergunta'] && array_key_exists($q['id'], $r['contexto'])) {
                    $c['resposta'] = trim((string) $r['contexto'][$q['id']]);
                    break;
                }
            }
        }
        unset($c);
        $foraDoLimite = array_filter($base['enviarDepois'], function ($f) use ($salvas) {
            foreach ($salvas['foraDoLimite'] as $q) {
                if (in_array($f, $q['fkeys'], true)) {
                    return true;
                }
            }

            return false;
        });
        $perguntados = [];
        foreach ($salvas['perguntas'] as $q) {
            foreach ($q['camada'] === 3 ? $q['fkeys'] : [] as $f) {
                $perguntados[$f] = true;
            }
        }
        foreach ($r['quantidades'] as $k => $v) {
            if (isset($perguntados[$k]) && array_key_exists($k, $base['quantidades'])) {
                $base['quantidades'][$k] = max(1, min(50, (int) $v));
            }
        }
        foreach ($r['fatos'] as $k => $v) {
            if (! preg_match('/^(.+\.\d+)\.(\d+)(\.u)?$/', (string) $k, $m) || ! isset($perguntados[$m[1]])) {
                continue;
            }
            if ((int) $m[2] <= ($base['quantidades'][$m[1]] ?? PHP_INT_MAX)) {
                $base['fatos'][$k] = mb_substr(trim((string) $v), 0, 5000);
            }
        }
        foreach (array_keys($base['fatos']) as $k) {
            if (preg_match('/^(.+\.\d+)\.(\d+)(\.u)?$/', $k, $m) && (int) $m[2] > ($base['quantidades'][$m[1]] ?? PHP_INT_MAX)) {
                unset($base['fatos'][$k]);
            }
        }
        $base['enviarDepois'] = array_values(array_unique([...$foraDoLimite, ...array_filter($r['enviarDepois'], fn ($f) => isset($perguntados[$f]))]));
        $paginas = array_column($p->schema()['pages'], 'id');
        $base['paginasPuladas'] = array_values(array_intersect(array_unique($r['paginasPuladas']), $paginas));
        self::gravarBase($p, $base);

        return $base;
    }

    // ---------- Textos ----------
    /** @return array{ctx: array, base: array, campos: array} */
    public static function contexto(Projeto $p, ClienteIA $ia): array
    {
        $base = self::base($p) ?? throw new \RuntimeException('Faltam o cadastro e as perguntas.');
        $campos = self::campos($p, $ia);

        return ['ctx' => ['schema' => $p->schema(), 'campos' => $campos, 'base' => $base, 'jaEscrito' => []], 'base' => $base, 'campos' => $campos];
    }

    public static function resultadosComEdicoes(Projeto $p): array
    {
        return Edicoes::aplicar(Geracao::resultados($p), Edicoes::ler($p));
    }

    public static function editar(Projeto $p, ClienteIA $ia, string $ikey, string $texto, ?string $destino): array
    {
        return Edicoes::salvar($p, self::contexto($p, $ia)['ctx'], $ikey, ['texto' => $texto, 'destino' => $destino, 'origem' => 'edicao']);
    }

    public static function ajustar(Projeto $p, string $ikey, string $pedido, ClienteIA $ia): void
    {
        $ctx = self::contexto($p, $ia)['ctx'];
        $atual = null;
        foreach (self::resultadosComEdicoes($p) as $r) {
            foreach ($r['campos'] as $c) {
                if ($c['ikey'] === $ikey) {
                    $atual = $c;
                }
            }
        }
        if (! $atual) {
            throw new \RuntimeException('Campo não encontrado.');
        }
        $r = Ajustar::campo($ctx, $atual, $pedido, $ia);
        Edicoes::salvar($p, $ctx, $ikey, ['texto' => $r['campo']['texto'] ?? '', 'destino' => $atual['destino'] ?? null, 'origem' => 'ajuste', 'porque' => $r['campo']['porque'] ?? null]);
    }

    /** Páginas, seções e campos prontos para a tela de textos (com edições, aprovações, posição no layout e imagens). */
    public static function vistaTextos(Projeto $p, ClienteIA $ia, string $base = 'p'): array
    {
        $schema = $p->schema();
        $porFkey = array_column(self::campos($p, $ia), null, 'fkey');
        $edicoes = Edicoes::ler($p);
        $aprovadas = array_flip(Edicoes::aprovacoes($p));
        $resultados = array_column(Edicoes::aplicar(Geracao::resultados($p), $edicoes), null, 'secaoId');
        $enviadas = Imagens::lista($p);
        $quantidades = self::base($p)['quantidades'] ?? [];
        $palavras = self::palavrasChave($p);
        $achadas = Posicoes::ler($p);
        $ctxSeo = ['base' => ['palavrasChave' => $palavras], 'campos' => array_values($porFkey)];
        $paginas = [];
        foreach ($schema['pages'] as $pg) {
            $alvoSeo = Seo::alvo($ctxSeo, $pg['id']);
            $secoes = [];
            foreach ($pg['secoes'] as $i => $s) {
                $id = $pg['id'].'.'.($i + 1);
                $r = $resultados[$id] ?? null;
                if (! $r) {
                    continue;
                }
                $campos = [];
                foreach (self::comTodasAsImagens($r['campos'], $porFkey, $quantidades) as $c) {
                    $cc = $porFkey[$c['fkey']] ?? null;
                    if (! $cc) {
                        continue;
                    }
                    $f = $cc['campo'];
                    $item = (int) substr(strrchr($c['ikey'], '.'), 1);
                    $v = [
                        'ikey' => $c['ikey'], 'fkey' => $c['fkey'], 'nome' => $f['n'], 'item' => $item, 'k' => $f['k'],
                        'min' => $f['min'] ?? null, 'max' => $f['max'] ?? null, 'classificacao' => $cc['classificacao'],
                        'editavel' => in_array($f['k'], ['T', 'B'], true) && $cc['limiteValido'], 'editado' => isset($edicoes[$c['ikey']]),
                        'botaoInterno' => $f['k'] === 'B' && ($f['lk']['t'] ?? null) === 'int',
                        'texto' => $c['texto'] ?? null, 'destino' => $c['destino'] ?? null, 'porque' => $c['porque'] ?? null,
                        'situacao' => $c['situacao'], 'alertas' => $c['alertas'] ?? [],
                        'pos' => self::posicaoDoItem($f, $item) ?? ($achadas[$id][$c['fkey']][$item - 1] ?? null),
                    ];
                    if (in_array($f['k'], ['I', 'C'], true)) {
                        $v['tamanho'] = ['computador' => $f['d'] ?? null, 'celular' => $f['m'] ?? null, 'formato' => $f['f'] ?? null, 'dica' => $f['desc'] ?? null];
                        $v['imagens'] = [];
                        foreach (['desktop' => $c['ikey'], 'celular' => "{$c['ikey']}.m"] as $versao => $k) {
                            if ($img = $enviadas[$k] ?? null) {
                                $v['imagens'][$versao] = ['url' => "/{$base}/{$p->slug}/imagem/{$img['arquivo']}?v=".urlencode($img['em']), 'nome' => $img['nomeOriginal'], 'bytes' => $img['bytes']];
                            }
                        }
                    }
                    $campos[] = $v;
                }
                foreach ($campos as &$cv) {
                    $q = mb_strtolower(trim((string) ($porFkey[$cv['fkey']]['campo']['q'] ?? '')));
                    if (in_array($cv['k'], ['I', 'C'], true) && $q !== '') {
                        $par = collect($campos)->first(fn ($o) => $o['k'] === 'T' && $o['item'] === $cv['item'] && $o['texto']
                            && mb_strtolower(trim((string) ($porFkey[$o['fkey']]['campo']['q'] ?? ''))) === $q);
                        $cv['de'] = $par['texto'] ?? null;
                    }
                }
                unset($cv);
                $secoes[] = [
                    'id' => $id, 'nome' => $s['nome'], 'y' => $s['y'] ?? null, 'h' => $s['h'] ?? null, 'aprovada' => isset($aprovadas[$id]),
                    'status' => $r['status'], 'erro' => $r['erro'] ?? null, 'sugestoes' => $r['sugestoesImagem'], 'campos' => $campos,
                    'localizar' => ! array_key_exists($id, $achadas) && collect($campos)->contains(fn ($c) => $c['editavel'] && ! $c['pos']),
                    'busca' => $alvoSeo && in_array($alvoSeo, array_column($campos, 'ikey'), true) ? ['palavra' => $palavras[$pg['id']], 'ikey' => $alvoSeo] : null,
                ];
            }
            if ($secoes) {
                $paginas[] = ['id' => $pg['id'], 'nome' => $pg['nome'], 'img' => $pg['img'] ?? null, 'W' => $pg['W'], 'H' => $pg['H'], 'secoes' => $secoes];
            }
        }

        return ['paginas' => $paginas, 'nomesPaginas' => Chaves::paginasDoSite($schema)];
    }

    /** Posição do item no layout: "pos" vale para o 1º item; "posItens" (lista) traz a de cada item repetido, quando o mapa tiver. */
    private static function posicaoDoItem(array $f, int $item): ?array
    {
        if (! empty($f['posItens'][$item - 1])) {
            return $f['posItens'][$item - 1];
        }

        return $item === 1 && ! empty($f['pos']) ? $f['pos'] : null;
    }

    /** Mostra um campo de imagem para cada item (as 4 fotos das 4 linhas), mesmo em partes geradas antes de a quantidade mudar. */
    private static function comTodasAsImagens(array $campos, array $porFkey, array $quantidades): array
    {
        $out = [];
        $vistos = array_flip(array_column($campos, 'ikey'));
        foreach ($campos as $i => $c) {
            $out[] = $c;
            $cc = $porFkey[$c['fkey']] ?? null;
            $proximo = $campos[$i + 1]['fkey'] ?? null;
            if (! $cc || ! in_array($cc['campo']['k'], ['I', 'C'], true) || $proximo === $c['fkey']) {
                continue;
            }
            foreach (Chaves::listarItens($cc, $quantidades[$c['fkey']] ?? null) as $ikey) {
                if (! isset($vistos[$ikey])) {
                    $out[] = ['ikey' => $ikey, 'fkey' => $c['fkey'], 'texto' => null, 'situacao' => ['tipo' => 'vazio'], 'alertas' => []];
                }
            }
        }

        return $out;
    }

    // ---------- Exportação ----------
    /** @return callable(string):string nome do campo do mapa a partir da ikey */
    public static function nomeDoCampo(Projeto $p): callable
    {
        $nomes = [];
        foreach (Chaves::listarCampos($p->schema()) as $c) {
            $nomes[$c['fkey']] = $c['campo']['n'];
        }

        return fn (string $ikey) => $nomes[implode('.', array_slice(explode('.', $ikey), 0, 3))] ?? 'imagem';
    }

    public static function exportacao(Projeto $p, ClienteIA $ia): array
    {
        ['base' => $base, 'campos' => $campos] = self::contexto($p, $ia);
        $schema = $p->schema();
        $resultados = self::resultadosComEdicoes($p);
        $entrada = Executar::montarEntrada($schema, $campos, $base, $resultados);
        $entrada['arquivos'] = Imagens::nomesNoZip($p, self::nomeDoCampo($p));
        $comRedacao = count(array_unique(array_map([Chaves::class, 'secaoId'], array_filter($campos, fn ($c) => $c['classificacao'] === 'redacao'))));
        $rel = Relatorio::gerar($resultados, $campos, Precos::carregar(), $comRedacao);

        return [
            'json' => Exportar::json($schema['site'] ?? '', $entrada),
            'csv' => Exportar::csv(Exportar::linhas($entrada)),
            'docx' => fn () => Docx::gerar($schema, $campos, $resultados, $entrada['arquivos']),
            'relatorio' => $rel['markdown'],
            'wordpress' => fn () => self::pacoteWordpress($p, $schema['site'] ?? '', $entrada),
        ];
    }

    /**
     * Pacote para o plugin Mapa de Conteúdo (Importar conteúdo do Gerador): respostas.json no formato do formulário,
     * com a lista "arquivos" (chave do plugin => caminho no zip), a planilha e as imagens em arquivos/.
     */
    private static function pacoteWordpress(Projeto $p, string $site, array $entrada): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'wp');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $arquivos = [];
        foreach (Imagens::lista($p) as $k => $img) {
            $caminho = "{$p->dir}/imagens/{$img['arquivo']}";
            if (! is_file($caminho)) {
                continue;
            }
            $celular = str_ends_with($k, '.m');
            $ikey = $celular ? substr($k, 0, -2) : $k;
            $ext = pathinfo($img['arquivo'], PATHINFO_EXTENSION);
            $noZip = 'arquivos/'.str_replace('.', '-', $ikey).($celular ? '-celular' : '').".{$ext}";
            $zip->addFile($caminho, $noZip);
            $arquivos["{$ikey}|".($celular ? 'm' : 'c')] = ['caminho' => $noZip, 'nome' => pathinfo($img['nomeOriginal'], PATHINFO_FILENAME).".{$ext}"];
        }
        $zip->addFromString('respostas.json', Json::texto([
            'site' => $site, 'gerado_em' => now()->toISOString(), 'versao' => 1, 'origem' => 'agente-de-conteudo',
            'respostas' => Exportar::estado($entrada), 'linhas' => Exportar::linhas($entrada), 'arquivos' => Json::objeto($arquivos),
        ]));
        $zip->addFromString('respostas.csv', Exportar::csv(Exportar::linhas($entrada)));
        $zip->close();
        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }
}
