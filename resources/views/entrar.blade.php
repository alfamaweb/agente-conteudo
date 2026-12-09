@php
    $campo = 'flex h-10 items-center gap-2 rounded-ctl border border-borda-campo bg-surface px-3 focus-within:border-primaria focus-within:shadow-[0_0_0_3px_rgba(0,87,252,0.25)]';
    $passos = [
        ['Conte sobre a sua empresa', 'Leva uns 5 minutos. É só responder.'],
        ['Responda às perguntas do site', 'Só o que não dá para inventar.'],
        ['Receba os textos prontos', 'Revise, ajuste se quiser e aprove.'],
    ];
@endphp
<x-layouts.base titulo="Entrar">
<main class="flex min-h-screen bg-canvas">
    <aside class="relative hidden w-[712px] shrink-0 flex-col items-center justify-between overflow-hidden bg-lateral px-12 pb-7 pt-14 lg:flex">
        <img src="/imagens/login-foto.png" alt="" class="pointer-events-none absolute inset-0 size-full object-cover opacity-50">
        <div class="absolute inset-0 bg-gradient-to-b from-[rgba(33,37,41,0.92)] via-[rgba(33,37,41,0.72)] via-65% to-[rgba(33,37,41,0.45)]"></div>
        <div class="relative flex w-full items-center gap-2">
            <span class="flex size-[52px] shrink-0 items-center justify-center rounded-[13px] bg-[#0057fc]"><x-icone nome="glyph" :tamanho="29" /></span>
            <span class="text-corpo leading-4 text-white"><span class="block font-medium">Seu Gerador</span><span class="font-medium">de </span><span class="font-bold text-alfama">Conteúdo</span></span>
        </div>
        <div class="relative flex w-full flex-col gap-6 text-white">
            <div class="flex flex-col gap-4">
                <p class="text-[40px] font-medium leading-[52px] tracking-[-0.4px]">Textos prontos para o seu site, sem complicação.</p>
                <p class="max-w-[470px] text-[16px] leading-[1.6]">Você conta sobre a sua empresa, e o Gerador escreve os textos do seu site no tamanho certo de cada espaço do layout.</p>
            </div>
            <ol class="flex flex-col gap-4">
                @foreach ($passos as $i => [$titulo, $apoio])
                    <li class="flex items-start gap-2">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-2xl bg-primaria text-corpo font-medium">{{ $i + 1 }}</span>
                        <span class="flex flex-col gap-1">
                            <span class="text-[16px] font-medium">{{ $titulo }}</span>
                            <span class="text-corpo leading-[18px]">{{ $apoio }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="relative flex flex-col items-center gap-2 text-white">
            <a href="{{ \App\View\Ui::whatsapp() }}" target="_blank" rel="noopener" class="text-corpo font-medium leading-4 hover:underline">Dúvidas? Fale pelo WhatsApp</a>
            <span class="flex items-center gap-1 text-legenda leading-4">Uma solução: <img src="/icones/logo-alfama-dark.svg" alt="Alfama Web" width="88" height="12" style="width: 88.5px; height: 12px"></span>
        </div>
    </aside>

    <section class="flex flex-1 items-center justify-center bg-surface px-6 py-10">
        <div class="flex w-full max-w-[500px] flex-col items-center gap-6 px-6 py-8">
            <span class="flex size-[52px] items-center justify-center rounded-[13px] bg-[#0057fc]"><x-icone nome="glyph" :tamanho="29" /></span>
            <div class="flex w-full flex-col gap-2 text-center">
                <h1 class="text-[24px] font-semibold tracking-[-0.24px] text-texto">Entrar</h1>
                <p class="text-[16px] leading-[22px] text-texto-2">
                    {{ $comGoogle ? 'Área da equipe da Alfama Web. Entre com a sua conta Google @'.$dominio.'.' : 'Que bom te ver de novo! Use o e-mail e a senha do seu acesso.' }}
                </p>
            </div>
            @if (session('erro') || $errors->any())
                <x-aviso tom="vermelho" class="w-full">{{ session('erro') ?? $errors->first() }}</x-aviso>
            @endif
            @if ($comGoogle)
                <a href="/entrar/google" class="{{ \App\View\Ui::botao('primario', 'h-11 w-full text-[16px]') }}">Entrar com Google <x-icone nome="icon-arrow-right-white" /></a>
            @else
                <form method="post" action="/entrar" class="flex w-full flex-col gap-6" x-data="{ ver: false }">
                    @csrf
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-col gap-2">
                            <label for="email" class="text-corpo font-medium text-texto">E-mail</label>
                            <span class="{{ $campo }}"><x-icone nome="icon-mail" /><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[16px] text-texto-corpo outline-none focus-visible:outline-none"></span>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="senha" class="text-corpo font-medium text-texto">Senha</label>
                            <span class="{{ $campo }}">
                                <x-icone nome="icon-lock" />
                                <input id="senha" name="senha" :type="ver ? 'text' : 'password'" type="password" required autocomplete="current-password" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[16px] text-texto-corpo outline-none focus-visible:outline-none">
                                <button type="button" @click="ver = !ver" :aria-label="ver ? 'Esconder senha' : 'Mostrar senha'" aria-label="Mostrar senha" class="shrink-0"><x-icone nome="icon-eye" /></button>
                            </span>
                        </div>
                        <label class="flex items-center gap-2 text-corpo text-texto-2"><input type="checkbox" name="lembrar" value="1"> Continuar conectado</label>
                    </div>
                    <button type="submit" class="{{ \App\View\Ui::botao('primario', 'h-11 w-full text-[16px]') }}">Entrar <x-icone nome="icon-arrow-right-white" /></button>
                </form>
            @endif
            <p class="flex flex-wrap justify-center gap-1 text-corpo">
                <span class="text-texto-2">Problemas para entrar?</span>
                <a href="{{ \App\View\Ui::whatsapp() }}" target="_blank" rel="noopener" class="font-medium text-primaria hover:underline">Fale com a Alfama Web</a>
            </p>
        </div>
    </section>
</main>
</x-layouts.base>
