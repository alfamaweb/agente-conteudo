<?php

namespace App\Motor\IA;

class ErroHttp extends \RuntimeException
{
    public function __construct(public readonly int $status, string $mensagem, public readonly ?string $retryAfter = null)
    {
        parent::__construct($mensagem);
    }
}
