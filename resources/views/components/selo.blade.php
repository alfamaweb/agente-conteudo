@props(['tom' => 'azul', 'pequeno' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 py-0.5 text-texto-corpo '.($pequeno ? 'text-corpo' : 'text-botao')]) }}>
    <x-icone :nome="\App\View\Ui::PONTOS[$tom]" :tamanho="10" />
    {{ $slot }}
</span>
