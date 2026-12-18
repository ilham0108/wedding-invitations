@php($hasImage = filled($config['background_image']))

<div @class(['inv-cover relative flex min-h-svh items-center justify-center overflow-hidden px-6 py-16', 'inv-cover--gradient' => ! $hasImage, 'inv-cover--with-bar' => \App\Support\CoverButton::atBottom($config['button_position'] ?? null)]) {!! \App\Support\CoverTitle::attributes($config['title_position'] ?? null) !!}{!! \App\Support\CoverSafeArea::attributes($config) !!}
    style="{{ \App\Support\CoverTitle::style($config['title_offset'] ?? 0) }} {{ \App\Support\CoverSafeArea::style($config) }}">
    @if ($hasImage)
        <img src="{{ $config['background_image'] }}" alt="" fetchpriority="high" decoding="async"
            class="absolute inset-0 h-full w-full object-cover inv-bg-motion--{{ $config['background_motion'] }}"
            style="{{ \App\Support\PhotoStyle::image($config['background_image_focus'] ?? null) }}">
        @if ($config['overlay'])
            <div class="absolute inset-0 bg-black/45"></div>
        @endif
    @endif

    @include('invitation.partials.cover-photo', ['where' => 'free', 'alt' => $config['title'] ?: $invitation->title])

    <div @class([
        'inv-cover__content relative z-10 w-full max-w-xl',
        'text-center' => ($config['alignment'] ?? 'center') !== 'left',
        'text-left' => ($config['alignment'] ?? 'center') === 'left',
        // A solid frame uses the theme surface, so its text keeps the theme text color.
        'text-white' => $hasImage && $config['overlay'] && $config['frame_style'] !== 'solid' && blank($section['colors']['text'] ?? null),
        'inv-frame inv-frame--'.$config['frame_style'].' px-6 py-14 sm:px-10',
        'inv-frame--arch' => $config['frame_shape'] === 'arch',
    ])>
        @include('invitation.partials.cover-photo', ['alt' => $config['title'] ?: $invitation->title])

        @if (filled($config['arabic_text'] ?? null))
            <p class="inv-cover-arabic" lang="ar" dir="rtl" @animate('arabic_text')>{{ $config['arabic_text'] }}</p>
        @endif

        @if (filled($config['subtitle']))
            <p dir="auto" @class(['text-xs uppercase tracking-[0.35em] inv-muted' => ($config['subtitle_style'] ?? 'design') !== 'script', 'inv-cover-subtitle--script' => ($config['subtitle_style'] ?? 'design') === 'script']) @if ((int) ($config['subtitle_size'] ?? 100) !== 100) style="zoom: {{ (int) $config['subtitle_size'] / 100 }}" @endif @animate('subtitle')>{{ \App\Support\CurvedText::html($config['subtitle'], $config['subtitle_curve'] ?? 0) }}</p>
        @endif

        <h1 dir="auto" class="inv-heading mt-5 text-5xl sm:text-6xl" @animate('title')>@include('invitation.partials.cover-title', ['names' => $config['title'] ?: $invitation->title, 'layout' => \App\Support\CoverTitle::layout($config['title_layout'] ?? null) ?? 'line', 'curve' => $config['title_curve'] ?? 0])</h1>
        @include('invitation.partials.cover-photo', ['where' => 'below', 'alt' => $config['title'] ?: $invitation->title])

        @if (filled($config['date_text']) && ($config['date_style'] ?? 'plain') === 'ribbon')
            @include('invitation.partials.cover-date-ribbon')
        @elseif (filled($config['date_text']))
            <div class="inv-divider"></div>
            <p dir="auto" class="text-sm tracking-wide" @animate('date_text')>{{ $config['date_text'] }}</p>
        @endif

        @unless (\App\Support\CoverButton::atBottom($config['button_position'] ?? null))
            @include('invitation.partials.cover-guest')
            @include('invitation.sections.cover._button', ['onPhoto' => $hasImage && $config['frame_style'] !== 'solid'])
        @endunless
    </div>

    @if (\App\Support\CoverButton::atBottom($config['button_position'] ?? null))
        <div @class(['inv-cover-bar', 'text-white' => $hasImage && $config['overlay'] && blank($section['colors']['text'] ?? null)])>
            @include('invitation.partials.cover-guest')
            @include('invitation.sections.cover._button', ['onPhoto' => $hasImage])
        </div>
    @endif
</div>
