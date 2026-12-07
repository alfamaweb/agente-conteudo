<?php

namespace App\Jobs;

use App\Motor\IA\Fabrica;
use App\Servidor\Consumo;
use App\Servidor\Geracao;
use App\Models\Projeto;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GerarTextos implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public string $slug) {}

    public function uniqueId(): string
    {
        return $this->slug;
    }

    public function handle(): void
    {
        $p = Projeto::abrir($this->slug);
        if ($p) {
            Consumo::para($p, 'equipe');
            Geracao::rodar($p, fn () => Fabrica::doAmbiente());
        }
    }
}
