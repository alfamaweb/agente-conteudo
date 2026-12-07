@props(['nome', 'tamanho' => 16])
<img src="/icones/{{ $nome }}.svg" alt="" width="{{ $tamanho }}" height="{{ $tamanho }}" {{ $attributes->merge(['class' => 'shrink-0']) }} style="width: {{ $tamanho }}px; height: {{ $tamanho }}px">
