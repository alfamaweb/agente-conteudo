<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AcessoCliente;
use App\Motor\Base\Perfil;
use App\Motor\Gerar\Ajustar;
use App\Motor\IA\Fabrica;
use App\Motor\Mapa\Chaves;
use App\Motor\Validar\Validar;
use App\Servidor\Convite;
use App\Servidor\Edicoes;
use App\Servidor\Fluxo;
use App\Servidor\Geracao;
use App\Servidor\Imagens;
use App\Models\Projeto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** As três telas do projeto (empresa, perguntas, textos), iguais para a Alfama (/p) e para o cliente (/c). */
class ProjetoController
{
    private function projeto(string $slug): Projeto
    {
        return Projeto::abrir($slug) ?? abort(404);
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

            return response()->json(['erro' => $e->getMessage()], 422);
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

        return view('telas.empresa', ['p' => $p, 'base' => $this->base($r), 'perfil' => $perfil ?? array_fill_keys(Perfil::CAMPOS, ''), 'temPerfil' => (bool) $perfil, 'resumo' => $resumo, 'erro' => $erro, 'trilha' => $this->trilha($r, $p, 'Sua empresa')]);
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

    public function salvarResumo(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $texto = trim((string) $r->input('resumo'));
        if ($texto === '') {
            return back()->with('erro', 'O resumo não pode ficar vazio.');
        }
        Fluxo::salvarResumo($p, $texto);
        if ($p->etapa === 'empresa') {
            $p->definirEtapa('perguntas');
        }

        return redirect("/{$this->base($r)}/{$slug}/perguntas");
    }

    // ---------- Perguntas ----------
    public function perguntas(Request $r, string $slug)
    {
        $p = $this->projeto($slug);
        $dados = ['p' => $p, 'base' => $this->base($r), 'trilha' => $this->trilha($r, $p, 'Perguntas'), 'erro' => null, 'perguntas' => [], 'baseEmpresa' => null, 'fora' => 0];
        if (! Fluxo::perfil($p)) {
            $dados['erro'] = 'Preencha primeiro a tela "Sua empresa".';

            return view('telas.perguntas', $dados);
        }
        try {
            $ia = Fabrica::doAmbiente();
            $q = Fluxo::perguntas($p, $ia);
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

                return ['ir' => "/{$this->base($r)}/{$slug}/textos"];
            }

            return [];
        });
    }

    public function refazerPerguntas(Request $r, string $slug)
    {
        return $this->json(fn () => Fluxo::perguntas($this->projeto($slug), Fabrica::doAmbiente(), true) ? [] : []);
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
            'temConvite' => Convite::existe($p), 'nImagens' => count(Imagens::lista($p)),
            'gerando' => in_array(Geracao::estado($p)['estado'], ['gerando', 'na_fila'], true),
            'pagina' => $r->query('pagina'), 'parte' => $r->query('parte'), 'trilha' => $this->trilha($r, $p, 'Textos prontos'),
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
            Fluxo::ajustar($this->projeto($slug), (string) $r->input('ikey'), $pedido, Fabrica::doAmbiente());
        });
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
            default => abort(404, 'Arquivo desconhecido.'),
        };

        return response($corpo, 200, ['Content-Type' => $tipo, 'Content-Disposition' => "attachment; filename=\"{$slug}-{$arquivo}\""]);
    }

    public function convite(Request $r, string $slug)
    {
        return $this->json(function () use ($slug) {
            $codigo = Convite::gerar($this->projeto($slug));

            return ['link' => url("/c/{$slug}/entrar").'?codigo='.$codigo];
        });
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
            return response()->view('link-indisponivel', [], 403)->withoutCookie(AcessoCliente::cookie($slug), "/c/{$slug}");
        }

        return redirect("/c/{$slug}/{$p->etapa}")->withCookie(cookie(AcessoCliente::cookie($slug), $codigo, 60 * 24 * 30, "/c/{$slug}", null, $r->isSecure(), true, false, 'lax'));
    }

    public function enviarParaAlfama(Request $r, string $slug)
    {
        return $this->json(fn () => ['em' => Convite::registrarEnvio($this->projeto($slug))['em']]);
    }
}
