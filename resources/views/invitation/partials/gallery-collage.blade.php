{{--
    Gallery layout "collage": the photos as instant prints, in every design (invitation.css "Gallery collage").
    "collage_layout":
    - "mixed": a repeating pattern of two tilted side by side and one across under them, overlapping a little.
    - "grid": square prints two by two, four to a page; with more than four, the pages scroll sideways and dots
      below show and pick the page (Alpine "page", own to this block, so it works inside the designs' scopes).
    "collage_tape": a strip of tape across the top of each print.
    $zoomable: each print is a button that opens the design's lightbox (Alpine "index" and "zoom" around it).
    $limit: prints shown until "See all" (Alpine "all"), or null for all of them; the grid pages show them all.
--}}
@php
    $grid = ($config['collage_layout'] ?? 'mixed') === 'grid';
    $tape = (bool) ($config['collage_tape'] ?? false);
@endphp
@if ($grid)
    @php
        $pages = array_chunk($config['images'], 4, true);
    @endphp
    <div @class(['inv-polaroids', 'inv-collage--tape' => $tape]) x-data="{ page: 0, go(target) { this.$refs.track.scrollTo({ left: target * this.$refs.track.clientWidth, behavior: 'smooth' }) } }">
        <div class="inv-polaroids__track" x-ref="track" data-inv-swipe-own
            x-on:scroll.debounce.60ms="page = Math.round($el.scrollLeft / Math.max(1, $el.clientWidth))">
            @foreach ($pages as $pageIndex => $page)
                <div class="inv-polaroids__page" role="group" aria-label="{{ __('Photos :from to :to', ['from' => array_key_first($page) + 1, 'to' => array_key_last($page) + 1]) }}">
                    @foreach ($page as $index => $image)
                        @if ($zoomable ?? false)
                            <button type="button" class="inv-collage__item inv-polaroids__item" @animate('images', $index) x-on:click="index = {{ $index }}; zoom = true" aria-label="{{ __('Enlarge photo') }}">
                                <img src="{{ $image }}" alt="" loading="lazy" decoding="async">
                            </button>
                        @else
                            <figure class="inv-collage__item inv-polaroids__item" @animate('images', $index)>
                                <img src="{{ $image }}" alt="" loading="lazy" decoding="async">
                            </figure>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>
        @if (count($pages) > 1)
            <div class="inv-polaroids__dots" role="group" aria-label="{{ __('Photo pages') }}">
                @foreach ($pages as $pageIndex => $page)
                    <button type="button" class="inv-polaroids__dot" x-on:click="go({{ $pageIndex }})"
                        x-bind:aria-current="page === {{ $pageIndex }} ? 'true' : 'false'" aria-current="{{ $pageIndex === 0 ? 'true' : 'false' }}"
                        aria-label="{{ __('Page :number of :total', ['number' => $pageIndex + 1, 'total' => count($pages)]) }}"><span></span></button>
                @endforeach
            </div>
        @endif
    </div>
@else
    <div @class(['inv-collage', 'inv-collage--tape' => $tape])>
        @foreach ($config['images'] as $image)
            @php
                $classes = [
                    'inv-collage__item inv-collage__item--'.($loop->index % 3),
                    // A last print without a partner goes across, like the third of a set.
                    'inv-collage__item--alone' => $loop->last && $loop->index % 3 === 0 && ! $loop->first,
                ];
                $hidden = isset($limit) && $loop->index >= $limit;
            @endphp
            @if ($zoomable ?? false)
                <button type="button" @class($classes) @animate('images', $loop->index) x-on:click="index = {{ $loop->index }}; zoom = true" aria-label="{{ __('Enlarge photo') }}"
                    @if ($hidden) x-show="all" x-cloak @endif>
                    <img src="{{ $image }}" alt="" loading="lazy" decoding="async">
                </button>
            @else
                <figure @class($classes) @animate('images', $loop->index)>
                    <img src="{{ $image }}" alt="" loading="lazy" decoding="async">
                </figure>
            @endif
        @endforeach
    </div>
@endif
