<?php

namespace App\Motor\IA;

/** Repassa cada pedido ao provedor e avisa quem precisa saber do gasto (o consumo fica no banco). */
final class Registrado implements ClienteIA
{
    /** @param callable(array): void $aoUsar */
    public function __construct(private ClienteIA $ia, private $aoUsar) {}

    public function provedor(): string
    {
        return $this->ia->provedor();
    }

    public function modelo(): string
    {
        return $this->ia->modelo();
    }

    public function gerarJSON(Pedido $p): array
    {
        $r = $this->ia->gerarJSON($p);
        ($this->aoUsar)($r['uso']);

        return $r;
    }
}
