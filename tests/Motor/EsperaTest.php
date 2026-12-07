<?php

namespace Tests\Motor;

use App\Motor\IA\ErroCotaEsgotada;
use App\Motor\IA\ErroHttp;
use App\Motor\IA\Espera;
use Tests\TestCase;

class EsperaTest extends TestCase
{
    private function falhas(array $status, mixed $fim = 'ok'): callable
    {
        return function () use (&$status, $fim) {
            if ($s = array_shift($status)) {
                throw new ErroHttp($s, "{$s} erro do provedor");
            }

            return $fim;
        };
    }

    public function test_sobrecarga_tenta_de_novo_e_passa(): void
    {
        $esperas = [];
        $r = Espera::em429($this->falhas([503, 503]), function ($ms) use (&$esperas) { $esperas[] = $ms; });
        $this->assertSame('ok', $r);
        $this->assertSame([2000, 4000], $esperas);
    }

    public function test_sobrecarga_insistente_vira_mensagem_em_portugues(): void
    {
        try {
            Espera::em429($this->falhas([503, 503, 503, 503, 503]), fn () => null);
            $this->fail('devia lançar');
        } catch (ErroHttp $e) {
            $this->assertSame(503, $e->status);
            $this->assertSame(Espera::MSG_SOBRECARGA, $e->getMessage());
        }
    }

    public function test_cota_esgotada_continua_igual(): void
    {
        $this->expectException(ErroCotaEsgotada::class);
        Espera::em429($this->falhas(array_fill(0, 10, 429)), fn () => null, maxEsperas: 2);
    }

    public function test_outros_erros_passam_direto(): void
    {
        $n = 0;
        try {
            Espera::em429(function () use (&$n) { $n++; throw new ErroHttp(400, '400 pedido inválido'); }, fn () => null);
        } catch (ErroHttp $e) {
            $this->assertSame(400, $e->status);
        }
        $this->assertSame(1, $n);
    }
}
