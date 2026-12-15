{{--
    Mocha Glass page frame (converted from the "Arina & Bagas" HTML design).
    Desktop: photo panel on the left, invitation column on the right. The cover is a
    full-screen layer that slides up when the guest opens the invitation.
--}}
@php
    $sections = collect($invitation->sections);
    $cover = $sections->firstWhere('type', 'cover');
    $photo = $cover['config']['background_image'] ?? null;
    $names = $cover ? ($cover['config']['title'] ?: $invitation->title) : $invitation->title;
    // Desktop side panel: its own content when set, otherwise the cover's.
    $panel = $cover['config'] ?? [];
    $panelPhoto = ($panel['desktop_image'] ?? null) ?: $photo;
    // Focal points picked in the editor (cover fields background_image_focus / desktop_image_focus).
    $photoPosition = \App\Support\PhotoStyle::background($cover['config']['background_image_focus'] ?? null);
    $panelPosition = filled($panel['desktop_image'] ?? null) ? \App\Support\PhotoStyle::background($panel['desktop_image_focus'] ?? null) : $photoPosition;
    $panelSubtitle = filled($panel['desktop_subtitle'] ?? null) ? $panel['desktop_subtitle'] : ($panel['subtitle'] ?? '');
    $panelTitle = filled($panel['desktop_title'] ?? null) ? $panel['desktop_title'] : $names;
@endphp

<div data-mg-root @if ($cover) data-mg-locked @endif
    @class([
        'mg',
        'mg--no-overlay' => $cover && ! $cover['config']['overlay'],
        'mg--align-left' => $cover && ($cover['config']['alignment'] ?? 'center') === 'left',
    ])>
    <aside class="mg-hero mg-hero--text-{{ $panel['desktop_text_position'] ?? 'center' }}" aria-hidden="true">
        <div @class(['mg-photo', 'mg-kenburns' => ($panel['background_motion'] ?? 'none') === 'none', 'inv-bg-motion--'.($panel['background_motion'] ?? 'none')]) @if ($panelPhoto) style="background-image: {{ \App\Support\CssUrl::wrap($panelPhoto) }}; {{ $panelPosition }}" @endif></div>
        <span class="mg-frame mg-frame--top"></span>
        <div class="mg-hero__text">
            @if (filled($panelSubtitle))
                <small>{{ $panelSubtitle }}</small>
            @endif
            <p class="mg-display">{{ $panelTitle }}</p>
            @if (filled($panel['desktop_text'] ?? null))
                <p class="mg-hero__body">{{ $panel['desktop_text'] }}</p>
            @endif
        </div>
        <span class="mg-frame mg-frame--bottom"></span>
        @include('invitation.partials.ornaments', ['ornaments' => $cover['desktop_ornaments'] ?? [], 'owner' => $cover['key'] ?? '', 'list' => 'desktop_ornaments'])
    </aside>

    @if ($cover)
        {{-- The cover layer's elements read the cover section (@animate). --}}
        @php($section = $cover)
        <div class="mg-cover" data-mg-cover @if ($cover['config']['overlay']) data-inv-dim-ornaments @endif {!! \App\Support\CoverTitle::attributes($cover['config']['title_position'] ?? null) !!}{!! \App\Support\CoverSafeArea::attributes($cover['config']) !!}
            @include('invitation.partials.section-style', ['section' => $cover, 'withStyle' => false])
            style="{{ \App\Support\CoverTitle::style($cover['config']['title_offset'] ?? 0) }} {{ \App\Support\CoverSafeArea::style($cover['config']) }} {{ $cover['section_style'] }}">
            <div class="mg-photo inv-bg-motion--{{ $cover['config']['background_motion'] }}" @if ($photo) style="background-image: {{ \App\Support\CssUrl::wrap($photo) }}; {{ $photoPosition }}" @endif></div>
            @include('invitation.partials.cover-photo', ['config' => $cover['config'], 'where' => 'free', 'alt' => $names, 'sectionKey' => $cover['key']])
            @if (filled($cover['config']['subtitle']))
                <span @class(['mg-tag', 'inv-cover-subtitle--script' => ($cover['config']['subtitle_style'] ?? 'design') === 'script']) dir="auto" @if ((int) ($cover['config']['subtitle_size'] ?? 100) !== 100) style="zoom: {{ (int) $cover['config']['subtitle_size'] / 100 }}" @endif @animate('subtitle')>{{ \App\Support\CurvedText::html($cover['config']['subtitle'], $cover['config']['subtitle_curve'] ?? 0) }}</span>
            @endif
            @if ($cover['variant'] === 'framed')
                <div @class(['mg-framebox mg-framebox--'.$cover['config']['frame_style'], 'mg-framebox--arch' => $cover['config']['frame_shape'] === 'arch'])>
            @endif
            @include('invitation.partials.cover-photo', ['config' => $cover['config'], 'alt' => $names])
            {{-- The eyebrow tag sits at the top of the layer, so the Arabic line goes right above the names. --}}
            @if (filled($cover['config']['arabic_text'] ?? null))
                <p class="inv-cover-arabic" lang="ar" dir="rtl" @animate('arabic_text')>{{ $cover['config']['arabic_text'] }}</p>
            @endif
            <h1 class="mg-names" dir="auto" @animate('title')>@include('designs.mocha-glass.partials.names', ['names' => $names, 'layout' => $cover['config']['title_layout'] ?? null, 'curve' => $cover['config']['title_curve'] ?? 0])</h1>
            @include('invitation.partials.cover-photo', ['config' => $cover['config'], 'where' => 'below', 'alt' => $names])
            @if (filled($cover['config']['date_text']) && ($cover['config']['date_style'] ?? 'plain') === 'ribbon')
                @include('invitation.partials.cover-date-ribbon', ['config' => $cover['config']])
            @elseif (filled($cover['config']['date_text']))
                <p class="mg-date" dir="auto" @animate('date_text')>{{ $cover['config']['date_text'] }}</p>
            @endif
            @php($buttonAtBottom = \App\Support\CoverButton::atBottom($cover['config']['button_position'] ?? null))
            {{-- The guest's name sits right above the open button, in the title block or at the bottom of the screen. --}}
            @unless ($buttonAtBottom)
                @include('designs.mocha-glass.partials.guest', ['config' => $cover['config']])
                @include('designs.mocha-glass.partials.cover-button')
            @endunless
            @if ($cover['variant'] === 'framed')
                </div>
            @endif
            @if ($buttonAtBottom)
                @include('designs.mocha-glass.partials.guest', ['config' => $cover['config']])
                @include('designs.mocha-glass.partials.cover-button')
            @endif
            @include('invitation.partials.ornaments', ['ornaments' => $cover['ornaments'], 'owner' => $cover['key']])
        </div>
    @endif

    <main class="mg-main">
        {{-- The cover photo stays behind the content until a section brings its own background photo. --}}
        <div class="mg-main__bg mg-photo" @if ($photo) style="background-image: {{ \App\Support\CssUrl::wrap($photo) }}" @endif>
            @include('invitation.partials.scroll-backdrop')
        </div>

        <div class="mg-content" data-inv-pages>
            @forelse ($sections as $section)
                @if ($section['native'])
                    @include('invitation.partials.section', ['sectionClass' => 'mg-section mg-section--'.$section['type'].' mg-bg-'.$section['background'], 'classic' => false, 'solidTypes' => ['quote']])
                @else
                    {{-- Sections without a Mocha Glass view keep their classic layout inside a glass card. --}}
                    <section id="section-{{ $section['key'] }}" data-section="{{ $section['type'] }}"
                        @include('invitation.partials.backdrop-attributes')
                        @include('invitation.partials.section-style')
                        @class(['mg-section mg-bg-'.$section['background'], 'inv-has-ornaments' => ! empty($section['ornaments']), 'inv-section--screen inv-section--'.$section['height'] => $section['height'] !== 'auto', 'inv-heading-size--'.$section['heading_size'] => $section['heading_size'] !== 'default', 'inv-heading-align--'.$section['heading_align'] => $section['heading_align'] !== 'default', 'inv-section-divider--none' => ($section['divider'] ?? 'default') === 'none', 'inv-text-size--'.$section['text_size'] => $section['text_size'] !== 'default'])>
                        <div class="inv-section-body mg-card mg-classic inv-animate">
                            @include($section['view'], ['config' => $section['config'], 'variant' => $section['variant']])
                        </div>
                        @include('invitation.partials.ornaments', ['ornaments' => $section['ornaments']])
                    </section>
                @endif
            @empty
                <p class="mg-section mg-lead">{{ __('This invitation has no visible sections yet.') }}</p>
            @endforelse

            @if ($showBranding)
                <p class="mg-branding" data-inv-branding>@include('invitation.partials.made-with')</p>
            @endif
        </div>
    </main>

    @include('invitation.partials.nav')

    <canvas class="mg-particles" data-mg-particles aria-hidden="true"></canvas>
</div>
