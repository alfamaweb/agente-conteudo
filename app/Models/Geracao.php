<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Geracao extends Model
{
    protected $table = 'geracoes';

    protected $guarded = [];

    protected $primaryKey = 'projeto_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['inicio' => 'datetime', 'batimento' => 'datetime', 'fim' => 'datetime'];
    }
}
