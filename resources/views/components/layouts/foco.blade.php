@props(['p', 'base' => 'p', 'etapa' => null, 'titulo' => null])
<x-layouts.base :titulo="$titulo ?? $p->nome">
<div class="flex min-h-screen flex-col bg-canvas">
    {{ $slot }}
</div>
</x-layouts.base>
