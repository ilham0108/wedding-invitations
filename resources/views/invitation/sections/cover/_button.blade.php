{{--
    Classic cover button: text, or only an icon (field "button_display"). $onPhoto: the icon sits directly on the photo.
    The guest's name (invitation.partials.cover-guest) sits right above it.
    Its side and place come from "button_position" / "button_align" (App\Support\CoverButton); at the bottom it sits
    in the cover's bottom bar, outside the text.
--}}
@php($iconOnly = $config['button_display'] !== 'label')
@php($atBottom = \App\Support\CoverButton::atBottom($config['button_position'] ?? null))

@if ($iconOnly || filled($config['button_label']))
    <button type="button" @class([\App\Support\CoverButton::classes($config['button_position'] ?? null, $config['button_align'] ?? null, $config['alignment'] ?? 'center'), 'mt-5' => ! $atBottom, 'inv-btn' => ! $iconOnly, 'inv-cue' => $iconOnly, 'inv-cue--on-photo' => $iconOnly && $onPhoto]) @animate('button_label') x-data data-inv-open
        @if ($iconOnly) aria-label="{{ $config['button_label'] ?: __('Open Invitation') }}" @endif
        x-on:click="const next = $el.closest('section').nextElementSibling; if (next) { window.invPages ? window.invPages.go(next) : (window.invScrollToSection ? window.invScrollToSection(next, { opening: true }) : next.scrollIntoView({ behavior: 'smooth' })) }">
        @if ($iconOnly)
            @include('invitation.partials.cover-cue', ['cue' => $config['button_display']])
        @else
            <i class="fa-regular fa-envelope-open" aria-hidden="true"></i>{{ $config['button_label'] }}
        @endif
    </button>
@endif
