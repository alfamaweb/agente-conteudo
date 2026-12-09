<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perfil extends Model
{
    protected $table = 'perfis';

    protected $guarded = [];

    protected $primaryKey = 'projeto_id';

    public $incrementing = false;

    protected $casts = ['palavras_chave' => 'array'];
}
