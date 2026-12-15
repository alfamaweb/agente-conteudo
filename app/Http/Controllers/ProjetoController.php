<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AcessoCliente;
use App\Motor\Base\Perfil;
use App\Motor\Gerar\Ajustar;
use App\Motor\Gerar\Seo;
use App\Motor\IA\ErroCotaEsgotada;
use App\Motor\IA\Fabrica;
use App\Motor\Mapa\Chaves;
use App\Motor\Validar\Validar;
use App\Servidor\Convite;
use App\Servidor\Edicoes;
use App\Servidor\Fluxo;
use App\Servidor\Geracao;
use App\Servidor\Imagens;
use App\Servidor\Posicoes;
use App\Servidor\PreparoPerguntas;
use App\Servidor\Versoes;
use App\Models\Projeto;
use App\Servidor\Consumo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** As três telas do projeto (empresa, perguntas, textos), iguais para a Alfama (/p) e para o cliente (/c). */
class ProjetoController
{
    private function projeto(string $slug): Projeto
    {
        $p = Projeto::abrir($slug) ?? abort(404);
        Consumo::para($p, request()->segment(1) === 'c' ? 'cliente' : 'equipe');

        return $p;
    }

    private function base(Request $r): string
    {
        return $r->segment(1) === 'c' ? 'c' : 'p';
    }

    private function trilha(Request $r, Projeto $p, string $tela): array
    {
        return $this->base($r) === 'c' ? [$p->nome, $tela] : ['Início', $p->nome, $tela];
    }

    /** Executa uma ação e responde em JSON: {ok: true, ...} ou {erro} com status 422. */
    private function json(callable $fn): JsonResponse
    {
        try {
            return response()->json(['ok' => true] + ($fn() ?? []));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['erro' => $e instanceof ErroCotaEsgotada ? Consumo::mensagemCota() : $e->getMessage()], 422);
        }
    }

    // ---------- Sua empresa ----------
    public function empresa(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $perfil = Fluxo::perfil($p);
        $resumo = null;
        $erro = null;
        if ($perfil) {
            try {
                $resumo = Fluxo::resumo($p, Fabrica::doAmbiente());
            } catch (\Throwable $e) {
                $erro = $e->getMessage();
            }
        }

        return view('telas.empresa', ['p' => $p, 'base' => $this->base($r), 'perfil' => $perfil ?? array_fill_keys(Perfil::CAMPOS, ''), 'temPerfil' => (bool) $perfil, 'resumo' => $resumo, 'erro' => $erro, 'trilha' => $this->trilha($r, $p, 'Sua empresa'),
            'paginas' => Seo::paginas($p->schema()), 'palavras' => $perfil ? Fluxo::palavrasChave($p) : []]);
    }

    public function salvarPerfil(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $f = array_map(fn ($v) => trim((string) $v), $r->only(Perfil::CAMPOS));
        $falta = match (true) {
            ! ($f['nome'] ?? '') || ! ($f['ramo'] ?? '') || ! ($f['regiao'] ?? '') => 'Preencha o nome, o ramo e a região.',
            ! ($f['sobre'] ?? '') || ! ($f['oQueFaz'] ?? '') || ! ($f['publico'] ?? '') => 'Conte sobre a empresa, o que ela faz e para quem.',
            ! ($f['tom'] ?? '') || ! ($f['objetivo'] ?? '') => 'Escolha o tom de voz e o objetivo do site.',
            default => null,
        };
        if ($falta) {
            return back()->withInput()->with('erro', $falta);
        }
        Fluxo::salvarPerfil($p, $f);

        return redirect("/{$this->base($r)}/{$slug}/empresa#resumo");
    }

    public function sugerirPalavras(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $p = $this->projeto($slug);
            $perfil = Fluxo::perfil($p) ?? throw new \RuntimeException('Preencha o cadastro da empresa primeiro.');
            $pagina = $r->filled('pagina') ? (string) $r->input('pagina') : null;
            $atuais = array_slice(array_map('strval', (array) $r->input('atuais', [])), 0, 60);

            return ['palavras' => Seo::sugerir($perfil, $p->schema(), Fabrica::doAmbiente(), $pagina, $atuais)['palavras']];
        });
    }

    public function salvarResumo(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $texto = trim((string) $r->input('resumo'));
        if ($texto === '') {
            return back()->with('erro', 'O resumo não pode ficar vazio.');
        }
        Fluxo::salvarResumo($p, $texto);
        Fluxo::salvarPalavrasChave($p, (array) $r->input('palavras', []));
        if ($p->etapa === 'empresa') {
            $p->definirEtapa('perguntas');
        }

        return redirect("/{$this->base($r)}/{$slug}/perguntas");
    }

    // ---------- Perguntas ----------
    public function perguntas(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $dados = ['p' => $p, 'base' => $this->base($r), 'trilha' => $this->trilha($r, $p, 'Perguntas'), 'erro' => null, 'perguntas' => [], 'baseEmpresa' => null, 'fora' => 0, 'preparo' => null];
        if (! Fluxo::perfil($p)) {
            $dados['erro'] = 'Preencha primeiro a tela "Sua empresa".';

            return view('telas.perguntas', $dados);
        }
        $preparo = PreparoPerguntas::estado($p);
        if ($preparo['estado'] === 'parado') {
            PreparoPerguntas::iniciar($p, false, Consumo::origem());
            $preparo = PreparoPerguntas::estado($p);
        }
        $q = Fluxo::perguntasSalvas($p);
        if ($preparo['estado'] === 'preparando' || ! $q) {
            $dados['preparo'] = $preparo;

            return view('telas.perguntas', $dados);
        }
        if ($preparo['estado'] === 'erro') {
            $dados['preparo'] = $preparo;
        }
        try {
            $ia = Fabrica::doAmbiente();
            $campos = array_column(Fluxo::campos($p, $ia), null, 'fkey');
            $nomes = array_column($p->schema()['pages'], 'nome', 'id');
            $dados['baseEmpresa'] = Fluxo::base($p);
            $dados['fora'] = count($q['foraDoLimite']);
            $dados['perguntas'] = array_map(fn ($q) => [
                'id' => $q['id'], 'camada' => $q['camada'], 'paginaId' => $q['paginaId'], 'paginaNome' => $nomes[$q['paginaId']] ?? $q['paginaId'], 'texto' => $q['texto'],
                'campos' => array_map(function ($fk) use ($campos) {
                    $c = $campos[$fk];
                    $qi = Chaves::qtyInfo($c['campo']['q'] ?? null);

                    return ['fkey' => $fk, 'nome' => $c['campo']['n'], 'destinoFato' => $c['destinoFato'], 'repetivel' => $qi['flex'],
                        'tipo' => $c['destinoFato'] ? 'url' : ($c['campo']['k'] === 'L' ? Validar::tipoDoDado($c['campo']) : 'txt'),
                        'min' => $c['campo']['k'] === 'T' ? ($c['campo']['min'] ?? null) : null, 'maxLetras' => $c['campo']['k'] === 'T' ? ($c['campo']['max'] ?? null) : null,
                        'max' => is_finite($qi['max']) ? $qi['max'] : 20, 'fixos' => $qi['flex'] ? 1 : $qi['init'], 'formato' => $c['campo']['desc'] ?? ''];
                }, $q['fkeys']),
            ], $q['perguntas']);
        } catch (\Throwable $e) {
            report($e);
            $dados['erro'] = $e->getMessage();
        }

        return view('telas.perguntas', $dados);
    }

    public function salvarRespostas(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $p = $this->projeto($slug);
            Fluxo::salvarRespostas($p, [
                'contexto' => (array) $r->input('contexto', []), 'fatos' => (array) $r->input('fatos', []),
                'enviarDepois' => (array) $r->input('enviarDepois', []), 'quantidades' => (array) $r->input('quantidades', []),
                'paginasPuladas' => (array) $r->input('paginasPuladas', []),
            ]);
            if ($r->boolean('seguir')) {
                $p->definirEtapa('textos');
                Geracao::iniciar($p);

                return ['ir' => "/{$this->base($r)}/{$slug}/textos"];
            }

            return [];
        });
    }

    public function refazerPerguntas(Request $r, string $slug)
    {
        return $this->json(function () use ($slug) {
            if ($b = Fabrica::bloqueio()) {
                throw new \DomainException($b);
            }
            PreparoPerguntas::iniciar($this->projeto($slug), true, Consumo::origem());

            return [];
        });
    }

    public function estadoPerguntas(Request $r, string $slug)
    {
        return response()->json(PreparoPerguntas::estado($this->projeto($slug)));
    }

    // ---------- Textos ----------
    public function textos(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $base = $this->base($r);
        $vista = null;
        $erro = null;
        try {
            $vista = Fluxo::vistaTextos($p, Fabrica::doAmbiente(), $base);
        } catch (\Throwable $e) {
            report($e);
            $erro = $e->getMessage();
        }
        $envio = Convite::envio($p);
        if ($base === 'p' && $envio && ! $envio['visto']) {
            Convite::marcarVisto($p);
        }

        return view('telas.textos', [
            'p' => $p, 'base' => $base, 'cliente' => $base === 'c', 'vista' => $vista, 'erro' => $erro, 'envio' => $envio,
            'versoes' => Versoes::todas($p), 'limiteVersoes' => Versoes::limite(),
            'nImagens' => count(Imagens::lista($p)),
            'gerando' => in_array(Geracao::estado($p)['estado'], ['gerando', 'na_fila'], true),
            'pagina' => $r->query('pagina'), 'parte' => $r->query('parte'), 'usar' => $r->segment(3) === 'usar',
            'trilha' => $this->trilha($r, $p, $r->segment(3) === 'usar' ? 'Aprovar e usar' : 'Textos prontos'),
        ]);
    }

    public function gerar(Request $r, string $slug)
    {
        return $this->json(fn () => ['estado' => Geracao::iniciar($this->projeto($slug))]);
    }

    public function estado(Request $r, string $slug)
    {
        return response()->json(Geracao::estado($this->projeto($slug)));
    }

    public function editar(Request $r, string $slug)
    {
        return $this->json(fn () => ['edicao' => Fluxo::editar($this->projeto($slug), Fabrica::doAmbiente(), (string) $r->input('ikey'), (string) $r->input('texto'), $r->has('destino') ? (string) $r->input('destino') : null)]);
    }

    public function posicoes(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $jpeg = base64_decode(preg_replace('#^data:image/jpeg;base64,#', '', (string) $r->input('imagem')), true);
            if ($jpeg === false) {
                throw new \InvalidArgumentException('Print da seção inválido.');
            }

            return ['posicoes' => Posicoes::localizar($this->projeto($slug), Fabrica::doAmbiente(), (string) $r->input('secao'), $jpeg)];
        });
    }

    public function desfazer(Request $r, string $slug)
    {
        return $this->json(fn () => Edicoes::descartar($this->projeto($slug), (string) $r->input('ikey')));
    }

    public function ajustar(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $pedido = (string) $r->input('pedido');
            if (! in_array($pedido, Ajustar::PEDIDOS, true)) {
                throw new \InvalidArgumentException('Pedido de ajuste desconhecido.');
            }
            $p = $this->projeto($slug);
            $ikey = (string) $r->input('ikey');
            $cliente = $this->base($r) === 'c';
            if ($cliente) {
                Versoes::conferir($p, $ikey);
            }
            Fluxo::ajustar($p, $ikey, $pedido, Fabrica::doAmbiente());
            if ($cliente) {
                Versoes::gastar($p, $ikey);
            }
        });
    }

    public function liberarVersoes(Request $r, string $slug)
    {
        return $this->json(fn () => Versoes::liberar($this->projeto($slug), (string) $r->input('ikey')));
    }

    public function aprovar(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $p = $this->projeto($slug);
            $id = (string) $r->input('secao');
            $r->boolean('aprovar') ? Edicoes::aprovar($p, $id) : Edicoes::desaprovar($p, $id);
        });
    }

    public function enviarImagem(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $f = $r->file('arquivo') ?? throw new \InvalidArgumentException('Escolha uma imagem.');
            Imagens::salvar($this->projeto($slug), (string) $r->input('ikey'), $r->input('versao') === 'celular' ? 'celular' : 'desktop', $f->getClientOriginalName(), file_get_contents($f->getRealPath()));
        });
    }

    public function removerImagem(Request $r, string $slug)
    {
        return $this->json(fn () => Imagens::remover($this->projeto($slug), (string) $r->input('ikey'), $r->input('versao') === 'celular' ? 'celular' : 'desktop'));
    }

    public function captura(string $slug, string $img)
    {
        $arq = $this->projeto($slug)->caminhoCaptura($img) ?? abort(404);

        return response()->file($arq, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=3600']);
    }

    public function imagem(string $slug, string $arquivo)
    {
        $img = Imagens::arquivo($this->projeto($slug), $arquivo) ?? abort(404);

        return response()->file($img['caminho'], [
            'Content-Type' => $img['tipo'], 'Cache-Control' => 'private, no-cache', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    // ---------- Só a Alfama ----------
    public function baixar(string $slug, string $arquivo)
    {
        $p = $this->projeto($slug);
        if ($arquivo === 'imagens.zip') {
            $zip = Imagens::zip($p, Fluxo::nomeDoCampo($p)) ?? abort(404, 'Nenhuma imagem enviada ainda.');

            return response($zip, 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => "attachment; filename=\"{$slug}-imagens.zip\""]);
        }
        try {
            $x = Fluxo::exportacao($p, Fabrica::doAmbiente());
        } catch (\Throwable $e) {
            return response($e->getMessage(), 400);
        }
        [$tipo, $corpo] = match ($arquivo) {
            'respostas.json' => ['application/json; charset=utf-8', $x['json']],
            'respostas.csv' => ['text/csv; charset=utf-8', $x['csv']],
            'textos.docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', ($x['docx'])()],
            'relatorio.md' => ['text/markdown; charset=utf-8', $x['relatorio']],
            'pacote-wordpress.zip' => ['application/zip', ($x['wordpress'])()],
            default => abort(404, 'Arquivo desconhecido.'),
        };

        return response($corpo, 200, ['Content-Type' => $tipo, 'Content-Disposition' => "attachment; filename=\"{$slug}-{$arquivo}\""]);
    }

    public function convite(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $p = $this->projeto($slug);
            if (filled($r->input('chave'))) {
                $this->guardarChave($p, (string) $r->input('chave'));
            }
            $codigo = Convite::gerar($p);

            return ['link' => url("/c/{$slug}/entrar").'?codigo='.$codigo, 'validade' => Convite::validade($p)->setTimezone('America/Sao_Paulo')->format('d/m/Y'), 'chavePropria' => (bool) $p->chave_ia];
        });
    }

    public function chave(Request $r, string $slug)
    {
        return $this->json(function () use ($r, $slug) {
            $p = $this->projeto($slug);
            if (blank($r->input('chave'))) {
                $p->update(['chave_ia' => null]);
            } else {
                $this->guardarChave($p, (string) $r->input('chave'));
            }

            return ['chavePropria' => (bool) $p->chave_ia];
        });
    }

    private function guardarChave(Projeto $p, string $chave): void
    {
        $chave = trim($chave);
        if (! preg_match('/^\S{20,300}$/', $chave)) {
            throw new \DomainException('A chave da IA parece incompleta. Cole a chave inteira, sem espaços.');
        }
        $p->update(['chave_ia' => $chave]);
    }

    public function campos(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $erro = null;
        $campos = [];
        try {
            $campos = Fluxo::campos($p, Fabrica::doAmbiente());
        } catch (\Throwable $e) {
            $erro = $e->getMessage();
        }

        return view('telas.campos', ['p' => $p, 'base' => 'p', 'campos' => $campos, 'erro' => $erro, 'trilha' => ['Início', $p->nome, 'Tipo dos campos']]);
    }

    public function salvarCampos(Request $r, string $slug)
    {
        Fluxo::corrigirClassificacao($this->projeto($slug), (array) $r->input('classificacao', []), Fabrica::doAmbiente());

        return back()->with('ok', 'Tipos salvos. As perguntas e os textos usam a classificação nova quando forem refeitos.');
    }

    // ---------- Só o cliente ----------
    public function entrar(Request $r, string $slug)
    {
        $p = Projeto::abrir($slug);
        $codigo = (string) $r->query('codigo');
        if (! $p || ! Convite::valido($p, $codigo)) {
            return response()->view('link-indisponivel', ['vencido' => $p && Convite::vencido($p)], 403)->withoutCookie(AcessoCliente::cookie($slug), "/c/{$slug}");
        }

        return redirect("/c/{$slug}/{$p->etapa}")->withCookie(cookie(AcessoCliente::cookie($slug), $codigo, 60 * 24 * config('agente.validade_link_dias'), "/c/{$slug}", null, $r->isSecure(), true, false, 'lax'));
    }

    public function enviarParaAlfama(Request $r, string $slug)
    {
        return $this->json(fn () => ['em' => Convite::registrarEnvio($this->projeto($slug))['em']]);
    }
}
