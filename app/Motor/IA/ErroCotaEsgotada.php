<?php

namespace App\Motor\IA;

class ErroCotaEsgotada extends \RuntimeException
{
    public function __construct(string $msg = 'A cota do provedor de IA acabou. Tente de novo depois: a geração continua de onde parou.')
    {
        parent::__construct($msg);
    }
}
