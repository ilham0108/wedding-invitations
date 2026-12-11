{{-- Collage of prints (invitation.partials.gallery-collage); six show until "See all", a print opens the lightbox. The "grid" arrangement pages through all of them instead. --}}
@php($pagedGrid = ($config['collage_layout'] ?? 'mixed') === 'grid')
<div x-data="{ images: @js($config['images']), index: 0, zoom: false, all: false }">
    @include('designs.botanical-cream.partials.heading', ['text' => $config['heading']])

    @if (empty($config['images']))
        <p class="bc-lead" @animate('images')>{{ __('Photos will be added soon.') }}</p>
    @else
        @include('invitation.partials.gallery-collage', ['zoomable' => true, 'limit' => $pagedGrid ? null : 6])
        @unless ($pagedGrid)
            @include('designs.botanical-cream.partials.gallery-more', ['limit' => 6])
        @endunless
        @include('designs.botanical-cream.partials.lightbox')
    @endif
</div>
