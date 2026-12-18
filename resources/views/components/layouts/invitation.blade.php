{{-- $static: a still page without JavaScript or motion (template cards, TemplateCardController).
     $loader: the loading screen until pictures and fonts are in (guests and the public template preview, not the editors' frames).
     $coverLock: false in the editors' frames, which scroll without the open button (cover-lock.js, mocha-glass.js).
     $track: only on guests' pages (PublicInvitationController): where resources/js/analytics.js reports events.
     $previewBar: the 40px preview bar is on top (invitation.show), so screen-tall parts are that much shorter. --}}
@props(['invitation', 'static' => false, 'loader' => false, 'coverLock' => true, 'track' => null, 'previewBar' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $invitation->meta['title'] }}</title>
    <meta name="description" content="{{ $invitation->meta['description'] }}">
    <x-favicon />
    <meta name="robots" content="{{ $invitation->meta['indexable'] ? 'index, follow' : 'noindex, nofollow' }}">
    @if ($invitation->meta['canonical'])
        <link rel="canonical" href="{{ $invitation->meta['canonical'] }}">
        <meta property="og:url" content="{{ $invitation->meta['canonical'] }}">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $invitation->meta['title'] }}">
    <meta property="og:description" content="{{ $invitation->meta['description'] }}">
    @if ($invitation->meta['image'])
        {{-- Usually a 1200×630 JPEG made by OgImageService, the size chat apps show as a large preview. --}}
        <meta property="og:image" content="{{ url($invitation->meta['image']) }}">
        @if (str_ends_with($invitation->meta['image'], '.jpg'))
            <meta property="og:image:type" content="image/jpeg">
            <meta property="og:image:width" content="{{ \App\Services\OgImageService::WIDTH }}">
            <meta property="og:image:height" content="{{ \App\Services\OgImageService::HEIGHT }}">
        @endif
        <meta property="og:image:alt" content="{{ $invitation->meta['title'] }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="{{ $invitation->fontStylesheetUrl }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">

    {{-- Entrance animations only hide content once JavaScript is known to run. --}}
    @unless ($static)
        <script>document.documentElement.classList.add('inv-js'{!! $loader && ! $static ? ", 'inv-loading'" : '' !!})</script>
    @endunless

    {{-- Values are whitelisted/validated by ThemeResolver before reaching this block. --}}
    <style>:root { {!! $invitation->cssVariables !!} }</style>

    @php($uploadedStylesheet = app(\App\Services\Invitation\DesignRegistry::class)->stylesheet($invitation->design))
    @if ($static)
        {{-- No invitation script on a still page. A cover photo in a frame is the one exception: resources/js/static-cover.js fits it to the frame's openings. --}}
        @php($framedCover = filled(collect($invitation->sections)->firstWhere('type', 'cover')['config']['photo_frame'] ?? null))
        @vite(['resources/css/invitation.css', ...($framedCover ? ['resources/js/static-cover.js'] : []), ...array_filter($invitation->assets, fn (string $asset): bool => str_ends_with($asset, '.css'))])
    @else
        @vite(['resources/css/invitation.css', 'resources/js/invitation.js', ...$invitation->assets])
    @endif
    @if ($uploadedStylesheet)
        <link rel="stylesheet" href="{{ $uploadedStylesheet }}">
    @endif
</head>

<body class="inv-body inv-btn-{{ $invitation->theme['button_style'] }} inv-design-{{ $invitation->design }} {{ $static ? 'inv-static' : '' }}"
    data-inv-animation="{{ $invitation->decoration['animation'] }}" data-inv-speed="{{ $invitation->decoration['animation_speed'] }}"
    data-inv-divider="{{ $invitation->decoration['divider'] }}" data-inv-texture="{{ $invitation->decoration['texture'] }}"
    data-inv-desktop="{{ $invitation->pageView ? 'design' : $invitation->decoration['desktop_layout'] }}"
    {{-- Ornament under section headings: "mask" (built-in, drawn in the secondary color) or "image" (library image as is). --}}
    data-inv-heading-ornament="{{ in_array($invitation->decoration['heading_ornament'], ['design', 'none', 'image'], true) ? $invitation->decoration['heading_ornament'] : 'mask' }}"
    data-inv-heading-ornament-size="{{ $invitation->decoration['heading_ornament_size'] }}"
    data-inv-heading-scale="{{ $invitation->decoration['heading_scale'] }}" data-inv-text-scale="{{ $invitation->decoration['text_scale'] }}"
    {{-- Theme font weights, only when chosen (values come from --inv-heading-weight / --inv-body-weight). --}}
    @if (($invitation->theme['heading_weight'] ?? 'default') !== 'default') data-inv-heading-weight="{{ $invitation->theme['heading_weight'] }}" @endif
    @if (($invitation->theme['body_weight'] ?? 'default') !== 'default') data-inv-body-weight="{{ $invitation->theme['body_weight'] }}" @endif
    data-inv-scroll="{{ $static ? 'vertical' : ($invitation->decoration['scroll_direction'] ?? 'vertical') }}"
    data-inv-depth-motion="{{ $static ? 'none' : ($invitation->decoration['depth_motion'] ?? 'none') }}"
    data-inv-depth-strength="{{ $invitation->decoration['depth_strength'] ?? 'normal' }}"
    data-inv-opening="{{ $static ? 'none' : ($invitation->decoration['opening'] ?? 'none') }}"
    data-inv-divider-size="{{ $invitation->decoration['divider_size'] ?? 'medium' }}"
    {{-- Card layout (invitation.css "Card layout"): only on the classic page, designs with a page frame lay out their own. --}}
    @php($cards = ! $invitation->pageView && ($invitation->decoration['section_layout'] ?? 'flow') === 'cards')
    data-inv-layout="{{ $cards ? 'cards' : 'flow' }}"
    @if ($cards)
        data-inv-card-page="{{ $invitation->decoration['card_page'] ?? 'background' }}"
        data-inv-card-tilt="{{ $static ? 'off' : ($invitation->decoration['card_tilt'] ?? 'off') }}"
    @endif
    data-inv-particles="{{ $static ? 'none' : ($invitation->decoration['particles'] ?? 'none') }}"
    data-inv-crayon="{{ $invitation->decoration['crayon'] ?? 'none' }}"
    @unless ($coverLock) data-inv-cover-lock="off" @endunless
    {{-- The floating menu (invitation.partials.nav) is on the page: room is kept for it under the last section. --}}
    @if ($invitation->nav !== []) data-inv-has-nav @endif
    @if ($previewBar) data-inv-preview-bar @endif
    @if ($track && ! $static) data-inv-track="{{ $track['url'] }}" @if ($track['guest']) data-inv-track-guest @endif @endif
    @php($ornamentImages = array_filter([
        '--inv-heading-ornament' => $invitation->decoration['heading_ornament_url'] ?? null,
        '--inv-divider-image' => $invitation->decoration['divider_url'] ?? null,
        '--inv-card-frame' => $cards ? ($invitation->decoration['card_frame_url'] ?? null) : null,
    ], 'filled'))
    {{-- Safe area of the card frame as bare numbers: top and bottom in percent of the card height, sides of its width (whitelisted, see decoration_options). --}}
    @php($cardSafe = $cards ? collect(['top', 'side', 'bottom'])->map(fn (string $edge): string => "--inv-card-safe-{$edge}: ".(int) ($invitation->decoration["card_safe_{$edge}"] ?? 0))->push('--inv-card-band: '.(int) ($invitation->decoration['card_frame_band'] ?? 50))->implode('; ') : '')
    @if ($ornamentImages !== [] || $cardSafe !== '') style="{{ collect($ornamentImages)->map(fn (string $url, string $name): string => $name.': '.\App\Support\CssUrl::wrap($url))->push($cardSafe)->filter()->implode('; ') }}" @endif>
    {{-- Crayon strokes (decoration "crayon", invitation.css): rough edges plus paper showing through the stroke. Always
         present so the builder can switch the decoration in place; unused until data-inv-crayon asks for it. --}}
    <svg width="0" height="0" aria-hidden="true" focusable="false" style="position: absolute">
        <filter id="inv-crayon" x="-5%" y="-5%" width="110%" height="110%" color-interpolation-filters="sRGB">
            <feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" seed="3" result="rough-noise" />
            <feDisplacementMap in="SourceGraphic" in2="rough-noise" scale="2" xChannelSelector="R" yChannelSelector="G" result="rough" />
            <feTurbulence type="fractalNoise" baseFrequency="1.6" numOctaves="1" seed="8" result="grain" />
            <feColorMatrix in="grain" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 -2 1.9" result="grain-mask" />
            <feComposite in="rough" in2="grain-mask" operator="in" />
        </filter>
        <filter id="inv-crayon-soft" x="-5%" y="-5%" width="110%" height="110%" color-interpolation-filters="sRGB">
            <feTurbulence type="fractalNoise" baseFrequency="1" numOctaves="2" seed="3" result="rough-noise" />
            <feDisplacementMap in="SourceGraphic" in2="rough-noise" scale="1.5" xChannelSelector="R" yChannelSelector="G" result="rough" />
            <feTurbulence type="fractalNoise" baseFrequency="2.5" numOctaves="1" seed="8" result="grain" />
            <feColorMatrix in="grain" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 -1.6 1.7" result="grain-mask" />
            <feComposite in="rough" in2="grain-mask" operator="in" />
        </filter>
    </svg>
    @if ($loader && ! $static)
        @include('invitation.partials.page-loader')
    @endif
    {{ $slot }}
</body>

</html>
