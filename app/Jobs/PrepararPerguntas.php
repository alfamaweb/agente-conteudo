<?php

namespace App\Jobs;

use App\Models\Projeto;
use App\Motor\IA\Fabrica;
use App\Servidor\Consumo;
use App\Servidor\PreparoPerguntas;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PrepararPerguntas implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(public string $slug, public bool $refazer = false, public string $origem = 'equipe') {}

    public function uniqueId(): string
    {
        return $this->slug;
    }

    public function handle(): void
    {
        $p = Projeto::abrir($this->slug);
        if ($p) {
            Consumo::para($p, $this->origem);
            PreparoPerguntas::rodar($p, $this->refazer, fn () => Fabrica::doAmbiente());
        }
    }
}
