<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumoIA extends Model
{
    protected $table = 'consumo_ia';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['criado_em' => 'datetime', 'custo_usd' => 'float'];
    }
}
