{{-- One figure: a label over the number, on a pastel sticker (colour and tilt per position: .stat-sticker in app.css). --}}
@props(['label', 'value', 'href' => null])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['stat-sticker block min-w-0 rounded-3xl border-2 border-ink px-5 py-4 shadow-[4px_4px_0_#3a2a2e] sm:px-6 sm:py-5', 'focus-visible:outline focus-visible:outline-[3px] focus-visible:outline-offset-4 focus-visible:outline-accent' => $href]) }}>
    <span class="block text-sm font-semibold text-ink-soft">{{ $label }}</span>
    <span class="mt-1.5 block break-words font-display text-[2.1rem] leading-none text-ink tabular-nums sm:text-[2.6rem]">{{ $value }}</span>
    @if ($slot->isNotEmpty())
        <span class="mt-1.5 block text-xs text-ink-soft">{{ $slot }}</span>
    @endif
</{{ $tag }}>
