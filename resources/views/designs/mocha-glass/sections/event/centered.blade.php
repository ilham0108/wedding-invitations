{{-- All events in one glass card, separated by the design's rule (or the decoration's ornament, invitation.css). --}}
<div class="mg-card inv-animate">
    <h2 class="mg-title" @animate('heading')>{{ $config['heading'] }}</h2>

    @forelse ($config['events'] as $event)
        @if (! $loop->first)
            <div class="mg-rule" aria-hidden="true"></div>
        @endif
        @include('designs.mocha-glass.partials.event')
    @empty
        <p class="mg-lead" @animate('events')>{{ __('Event details will be shared soon.') }}</p>
    @endforelse
</div>
