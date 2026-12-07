<x-layouts.base titulo="Link indisponível">
<main class="flex min-h-screen items-center justify-center bg-canvas px-6">
    <section class="flex max-w-md flex-col items-center gap-4 rounded-card bg-surface p-8 text-center">
        <span class="flex size-[46px] items-center justify-center rounded-[10px] bg-[#0057fc]"><img src="/icones/glyph.svg" alt="" width="26" height="26"></span>
        <h1 class="text-h2 font-medium text-texto">{{ ($vencido ?? false) ? 'Este link venceu' : 'Link indisponível' }}</h1>
        <p class="text-botao font-normal text-texto-2">{{ ($vencido ?? false) ? 'Por segurança, o link de acesso vale por um tempo limitado.' : 'Este link não vale mais ou foi digitado errado.' }} Peça um link novo para a equipe da Alfama Web. O que você já preencheu continua salvo.</p>
    </section>
</main>
</x-layouts.base>
