<div class="inv-container text-center">
    <h2 class="inv-heading text-4xl" @animate('heading')>{{ $config['heading'] }}</h2>

    @if ($invitation->countdownTarget)
        @include('invitation.sections.countdown._timer')
    @else
        <p class="mt-6 inv-muted" @animate('timer')>{{ __('The date will be announced soon.') }}</p>
    @endif
</div>
