<div x-data="countdown(@js($invitation->countdownTarget->toIso8601String()))" class="mt-10">
    <div x-show="! expired" class="mx-auto grid max-w-md grid-cols-4 gap-3" @animate('timer')>
        @foreach (['days' => __('Days'), 'hours' => __('Hours'), 'minutes' => __('Minutes'), 'seconds' => __('Seconds')] as $unit => $label)
            <div class="inv-card px-2 py-4">
                <p class="inv-heading text-3xl tabular-nums sm:text-4xl" x-text="{{ $unit }}">00</p>
                <p class="mt-1 text-[11px] uppercase tracking-wider inv-muted">{{ $label }}</p>
            </div>
        @endforeach
    </div>
    <p x-cloak x-show="expired" class="mx-auto max-w-md inv-muted" @animate('expired_message')>{{ $config['expired_message'] }}</p>
    {{-- Date and time each kept on one line: a narrow screen breaks the line between them. --}}
    <p class="mt-6 text-xs inv-muted" @animate('timer')><span class="whitespace-nowrap">{{ $invitation->countdownTarget->translatedFormat('l, d F Y') }}</span> · <span class="whitespace-nowrap">{{ \App\Support\EventTime::clock($invitation->countdownTarget) }} {{ \App\Support\EventTime::zone($invitation->timezone) }}</span></p>
</div>
