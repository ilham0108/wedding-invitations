{{--
    The picture of a template card: the uploaded thumbnail, or the real cover in a frame scaled to the card.
    The frame is a phone screen ($frameWidth wide). Once loaded, its cover is measured and the whole of it is fitted
    into the card, however tall it is, centred on the theme background (the frame is same-origin, so it can be read).
    wire:key + wire:ignore: Livewire re-renders of the list (publish, unpublish, delete) leave a loaded frame alone, and
    a new version of the template (another frame URL) gets a fresh one. Without them the morph drops the frame's src,
    which is only set by script, and the card falls back to the bare background picture.
--}}
@if ($template->thumbnailUrl())
    <img src="{{ $template->thumbnailUrl() }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover">
@else
    <div wire:key="card-cover-{{ $frameUrl }}" wire:ignore class="absolute inset-0 overflow-hidden" style="{{ $styleVariables }} background: var(--inv-bg);"
        x-data="{
            frameHeight: {{ $frameHeight }},
            fit() {
                const box = $el.getBoundingClientRect();

                if (box.width === 0) {
                    return;
                }

                const scale = Math.min(box.width / {{ $frameWidth }}, box.height / this.frameHeight);
                $el.style.setProperty('--card-scale', scale);
                $el.style.setProperty('--card-left', ((box.width - {{ $frameWidth }} * scale) / 2) + 'px');
            },
            measure(frame, again = true) {
                // Web fonts can still change the cover's height after the load event: measure once more.
                if (again) {
                    setTimeout(() => this.measure(frame, false), 900);
                }

                try {
                    // Only the cover counts (every design marks its root data-inv-cover): some designs render more
                    // below it, which the card never shows.
                    const page = frame.contentDocument;
                    const cover = page?.querySelector('[data-inv-cover]');

                    if (cover) {
                        const bottom = Math.ceil(cover.getBoundingClientRect().bottom + (frame.contentWindow?.scrollY ?? 0));
                        this.frameHeight = Math.max({{ $frameHeight }}, bottom);
                        frame.height = this.frameHeight;
                    }
                } catch {
                    // Not readable: the frame keeps its phone height and is scaled to the card's width.
                }

                this.fit();
            },
        }"
        x-init="fit(); new ResizeObserver(() => fit()).observe($el)">
        @if ($coverImage)
            <img src="{{ $coverImage }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover">
        @endif
        {{-- Loaded once the card nears the screen: a page of cards should not open every template at once. --}}
        <iframe data-src="{{ $frameUrl }}" x-intersect.once.margin.200px="$el.src = $el.dataset.src" x-on:load="measure($el)" title="{{ $template->name }}" width="{{ $frameWidth }}" height="{{ $frameHeight }}" scrolling="no" tabindex="-1" aria-hidden="true"
            class="absolute top-0 max-w-none origin-top-left border-0" style="left: var(--card-left, 0); pointer-events: none; transform: scale(var(--card-scale, 0.2));"></iframe>
    </div>
@endif
