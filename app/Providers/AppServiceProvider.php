<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $limite = fn (string $quando) => fn () => response()->json(['erro' => "O limite de pedidos ao Gerador foi atingido {$quando}. Tente de novo mais tarde ou fale com a equipe da Alfama Web."], 429);

        RateLimiter::for('ia-cliente', fn (Request $r) => [
            Limit::perMinute(config('agente.limite_ia_cliente.por_minuto'))->by('min:'.$r->route('slug'))->response($limite('neste minuto')),
            Limit::perDay(config('agente.limite_ia_cliente.por_dia'))->by('dia:'.$r->route('slug'))->response($limite('hoje')),
        ]);
    }
}
