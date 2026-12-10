<?php

namespace App\Http\Middleware;

use App\Servidor\Convite;
use App\Models\Projeto;
use Closure;
use Illuminate\Http\Request;

/** Área do cliente (/c/{slug}): só entra com o cookie do link válido. Sem senha, como combinado. */
class AcessoCliente
{
    public static function cookie(string $slug): string
    {
        return 'agente_cliente_'.str_replace('-', '_', $slug);
    }

    public function handle(Request $request, Closure $next)
    {
        $slug = (string) $request->route('slug');
        $p = Projeto::abrir($slug);
        if (! $p || ! Convite::valido($p, $request->cookie(self::cookie($slug)))) {
            return $request->expectsJson()
                ? response()->json(['erro' => 'Seu acesso expirou. Abra de novo o link que a Alfama enviou.'], 403)
                : response()->view('link-indisponivel', ['vencido' => $p && Convite::vencido($p)], 403);
        }

        if ($p->enviado_em) {
            $aviso = 'Você já enviou o conteúdo para a Alfama Web. Para mudar algo, fale com a gente pelo WhatsApp.';
            if (! $request->isMethod('GET')) {
                return response()->json(['erro' => $aviso], 403);
            }
            if (! $request->expectsJson() && ! in_array($request->segment(3), ['usar', 'captura', 'imagem'], true)) {
                return redirect("/c/{$slug}/usar");
            }
        }

        return $next($request);
    }
}
