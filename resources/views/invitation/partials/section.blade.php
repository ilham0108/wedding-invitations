{{-- One rendered section with its anchor, background and data attributes. Shared by the classic page and design pages. --}}
<section id="section-{{ $section['key'] }}" data-section="{{ $section['type'] }}"
    @include('invitation.partials.backdrop-attributes')
    @include('invitation.partials.section-style')
    {{-- The cover's dark overlay sits under the ornaments, so they are dimmed to match it (invitation.css "Ornaments"). --}}
    @if ($section['type'] === 'cover' && ($section['config']['overlay'] ?? false) && filled($section['config']['background_image'] ?? null)) data-inv-dim-ornaments @endif
    @class([
        $sectionClass ?? '',
        'inv-has-ornaments' => ! empty($section['ornaments']),
        // The classic cover without a photo draws a gradient (.inv-cover--gradient), which the section takes over when it has ornaments.
        'inv-cover-host--gradient' => $section['type'] === 'cover' && ($classic ?? true) && blank($section['config']['background_image'] ?? null),
        'inv-section--screen inv-section--'.($section['height'] ?? 'auto') => ($section['height'] ?? 'auto') !== 'auto',
        'inv-heading-size--'.($section['heading_size'] ?? 'default') => ($section['heading_size'] ?? 'default') !== 'default',
        'inv-heading-align--'.($section['heading_align'] ?? 'default') => ($section['heading_align'] ?? 'default') !== 'default',
        'inv-section-divider--none' => ($section['divider'] ?? 'default') === 'none',
        'inv-text-size--'.($section['text_size'] ?? 'default') => ($section['text_size'] ?? 'default') !== 'default',
        'inv-section' => $section['type'] !== 'cover' && ($classic ?? true),
        'inv-animate' => $section['type'] !== 'cover' && ($classic ?? true),
        'inv-section--plain' => $section['background'] === 'plain' && ($classic ?? true),
        'inv-section--muted' => $section['background'] === 'muted' && ($classic ?? true),
        'inv-section--primary' => $section['background'] === 'primary' && ($classic ?? true),
    ])>
    {{-- The body sits between the back and the front ornament layers. --}}
    <div class="inv-section-body">
        @include($section['view'], ['config' => $section['config'], 'variant' => $section['variant']])
    </div>
    @include('invitation.partials.ornaments', ['ornaments' => $section['ornaments']])
</section>
