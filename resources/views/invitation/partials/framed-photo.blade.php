{{--
    A portrait with the section's photo shape or frame (couple "photo_shape", "photo_frame", "photo_frame_inset"); a frame replaces the shape: photo-frame.js masks the photo to the frame's opening.
    Without either, the design's own <img> is kept: $imageClass / $imageStyle. With a frame, the frame image sets the
    size and the photo fills its opening, inset by photo_frame_inset percent; $wrapperClass sizes the block.
    $focus is the person's "photo_focus": the part of the photo that stays visible when it is cropped.
    $loading defaults to "lazy"; the cover photo (cover-photo partial) passes "eager" because it is on the first screen.
--}}
@php
    $shape = $config['photo_shape'] ?? 'default';
    $frame = $config['photo_frame'] ?? null;
    $position = \App\Support\PhotoStyle::image($focus ?? null);
    $corners = $frame === null && $shape === 'custom'
        ? collect(['tl' => 'photo_radius_top_left', 'tr' => 'photo_radius_top_right', 'br' => 'photo_radius_bottom_right', 'bl' => 'photo_radius_bottom_left'])
            ->map(fn (string $key, string $name): string => "--inv-photo-{$name}: ".($config[$key] ?? 0).'%;')
            ->implode(' ')
        : '';
@endphp

@if ($frame === null && $shape === 'default')
    <img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $loading ?? 'lazy' }}" decoding="async" class="{{ $imageClass }}" @if (filled($imageStyle ?? null) || $position !== '') style="{{ trim(($imageStyle ?? '').' '.$position) }}" @endif>
@else
    <div @class(['inv-photo', 'inv-photo--'.$shape => $frame === null, 'inv-photo--framed' => $frame !== null, $wrapperClass])
        style="--inv-photo-inset: {{ $config['photo_frame_inset'] ?? 12 }}%; {{ $corners }}">
        <img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $loading ?? 'lazy' }}" decoding="async" class="inv-photo__image" @if ($position !== '') style="{{ $position }}" @endif>
        @if ($frame !== null && filled($secondSrc ?? null))
            {{-- A second photo for a frame with two openings (cover "photo_second"); photo-frame.js puts it in the second one. --}}
            <img src="{{ $secondSrc }}" alt="{{ $secondAlt ?? '' }}" loading="{{ $loading ?? 'lazy' }}" decoding="async" class="inv-photo__image inv-photo__image--second" @if (\App\Support\PhotoStyle::image($secondFocus ?? null) !== '') style="{{ \App\Support\PhotoStyle::image($secondFocus ?? null) }}" @endif>
        @endif
        @if ($frame !== null)
            <img src="{{ $frame }}" alt="" aria-hidden="true" loading="{{ $loading ?? 'lazy' }}" decoding="async" class="inv-photo__frame">
        @endif
    </div>
@endif
