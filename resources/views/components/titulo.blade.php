@props(['trilha' => [], 'apoio' => null])
<header class="mb-6 flex flex-wrap items-end justify-between gap-6">
    <div class="flex flex-col gap-2">
        <h1 class="text-h1 font-medium text-texto">{{ $slot }}</h1>
        @if ($trilha)
            <nav class="flex items-center gap-2 text-corpo" aria-label="Você está em">
                @foreach ($trilha as $i => $t)
                    <span class="flex items-center gap-2">
                        @if ($i > 0)<span class="text-texto-apoio">/</span>@endif
                        <span class="{{ $loop->last ? 'font-medium text-texto' : 'text-texto-apoio' }}">{{ $t }}</span>
                    </span>
                @endforeach
            </nav>
        @endif
        @if ($apoio)<p class="text-botao font-normal text-texto-2">{{ $apoio }}</p>@endif
    </div>
    @isset($acoes)<div class="flex items-center gap-2">{{ $acoes }}</div>@endisset
</header>
