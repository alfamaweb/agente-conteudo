<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Login da equipe da Alfama. Com GOOGLE_CLIENT_ID no .env, só entra quem tem conta Google do domínio (GOOGLE_DOMINIO);
 * sem ele (no computador de quem desenvolve), vale o e-mail e senha criados com `php artisan agente:usuario`.
 * O cliente não faz login: entra pelo link.
 */
class EntrarController
{
    public static function comGoogle(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function formulario()
    {
        return view('entrar', ['comGoogle' => self::comGoogle(), 'dominio' => config('services.google.dominio')]);
    }

    public function entrar(Request $r)
    {
        abort_if(self::comGoogle(), 404);
        $dados = $r->validate(['email' => ['required', 'email'], 'senha' => ['required', 'string']], [], ['senha' => 'senha']);
        if (! Auth::attempt(['email' => $dados['email'], 'password' => $dados['senha']], $r->boolean('lembrar'))) {
            return back()->withInput($r->only('email'))->with('erro', 'E-mail ou senha incorretos.');
        }
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function google(Request $r)
    {
        abort_unless(self::comGoogle(), 404);
        $estado = Str::random(40);
        $r->session()->put('google_estado', $estado);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'), 'redirect_uri' => url('/entrar/google/retorno'),
            'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $estado,
            'hd' => config('services.google.dominio'), 'prompt' => 'select_account',
        ]));
    }

    public function retorno(Request $r)
    {
        abort_unless(self::comGoogle(), 404);
        $estado = (string) $r->session()->pull('google_estado');
        if ($estado === '' || ! hash_equals($estado, (string) $r->query('state')) || ! $r->query('code')) {
            return $this->recusar('O login com Google não foi concluído. Tente de novo.');
        }
        $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $r->query('code'), 'client_id' => config('services.google.client_id'), 'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => url('/entrar/google/retorno'), 'grant_type' => 'authorization_code',
        ]);
        if ($token->failed() || ! $token->json('access_token')) {
            return $this->recusar('O Google não confirmou o login. Tente de novo.');
        }
        $info = Http::withToken($token->json('access_token'))->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');
        $dominio = strtolower((string) config('services.google.dominio'));
        $email = strtolower((string) $info->json('email'));
        if ($info->failed() || ! $info->json('sub') || $info->json('email_verified') !== true
            || ! str_ends_with($email, '@'.$dominio) || strtolower((string) $info->json('hd')) !== $dominio) {
            return $this->recusar("Entre com a sua conta @{$dominio}.");
        }
        $u = User::where('google_id', $info->json('sub'))->first() ?? User::where('email', $email)->first() ?? new User;
        $u->forceFill([
            'email' => $email, 'name' => $u->name ?: ($info->json('name') ?: strstr($email, '@', true)),
            'google_id' => $info->json('sub'), 'email_verified_at' => $u->email_verified_at ?? now(),
        ])->save();
        Auth::login($u, true);
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    private function recusar(string $msg)
    {
        return redirect('/entrar')->with('erro', $msg);
    }

    public function sair(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/entrar');
    }
}
