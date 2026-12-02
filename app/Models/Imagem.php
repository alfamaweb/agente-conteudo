<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Imagem extends Model
{
    protected $table = 'imagens';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['bytes' => 'integer'];
    }
}
