@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    'icon' => null,
])

@php
    $variants = [
        // Pills everywhere. The rose accent (main action) sits on a pressed-paper shadow; secondary is ink-outlined.
        'primary' => 'bg-ink text-white hover:bg-ink-soft focus-visible:ring-ink',
        'accent' => 'bg-accent text-white shadow-[0_3px_0_#8e3a46] hover:bg-accent-hover active:translate-y-0.5 active:shadow-none focus-visible:ring-accent',
        'secondary' => 'bg-white text-ink border-2 border-ink hover:bg-accent-soft focus-visible:ring-accent',
        'ghost' => 'text-ink-soft hover:bg-accent-soft hover:text-ink focus-visible:ring-accent',
        'danger' => 'bg-red-700 text-white hover:bg-red-800 focus-visible:ring-red-700',
        'danger-outline' => 'bg-white text-red-800 border-2 border-red-700 hover:bg-red-50 focus-visible:ring-red-700',
    ];
    $sizes = [
        'sm' => 'h-9 px-3.5 text-[13px]',
        'md' => 'h-11 px-5 text-sm',
        'lg' => 'h-12 px-6 text-[15px]',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="{{ $icon }}" aria-hidden="true"></i>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="{{ $icon }}" aria-hidden="true"></i>@endif
        {{ $slot }}
    </button>
@endif
