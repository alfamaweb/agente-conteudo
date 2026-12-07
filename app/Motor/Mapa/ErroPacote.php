<?php

namespace App\Motor\Mapa;

class ErroPacote extends \RuntimeException
{
    public function __construct(public readonly array $problemas)
    {
        parent::__construct("Problemas no pacote do mapa:\n- ".implode("\n- ", $problemas));
    }
}
