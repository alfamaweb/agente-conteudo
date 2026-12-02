@props(['href', 'tipo' => 'primario', 'esq' => null, 'dir' => null])
<a href="{{ $href }}" {{ $attributes->merge(['class' => \App\View\Ui::botao($tipo)]) }}>
    @if ($esq)<x-icone :nome="$esq" />@endif
    {{ $slot }}
    @if ($dir)<x-icone :nome="$dir" />@endif
</a>
