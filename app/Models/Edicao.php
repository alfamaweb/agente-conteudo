<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Edicao extends Model
{
    protected $table = 'edicoes';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['situacao' => 'array', 'alertas' => 'array'];
    }
}
