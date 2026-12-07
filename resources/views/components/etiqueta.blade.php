@props(['tom' => 'neutro'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-etiqueta px-2 py-0.5 text-legenda font-medium '.\App\View\Ui::TONS[$tom]]) }}>{{ $slot }}</span>
