<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pergunta extends Model
{
    protected $table = 'perguntas';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['fkeys' => 'array', 'pede_quantidade' => 'boolean', 'fora_do_limite' => 'boolean', 'camada' => 'integer'];
    }
}
