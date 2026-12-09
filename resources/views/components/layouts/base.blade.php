<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $titulo ?? 'Gerador de Conteúdo' }} · Alfama Web</title>
    <script>try { if (localStorage.getItem('menu') === 'recolhido') document.documentElement.dataset.menu = 'recolhido'; } catch {}</script>
    <x-recursos />
</head>
<body>
    {{ $slot }}
    <div id="carregando" role="status" aria-label="Carregando" class="fixed inset-0 z-50 hidden flex-col items-center justify-center gap-6 bg-lateral">
        <span class="flex size-16 animate-pulse items-center justify-center rounded-[14px] bg-[#0057fc]"><img src="/icones/glyph.svg" alt="" width="36" height="36"></span>
        <img src="/icones/logo-alfama-dark.svg" alt="Alfama Web" width="133" height="18">
        <span class="h-1 w-40 overflow-hidden rounded-full bg-lateral-ativo"><span class="carregando-barra block h-full w-1/3 rounded-full bg-alfama"></span></span>
    </div>
    <script>
        (() => {
            const tela = document.getElementById('carregando');
            const mostrar = () => setTimeout(() => { tela.classList.remove('hidden'); tela.classList.add('flex'); }, 150);
            let espera;
            document.addEventListener('click', e => {
                const a = e.target.closest('a[href]');
                if (!a || a.target || a.hasAttribute('download') || a.hasAttribute('data-parcial') || e.ctrlKey || e.metaKey || e.shiftKey) return;
                const u = new URL(a.href, location.href);
                if (u.origin !== location.origin || u.pathname.startsWith('/api/') || u.pathname.includes('/baixar/') || (u.pathname === location.pathname && u.hash)) return;
                espera = mostrar();
            });
            document.addEventListener('submit', e => { if (!e.defaultPrevented && !e.target.dataset.semCarregar) espera = mostrar(); });
            window.addEventListener('pageshow', () => { clearTimeout(espera); tela.classList.add('hidden'); tela.classList.remove('flex'); });
        })();
    </script>
</body>
</html>
