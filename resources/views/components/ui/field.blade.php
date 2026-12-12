@props(['name', 'label', 'hint' => null, 'bag' => 'default', 'for' => null])

<div {{ $attributes->class('space-y-1.5') }}>
    <label for="{{ $for ?? $name }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p class="text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($name, $bag)
        <p class="text-xs font-semibold text-red-700">{{ $message }}</p>
    @enderror
</div>
