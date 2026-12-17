{{--
    One series as columns (dataviz: one series, so one hue and no legend; the card title names it). Used by the
    invitation analytics (per day) and the admin dashboard (per month).
    $points: key => value, every step of the range in order (empty steps included).
    $name: what is counted, for the accessible names and the table header.
    $short(key): the axis and tooltip label; $long(key): the table label; $format(value): how a value reads
    (defaults: a date "j M", a date "l, j F Y", a plain number).
    Each column is its own hover and keyboard target with a tooltip (value first, label second); the table view holds
    every non-empty step, so no number hides behind hovering.
--}}
@php
    $short ??= fn (string $key): string => \Carbon\CarbonImmutable::parse($key)->translatedFormat('j M');
    $long ??= fn (string $key): string => \Carbon\CarbonImmutable::parse($key)->translatedFormat('l, j F Y');
    $format ??= fn (int|float $value): string => Number::format($value);
    $max = max(1, ...array_values($points));
    $nonEmpty = array_filter($points);
@endphp
<div class="viz-root">
    @if ($nonEmpty === [])
        <p class="text-sm text-muted">{{ __('Nothing in this period yet.') }}</p>
    @else
        <div class="flex items-baseline justify-between gap-3 text-xs text-muted">
            <span>{{ __('Highest: :value', ['value' => $format(max($points))]) }}</span>
            <span>{{ __('Total: :count', ['count' => $format(array_sum($points))]) }}</span>
        </div>
        <div class="mt-2 flex h-40 items-end gap-[2px] border-b border-[color:var(--viz-grid)]" role="list" aria-label="{{ $name }}">
            @foreach ($points as $key => $value)
                <div role="listitem" tabindex="0" aria-label="{{ $short((string) $key) }}: {{ $format($value) }}"
                    class="group relative flex h-full min-w-0 flex-1 items-end justify-center rounded-t outline-none focus-visible:bg-[color:var(--viz-grid)]">
                    <span class="block w-full max-w-6 rounded-t transition-opacity group-hover:opacity-80" aria-hidden="true"
                        style="height: {{ round($value / $max * 100, 2) }}%; {{ $value > 0 ? 'min-height: 2px;' : '' }} background: var(--viz-series-1);"></span>
                    <span class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-ink px-2.5 py-1.5 text-xs text-white shadow group-hover:block group-focus-visible:block" aria-hidden="true">
                        <strong class="tabular-nums">{{ $format($value) }}</strong> <span class="opacity-75">· {{ $short((string) $key) }}</span>
                    </span>
                </div>
            @endforeach
        </div>
        <div class="mt-1.5 flex justify-between text-xs text-muted" aria-hidden="true">
            <span>{{ $short((string) array_key_first($points)) }}</span>
            <span>{{ $short((string) array_key_last($points)) }}</span>
        </div>

        <details class="mt-3 text-sm">
            <summary class="cursor-pointer text-ink-soft hover:text-ink">{{ __('Show as a table') }}</summary>
            <table class="mt-2 w-full max-w-sm text-left">
                <thead class="text-xs text-muted"><tr><th class="py-1 font-medium">{{ __('Date') }}</th><th class="py-1 text-right font-medium">{{ $name }}</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach (array_reverse($nonEmpty, true) as $key => $value)
                        <tr><td class="py-1">{{ $long((string) $key) }}</td><td class="py-1 text-right tabular-nums">{{ $format($value) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @endif
</div>
