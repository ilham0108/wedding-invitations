@props(['variant' => 'neutral'])

@php
    // Pastel stickers; every text colour is 4.5:1 or more on its background.
    $variants = [
        'neutral' => 'bg-[#f3ebdd] text-[#6b4e1f]',
        'success' => 'bg-[#e7ecdf] text-[#3f4d33]',
        'warning' => 'bg-amber-100 text-amber-800',
        'danger' => 'bg-red-100 text-red-800',
        'accent' => 'bg-accent-soft text-accent-hover',
    ];
@endphp

<span {{ $attributes->class('inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold '.($variants[$variant] ?? $variants['neutral'])) }}>
    {{ $slot }}
</span>
