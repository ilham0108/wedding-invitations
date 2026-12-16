{{--
    One series per day as columns (dataviz: one series, so one hue and no legend; the card title names it).
    $days: date => count, every day of the period. $name: what is counted, for the accessible names and the table.
    Each column is its own hover and keyboard target with a tooltip (value first, date second); the table view below
    holds every non-empty day, so no number hides behind hovering.
--}}
@php
    $max = max(1, ...array_values($days));
    $label = fn (string $date): string => \Carbon\CarbonImmutable::parse($date)->translatedFormat('j M');
    $nonEmpty = array_filter($days);
@endphp
<div class="viz-root">
    @if ($nonEmpty === [])
        <p class="text-sm text-muted">{{ __('Nothing in this period yet.') }}</p>
    @else
    <div class="flex items-baseline justify-between text-xs text-muted">
        <span>{{ __('Highest: :count a day', ['count' => Number::format(max($days ?: [0]))]) }}</span>
        <span>{{ __('Total: :count', ['count' => Number::format(array_sum($days))]) }}</span>
    </div>
    <div class="mt-2 flex h-40 items-end gap-[2px] border-b border-[color:var(--viz-grid)]" role="list" aria-label="{{ $name }}">
        @foreach ($days as $date => $count)
            <div role="listitem" tabindex="0" aria-label="{{ $label($date) }}: {{ Number::format($count) }}"
                class="group relative flex h-full min-w-0 flex-1 items-end justify-center rounded-t outline-none focus-visible:bg-[color:var(--viz-grid)]">
                <span class="block w-full max-w-6 rounded-t transition-opacity group-hover:opacity-80" aria-hidden="true"
                    style="height: {{ round($count / $max * 100, 2) }}%; {{ $count > 0 ? 'min-height: 2px;' : '' }} background: var(--viz-series-1);"></span>
                <span class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-ink px-2.5 py-1.5 text-xs text-white shadow group-hover:block group-focus-visible:block" aria-hidden="true">
                    <strong class="tabular-nums">{{ Number::format($count) }}</strong> <span class="opacity-75">· {{ $label($date) }}</span>
                </span>
            </div>
        @endforeach
    </div>
    <div class="mt-1.5 flex justify-between text-xs text-muted" aria-hidden="true">
        <span>{{ $label(array_key_first($days)) }}</span>
        <span>{{ $label(array_key_last($days)) }}</span>
    </div>

    <details class="mt-3 text-sm">
        <summary class="cursor-pointer text-ink-soft hover:text-ink">{{ __('Show as a table') }}</summary>
            <table class="mt-2 w-full max-w-xs text-left">
                <thead class="text-xs text-muted"><tr><th class="py-1 font-medium">{{ __('Date') }}</th><th class="py-1 text-right font-medium">{{ $name }}</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach (array_reverse($nonEmpty, true) as $date => $count)
                        <tr><td class="py-1">{{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('l, j F Y') }}</td><td class="py-1 text-right tabular-nums">{{ Number::format($count) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
    </details>
    @endif
</div>
