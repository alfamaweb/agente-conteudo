<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Login da equipe da Alfama. O cliente não faz login: entra pelo link. */
class EntrarController
{
    public function formulario()
    {
        return view('entrar');
    }

    public function entrar(Request $r)
    {
        $dados = $r->validate(['email' => ['required', 'email'], 'senha' => ['required', 'string']], [], ['senha' => 'senha']);
        if (! Auth::attempt(['email' => $dados['email'], 'password' => $dados['senha']], $r->boolean('lembrar'))) {
            return back()->withInput($r->only('email'))->with('erro', 'E-mail ou senha incorretos.');
        }
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function sair(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/entrar');
    }
}
