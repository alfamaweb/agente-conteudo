@props(['tom' => 'azul'])
<div {{ $attributes->merge(['class' => 'rounded-card px-4 py-3 text-corpo '.\App\View\Ui::TONS[$tom]]) }}>{{ $slot }}</div>
