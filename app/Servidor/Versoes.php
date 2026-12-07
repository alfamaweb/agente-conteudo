<?php

namespace App\Servidor;

use App\Models\Projeto;
use App\Models\VersaoCampo;

/** Novas versões que o cliente pede à IA em cada campo (mais curto, mais simples, outra versão). A equipe não tem limite e pode liberar mais. */
final class Versoes
{
    public static function limite(): int
    {
        return max(0, (int) config('agente.limite_versoes_por_campo'));
    }

    /** @return array<string, array{usadas: int, total: int, restantes: int}> por ikey (só campos já usados) */
    public static function todas(Projeto $p): array
    {
        return VersaoCampo::where('projeto_id', $p->id)->get()
            ->mapWithKeys(fn (VersaoCampo $v) => [$v->ikey => self::conta($v->usadas, $v->liberadas)])->all();
    }

    public static function deCampo(Projeto $p, string $ikey): array
    {
        $v = VersaoCampo::where(['projeto_id' => $p->id, 'ikey' => $ikey])->first();

        return self::conta($v->usadas ?? 0, $v->liberadas ?? 0);
    }

    public static function conferir(Projeto $p, string $ikey): void
    {
        if (self::deCampo($p, $ikey)['restantes'] <= 0) {
            throw new \DomainException('Você já usou as novas versões deste campo. Edite o texto à mão ou peça ajuda à equipe da Alfama Web.');
        }
    }

    public static function gastar(Projeto $p, string $ikey): void
    {
        VersaoCampo::firstOrCreate(['projeto_id' => $p->id, 'ikey' => $ikey])->increment('usadas');
    }

    public static function liberar(Projeto $p, string $ikey): void
    {
        VersaoCampo::firstOrCreate(['projeto_id' => $p->id, 'ikey' => $ikey])->increment('liberadas', max(1, self::limite()));
    }

    private static function conta(int $usadas, int $liberadas): array
    {
        $total = self::limite() + $liberadas;

        return ['usadas' => $usadas, 'total' => $total, 'restantes' => max(0, $total - $usadas)];
    }
}
