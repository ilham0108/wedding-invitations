@props(['title' => null, 'description' => null, 'padding' => 'p-6'])

{{-- A white sticker card: ink outline and a solid offset shadow, the title written by hand. --}}
{{-- min-w-0: inside a grid the card shrinks with the column, so truncated text truncates instead of widening the page. --}}
<section {{ $attributes->class('min-w-0 rounded-[28px] border-2 border-ink bg-white shadow-[5px_5px_0_#3a2a2e]') }}>
    @if ($title || isset($actions) || isset($leading))
        <header class="flex items-start justify-between gap-4 border-b-[1.5px] border-dashed border-line px-6 py-4">
            {{-- $leading: something before the title, e.g. the account's initial on the settings page. --}}
            <div class="flex min-w-0 flex-1 items-center gap-4">
                {{ $leading ?? '' }}
                <div class="min-w-0">
                    @if ($title)
                        <h2 class="font-hand text-[1.75rem] leading-tight text-accent-hover">{{ $title }}</h2>
                    @endif
                    @if ($description)
                        <p class="mt-0.5 text-sm text-muted">{{ $description }}</p>
                    @endif
                </div>
            </div>
            {{ $actions ?? '' }}
        </header>
    @endif
    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</section>
