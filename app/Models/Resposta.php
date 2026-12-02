<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resposta extends Model
{
    protected $table = 'respostas';

    protected $guarded = [];

    protected $primaryKey = 'projeto_id';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['contexto' => 'array', 'fatos' => 'array', 'quantidades' => 'array', 'enviar_depois' => 'array', 'paginas_puladas' => 'array'];
    }
}
