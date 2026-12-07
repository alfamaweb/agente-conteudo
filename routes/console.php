<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('agente:usuario {email} {--nome=}', function (string $email) {
    $senha = $this->secret('Senha (mínimo 8 caracteres)');
    if (strlen((string) $senha) < 8) {
        $this->error('A senha precisa ter pelo menos 8 caracteres.');

        return 1;
    }
    $u = \App\Models\User::updateOrCreate(['email' => $email], ['name' => $this->option('nome') ?: strstr($email, '@', true), 'password' => $senha]);
    $this->info(($u->wasRecentlyCreated ? 'Usuário criado: ' : 'Senha atualizada: ').$u->email);
})->purpose('Cria um usuário da equipe ou troca a senha dele');
