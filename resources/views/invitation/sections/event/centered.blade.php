{{--
    Events one under another, centered: the title, then the date and time beside their icons, with the theme's
    divider (decoration "divider", .inv-divider) as the ornament between events. When every event shares one
    place ("shared_place"), it comes once at the end under its own "Location" title, else under each event.
--}}
@php($shared = $config['shared_place'] ?? null)

<div class="inv-container text-center">
    <h2 class="inv-heading text-4xl" @animate('heading')>{{ $config['heading'] }}</h2>

    @if (empty($config['events']))
        <p class="mt-6 inv-muted" @animate('events')>{{ __('Event details will be shared soon.') }}</p>
    @else
        <div class="mx-auto mt-8 max-w-md">
            @foreach ($config['events'] as $event)
                @unless ($loop->first)
                    <div class="inv-divider" aria-hidden="true"></div>
                @endunless

                <article @animate('events', $loop->index)>
                    <h3 class="inv-heading text-3xl">{{ $event['title'] ?? '' }}</h3>

                    @if ($event['date_label'] || $event['time_label'])
                        <dl class="inv-event-facts">
                            @if ($event['date_label'])
                                <dt><i class="fa-regular fa-calendar inv-accent" aria-hidden="true"></i><span class="sr-only">{{ __('Date') }}</span></dt>
                                <dd>{{ $event['date_label'] }}</dd>
                            @endif
                            @if ($event['time_label'])
                                <dt><i class="fa-regular fa-clock inv-accent" aria-hidden="true"></i><span class="sr-only">{{ __('Time') }}</span></dt>
                                <dd>{{ $event['time_label'] }}</dd>
                            @endif
                            @if (! $shared && (filled($event['venue'] ?? null) || filled($event['address'] ?? null)))
                                <dt><i class="fa-solid fa-location-dot inv-accent" aria-hidden="true"></i><span class="sr-only">{{ __('Location') }}</span></dt>
                                <dd>
                                    {{ $event['venue'] ?? '' }}
                                    @if (filled($event['address'] ?? null))
                                        <span class="block whitespace-pre-line text-sm inv-muted">{{ $event['address'] }}</span>
                                    @endif
                                </dd>
                            @endif
                        </dl>
                    @endif

                    @if (filled($event['description'] ?? null))
                        <p class="mt-3 text-sm inv-muted">{{ $event['description'] }}</p>
                    @endif
                    @if (filled($event['notice'] ?? null))
                        <p class="mt-3 rounded-lg border border-dashed border-black/20 px-4 py-3 text-sm"><i class="fa-solid fa-user-shield mr-1" aria-hidden="true"></i>{{ $event['notice'] }}</p>
                    @endif
                    @if ((! $shared && $event['maps_url']) || ($event['calendar_url'] ?? null))
                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            @if (! $shared && $event['maps_url'])
                                <a href="{{ $event['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="inv-btn">
                                    <i class="fa-regular fa-map" aria-hidden="true"></i>{{ __('View location') }}
                                </a>
                            @endif
                            @if ($event['calendar_url'] ?? null)
                                <a href="{{ $event['calendar_url'] }}" target="_blank" rel="noopener noreferrer" class="inv-btn">
                                    <i class="fa-regular fa-calendar-plus" aria-hidden="true"></i>{{ __('Save to calendar') }}
                                </a>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach

            @if ($shared)
                <div class="inv-divider" aria-hidden="true"></div>

                <div @animate('events', count($config['events']))>
                    <h3 class="inv-heading text-3xl">{{ __('Location') }}</h3>
                    <dl class="inv-event-facts">
                        <dt><i class="fa-solid fa-location-dot inv-accent" aria-hidden="true"></i><span class="sr-only">{{ __('Location') }}</span></dt>
                        <dd>
                            {{ $shared['venue'] }}
                            @if ($shared['address'] !== '')
                                <span class="block whitespace-pre-line">{{ $shared['address'] }}</span>
                            @endif
                        </dd>
                    </dl>
                    @if ($shared['maps_url'])
                        <a href="{{ $shared['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="inv-btn mt-5">
                            <i class="fa-regular fa-map" aria-hidden="true"></i>{{ __('View location') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
