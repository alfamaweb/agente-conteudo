<?php

use App\Http\Controllers\ConfiguracoesController;
use App\Http\Controllers\EntrarController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ProjetoController as P;
use App\Http\Middleware\AcessoCliente;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [EntrarController::class, 'formulario'])->name('login');
    Route::post('/entrar', [EntrarController::class, 'entrar'])->middleware('throttle:10,1');
    Route::get('/entrar/google', [EntrarController::class, 'google'])->middleware('throttle:20,1');
    Route::get('/entrar/google/retorno', [EntrarController::class, 'retorno'])->middleware('throttle:20,1');
});
Route::post('/sair', [EntrarController::class, 'sair'])->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/', [InicioController::class, 'index']);
    Route::post('/projetos', [InicioController::class, 'criar']);
    Route::get('/uso', [InicioController::class, 'uso']);
    Route::get('/configuracoes', [ConfiguracoesController::class, 'index']);
    Route::post('/configuracoes', [ConfiguracoesController::class, 'salvar']);
    Route::post('/configuracoes/testar', [ConfiguracoesController::class, 'testar'])->middleware('throttle:10,1');
    Route::post('/configuracoes/chave/remover', [ConfiguracoesController::class, 'removerChave']);
});

Route::get('/c/{slug}/entrar', [P::class, 'entrar']);

foreach (['p' => ['auth'], 'c' => [AcessoCliente::class]] as $base => $middleware) {
    Route::prefix("{$base}/{slug}")->middleware($middleware)->group(function () use ($base) {
        $rotas = [
            ['get', 'empresa', 'empresa'], ['post', 'empresa', 'salvarPerfil'], ['post', 'resumo', 'salvarResumo'], ['post', 'palavras/sugerir', 'sugerirPalavras'],
            ['get', 'perguntas', 'perguntas'], ['post', 'perguntas', 'salvarRespostas'], ['post', 'perguntas/refazer', 'refazerPerguntas'], ['get', 'perguntas/estado', 'estadoPerguntas'],
            ['get', 'textos', 'textos'], ['get', 'usar', 'textos'], ['post', 'gerar', 'gerar'], ['get', 'estado', 'estado'],
            ['post', 'editar', 'editar'], ['post', 'posicoes', 'posicoes'], ['post', 'desfazer', 'desfazer'], ['post', 'ajustar', 'ajustar'], ['post', 'aprovar', 'aprovar'],
            ['post', 'imagem', 'enviarImagem'], ['post', 'imagem/remover', 'removerImagem'],
            ['get', 'captura/{img}', 'captura'], ['get', 'imagem/{arquivo}', 'imagem'],
        ];
        $rotas = array_merge($rotas, $base === 'p'
            ? [['get', 'baixar/{arquivo}', 'baixar'], ['post', 'convite', 'convite'], ['post', 'chave', 'chave'], ['post', 'versoes/liberar', 'liberarVersoes'], ['get', 'campos', 'campos'], ['post', 'campos', 'salvarCampos']]
            : [['post', 'enviar', 'enviarParaAlfama']]);
        $usaIA = ['refazerPerguntas', 'gerar', 'ajustar', 'sugerirPalavras', 'posicoes'];
        foreach ($rotas as [$metodo, $uri, $acao]) {
            $rota = Route::$metodo($uri, [P::class, $acao]);
            if ($base === 'c' && in_array($acao, $usaIA, true)) {
                $rota->middleware('throttle:ia-cliente');
            }
        }
        Route::get('/', fn (string $slug) => redirect("/{$base}/{$slug}/empresa"));
    });
}
