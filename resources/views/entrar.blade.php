<x-layouts.base titulo="Entrar">
<main class="flex min-h-screen items-center justify-center bg-lateral px-6">
    <section class="flex w-full max-w-sm flex-col gap-6 rounded-card bg-surface p-8">
        <div class="flex items-center gap-2">
            <span class="flex size-[46px] shrink-0 items-center justify-center rounded-[10px] bg-[#0057fc]"><x-icone nome="glyph" :tamanho="26" /></span>
            <span class="text-corpo leading-4 text-texto"><span class="block font-medium">Seu Gerador</span><span class="font-medium">de </span><span class="font-bold text-alfama">Conteúdo</span></span>
        </div>
        <div>
            <h1 class="text-h2 font-medium text-texto">Entrar</h1>
            <p class="text-corpo text-texto-2">Área da equipe da Alfama Web.</p>
        </div>
        @if ($comGoogle)
            <div class="flex flex-col gap-4">
                @if (session('erro'))
                    <x-aviso tom="vermelho">{{ session('erro') }}</x-aviso>
                @endif
                <a href="/entrar/google" class="{{ \App\View\Ui::botao() }}">Entrar com Google</a>
                <p class="text-legenda text-texto-apoio">Só para contas {{ '@'.$dominio }}.</p>
            </div>
        @else
        <form method="post" action="/entrar" class="flex flex-col gap-4">
            @csrf
            <div>
                <label for="email" class="mb-2 block text-corpo font-medium text-texto">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="{{ \App\View\Ui::ENTRADA }}">
            </div>
            <div>
                <label for="senha" class="mb-2 block text-corpo font-medium text-texto">Senha</label>
                <input id="senha" name="senha" type="password" required autocomplete="current-password" class="{{ \App\View\Ui::ENTRADA }}">
            </div>
            <label class="flex items-center gap-2 text-corpo text-texto-2"><input type="checkbox" name="lembrar" value="1"> Continuar conectado</label>
            @if (session('erro') || $errors->any())
                <x-aviso tom="vermelho">{{ session('erro') ?? $errors->first() }}</x-aviso>
            @endif
            <button type="submit" class="{{ \App\View\Ui::botao() }}">Entrar</button>
        </form>
        @endif
    </section>
</main>
</x-layouts.base>
