{{-- Events on the page itself, no card, separated by the design's divider (sprig, or the decoration's ornament). --}}
<div>
    @include('designs.botanical-cream.partials.heading', ['text' => $config['heading']])

    @forelse ($config['events'] as $event)
        @if (! $loop->first)
            @include('designs.botanical-cream.partials.divider', ['mark' => 'sprig', 'class' => 'bc-sprig bc-sprig--divider'])
        @endif
        @include('designs.botanical-cream.partials.event')
    @empty
        <p class="bc-lead" @animate('events')>{{ __('Event details will be shared soon.') }}</p>
    @endforelse
</div>
