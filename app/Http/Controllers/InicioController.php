<?php

namespace App\Http\Controllers;

use App\Motor\Mapa\ErroPacote;
use App\Servidor\Consumo;
use App\Servidor\Convite;
use App\Servidor\Edicoes;
use App\Servidor\Mapas;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class InicioController
{
    public function index()
    {
        $sinc = Mapas::sincronizar();
        $projetos = array_map(function (Projeto $p) {
            try {
                $s = $p->schema();
                $total = $p->secoesGeradas()->distinct()->count('secao_id')
                    ?: array_sum(array_map(fn ($pg) => count($pg['secoes']), $s['pages']));
                $img = collect($s['pages'])->first(fn ($pg) => ! empty($pg['img']))['img'] ?? null;
            } catch (\Throwable) {
                $total = 0;
                $img = null;
            }

            return ['p' => $p, 'img' => $img, 'total' => $total, 'aprovadas' => count(Edicoes::aprovacoes($p)), 'envio' => Convite::envio($p)];
        }, Projeto::listar());

        return view('inicio', [
            'consumo' => Consumo::resumo(),
            'projetos' => $projetos, 'erros' => $sinc['erros'], 'pasta' => basename(config('agente.mapas')),
            'novos' => count(array_filter($projetos, fn ($x) => $x['envio'] && ! $x['envio']['visto'])),
        ]);
    }

    public function uso(Request $r)
    {
        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $r->query('mes')) ? Carbon::createFromFormat('Y-m-d', $r->query('mes').'-01') : now();
        $meses = collect(range(0, 5))->map(fn ($i) => now()->startOfMonth()->subMonths($i))
            ->map(fn ($m) => ['mes' => $m, 'tokens' => Consumo::tokensDoMes($m)])->all();

        return view('uso', ['c' => Consumo::resumo($mes), 'meses' => $meses]);
    }

    public function criar(Request $r)
    {
        $nome = trim((string) $r->input('nome'));
        $arquivo = $r->file('arquivo');
        if ($nome === '') {
            return back()->withInput()->with('erroNovo', 'Dê um nome ao cliente.');
        }
        if (! $arquivo || ! $arquivo->isValid()) {
            return back()->withInput()->with('erroNovo', 'Escolha o arquivo pacote-cliente.zip.');
        }
        try {
            $p = Projeto::criar($nome, file_get_contents($arquivo->getRealPath()));
        } catch (ErroPacote $e) {
            return back()->withInput()->with('erroNovo', implode(' · ', $e->problemas));
        }

        return redirect("/p/{$p->slug}/empresa");
    }
}
