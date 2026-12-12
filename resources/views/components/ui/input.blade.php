@props(['name', 'type' => 'text', 'value' => null])

@php($hasError = $errors->getBag($attributes->get('bag', 'default'))->has($name))

{{-- Outline #b3838a: 3.2:1 on white, the minimum for a field's boundary (WCAG 1.4.11). --}}
<input
    type="{{ $type }}"
    name="{{ $name }}"
    id="{{ $attributes->get('id', $name) }}"
    @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
    @if ($hasError) aria-invalid="true" @endif
    {{ $attributes->except(['id', 'bag'])->class([
        'block h-11 w-full rounded-xl border-2 bg-white px-4 text-[15px] text-ink placeholder:text-muted/80 transition focus:ring-accent',
        'border-[#b3838a] focus:border-accent' => ! $hasError,
        'border-red-600 focus:border-red-600' => $hasError,
    ]) }}
>
