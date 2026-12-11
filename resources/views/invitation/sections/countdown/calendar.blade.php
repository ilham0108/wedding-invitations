{{-- Countdown as the month of the event with its date marked; the running timer below is optional ("calendar_timer"). --}}
<div class="inv-container text-center">
    <h2 class="inv-heading text-4xl" @animate('heading')>{{ $config['heading'] }}</h2>

    @if ($invitation->countdownTarget)
        <div class="mt-8">
            @include('invitation.partials.countdown-calendar')
        </div>
        @if ($config['calendar_timer'] ?? false)
            @include('invitation.sections.countdown._timer')
        @endif
    @else
        <p class="mt-6 inv-muted" @animate('timer')>{{ __('The date will be announced soon.') }}</p>
    @endif
</div>
