{{-- Layout "calendar": the month with the date marked (invitation.partials.countdown-calendar), the timer only when "calendar_timer" is on. --}}
@php($calendarLayout = ($variant ?? 'default') === 'calendar')
@include('designs.botanical-cream.partials.heading', ['text' => $config['heading']])

<div class="inv-animate">
    @if ($invitation->countdownTarget)
        @if ($calendarLayout)
            @include('invitation.partials.countdown-calendar')
        @endif
        @if (! $calendarLayout || ($config['calendar_timer'] ?? false))
            <div x-data="countdown(@js($invitation->countdownTarget->toIso8601String()))">
                <div x-show="! expired" class="bc-countdown" @animate('timer')>
                    @foreach (['days' => __('Days'), 'hours' => __('Hours'), 'minutes' => __('Minutes'), 'seconds' => __('Seconds')] as $unit => $label)
                        <div><b x-text="{{ $unit }}">00</b><span>{{ $label }}</span></div>
                    @endforeach
                </div>
                <p x-cloak x-show="expired" class="bc-lead" @animate('expired_message')>{{ $config['expired_message'] }}</p>
            </div>
        @endif
    @else
        <p class="bc-lead" @animate('timer')>{{ __('The date will be announced soon.') }}</p>
    @endif
</div>
