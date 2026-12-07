<?php

namespace App\Motor\IA;

/** Provedor falso para testes: respostas gravadas por tipo de chamada, nenhuma API é chamada. */
final class Falso implements ClienteIA
{
    public array $chamadas = [];

    /** @param array<string, array> $filas cada resposta é um array (devolvido como JSON) ou um callable que lança */
    public function __construct(private array $filas, private string $modelo = 'falso') {}

    public function provedor(): string
    {
        return 'falso';
    }

    public function modelo(): string
    {
        return $this->modelo;
    }

    public function gerarJSON(Pedido $p): array
    {
        $this->chamadas[] = ['tipo' => $p->tipo, 'usuario' => $p->usuario, 'sistemaContexto' => $p->sistemaContexto];
        if (empty($this->filas[$p->tipo])) {
            throw new \RuntimeException("cliente falso sem resposta para o tipo \"{$p->tipo}\"");
        }
        $r = array_shift($this->filas[$p->tipo]);
        if (is_callable($r)) {
            $r();
            $r = null;
        }

        return ['dados' => Esquema::validar($p->esquema, $r), 'uso' => Uso::novo('falso', $this->modelo, $p->tipo, 100, 50, 0, 0, 0, 1)];
    }
}
