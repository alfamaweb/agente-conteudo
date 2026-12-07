<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecaoGerada extends Model
{
    protected $table = 'secoes_geradas';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['campos' => 'array', 'sugestoes_imagem' => 'array', 'uso' => 'array'];
    }
}
