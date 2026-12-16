<?php

namespace App\Services\Invitation;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationSection;
use App\Models\InvitationTemplate;
use App\Services\MusicService;
use App\Services\OgImageService;
use App\Services\Rsvp\GuestbookService;
use App\Services\Rsvp\PreviewGuestbook;
use App\Services\Rsvp\RsvpService;
use App\Services\Template\TemplateSchema;
use App\Support\CoverButton;
use App\Support\CssUrl;
use App\Support\CurvedText;
use App\Support\EventCalendar;
use App\Support\PhotoSide;
use App\Support\SafeUrl;
use App\Support\VideoEmbed;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns template configuration + invitation data into a RenderedInvitation.
 * The renderer never knows about specific templates: it only interprets config.
 */
class InvitationRenderer
{
    private const PREVIEW_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private SectionRegistry $registry,
        private ThemeResolver $themes,
        private DecorationResolver $decorations,
        private DesignRegistry $designs,
        private Ornaments $ornaments,
        private RsvpService $rsvps,
        private GuestbookService $guestbook,
        private MusicService $music,
        private SectionFonts $sectionFonts,
        private SectionColors $sectionColors,
        private SectionAnimations $sectionAnimations,
        private PreviewGuestbook $previewGuestbook,
        private OgImageService $ogImages,
        private NavigationMenu $navigation,
    ) {}

    public function forInvitation(Invitation $invitation, bool $isPreview = false, ?Guest $guest = null): RenderedInvitation
    {
        $invitation->loadMissing([
            'settings',
            'sections' => fn ($query) => $query->where('is_enabled', true),
        ]);

        $settings = $invitation->settings;
        $design = $this->designs->resolve($settings?->design);

        $sections = $invitation->sections
            ->filter(fn (InvitationSection $section): bool => $section->is_enabled && $this->registry->has($section->type))
            ->map(fn (InvitationSection $section): array => $this->buildSection(
                key: $section->ulid,
                type: $section->type,
                variant: $section->variant,
                background: $section->theme['background'] ?? null,
                height: $section->theme['height'] ?? null,
                headingSize: $section->theme['heading_size'] ?? null,
                headingAlign: $section->theme['heading_align'] ?? null,
                divider: $section->theme['divider'] ?? null,
                textSize: $section->theme['text_size'] ?? null,
                fonts: $section->theme['fonts'] ?? [],
                colors: $section->theme['colors'] ?? [],
                animations: $section->theme['animations'] ?? [],
                config: array_replace(
                    $this->registry->defaults($section->type),
                    $section->configuration ?? [],
                ),
                timezone: $invitation->timezone,
                design: $design,
                ornaments: $section->theme['ornaments'] ?? [],
                desktopOrnaments: $section->theme['desktop_ornaments'] ?? [],
            ))
            ->values()
            ->all();

        // Theme and decoration come from the copy taken at creation, never from the live template.
        $theme = $this->themes->resolve($settings?->template_theme ?? [], $settings?->theme ?? []);
        $decoration = $this->decorations->forPage($settings?->decoration ?? []);
        $cover = $this->firstConfig($sections, 'cover');

        return new RenderedInvitation(
            title: $invitation->title,
            timezone: $invitation->timezone,
            theme: $theme,
            cssVariables: $this->themes->cssVariables($theme),
            fontStylesheetUrl: $this->themes->fontStylesheetUrl($theme, [...$this->designs->fonts($design), ...$this->sectionFonts->families($sections)]),
            decoration: $decoration,
            design: $design,
            pageView: $this->designs->pageView($design),
            assets: $this->designs->assets($design),
            sections: $sections,
            meta: [
                'title' => $settings?->meta_title ?: $invitation->title,
                'description' => $settings?->meta_description ?: ($cover['subtitle'] ?? '') ?: __('You are invited to :title.', ['title' => $invitation->title]),
                // A share picture chat apps can show (OgImageService); the cover is cropped around its focal point.
                'image' => $settings?->og_image
                    ? $this->ogImages->url($this->safeUrl($settings->og_image))
                    : $this->ogImages->url($cover['background_image'] ?? null, $cover['background_image_focus'] ?? null),
                'canonical' => route('invitations.public', $invitation->slug),
                // A personal link carries the guest's name: never indexed, whatever the owner allows for the public page.
                'indexable' => ! $isPreview && $guest === null && $invitation->isPublished() && (bool) $settings?->allow_search_indexing,
            ],
            countdownTarget: $this->countdownTarget($sections, $invitation->timezone),
            isPreview: $isPreview,
            guestName: $guest?->name,
            interaction: $this->interaction($invitation, $sections, $isPreview, $guest),
            music: $this->music->forPage($invitation),
            nav: $this->navigation->items($sections, $decoration, $design),
        );
    }

    /**
     * Context for the RSVP and wishes forms. Forms have no action in preview mode.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @return array{token?: ?string, rsvp?: array<string, mixed>, wishes?: array<string, mixed>}
     */
    private function interaction(Invitation $invitation, array $sections, bool $isPreview, ?Guest $guest): array
    {
        $types = array_column($sections, 'type');
        $interaction = ['token' => $guest?->token];

        if (in_array('rsvp', $types, true)) {
            $config = $this->firstConfig($sections, 'rsvp');
            $existing = $guest?->rsvp()->first(['attendance', 'number_of_guests', 'meal_preference', 'message']);

            $interaction['rsvp'] = [
                'open' => $this->rsvps->isOpen($invitation, $config),
                'action' => $isPreview ? null : route('invitations.rsvp', $invitation->slug),
                'max_guests' => $this->rsvps->maxGuests($config, $guest),
                'meal_options' => $this->rsvps->mealOptions($config),
                'existing' => $existing ? [
                    'attendance' => $existing->attendance->value,
                    'attendance_label' => $existing->attendance->label(),
                    'number_of_guests' => $existing->number_of_guests,
                    'meal_preference' => $existing->meal_preference,
                    'message' => $existing->message,
                ] : null,
            ];
        }

        if (in_array('wishes', $types, true)) {
            $config = $this->firstConfig($sections, 'wishes');

            $showMessages = $config['show_messages'] ?? true;

            // In the owner's preview a wish is kept for the owner only, above the real ones (PreviewGuestbook).
            $interaction['wishes'] = [
                'open' => ! $invitation->hasExpired(),
                'action' => $isPreview ? route('dashboard.invitations.preview.wishes', $invitation) : route('invitations.wishes', $invitation->slug),
                'preview' => $isPreview,
                'messages' => $showMessages ? [
                    ...($isPreview ? $this->previewGuestbook->messages(PreviewGuestbook::invitationScope($invitation)) : []),
                    ...$this->guestbook->approvedForDisplay($invitation),
                ] : [],
            ];
        }

        return $interaction;
    }

    /**
     * Render a template with its sample content, without touching any invitation.
     * Without samples it shows exactly what a new invitation starts with.
     * With $coverOnly it renders just the cover (else the first section), without music, for template cards.
     */
    public function forTemplatePreview(InvitationTemplate $template, bool $withSamples = true, bool $coverOnly = false): RenderedInvitation
    {
        $templateDefaults = $template->default_configuration ?? [];
        $design = $this->designs->resolve($template->design);
        $samples = $withSamples ? ($template->sample_content ?? []) : [];

        $blueprints = collect($template->sectionBlueprint())
            ->filter(fn (array $blueprint): bool => $this->registry->has($blueprint['type']));

        if ($coverOnly) {
            $blueprints = collect([$blueprints->firstWhere('type', 'cover') ?? $blueprints->first()])->filter();
        }

        $sections = $blueprints
            ->map(fn (array $blueprint, int $index): array => $this->buildSection(
                key: 'preview-'.$index,
                type: $blueprint['type'],
                variant: $blueprint['variant'],
                background: $blueprint['background'],
                height: $blueprint['height'],
                headingSize: $blueprint['heading_size'],
                headingAlign: $blueprint['heading_align'],
                divider: $blueprint['divider'] ?? null,
                textSize: $blueprint['text_size'],
                fonts: $blueprint['fonts'],
                colors: $blueprint['colors'],
                animations: $blueprint['animations'],
                config: array_replace(
                    $this->registry->defaults($blueprint['type']),
                    $templateDefaults[$blueprint['type']] ?? [],
                    $samples[$blueprint['type']] ?? [],
                ),
                timezone: self::PREVIEW_TIMEZONE,
                design: $design,
                ornaments: $blueprint['ornaments'],
                desktopOrnaments: $blueprint['desktop_ornaments'],
            ))
            ->values()
            ->all();

        $theme = $this->themes->resolve($template->theme ?? []);
        $decoration = $this->decorations->forPage($template->decoration ?? []);
        $title = $this->firstConfig($sections, 'cover')['title'] ?? $template->name;

        return new RenderedInvitation(
            title: $title ?: $template->name,
            timezone: self::PREVIEW_TIMEZONE,
            theme: $theme,
            cssVariables: $this->themes->cssVariables($theme),
            fontStylesheetUrl: $this->themes->fontStylesheetUrl($theme, [...$this->designs->fonts($design), ...$this->sectionFonts->families($sections)]),
            decoration: $decoration,
            design: $design,
            pageView: $this->designs->pageView($design),
            assets: $this->designs->assets($design),
            sections: $sections,
            meta: [
                'title' => $template->name.' · '.__('Template preview'),
                'description' => (string) $template->description,
                // Shared links show the template: its thumbnail, else the cover photo of the shown content.
                'image' => $coverOnly ? null : ($template->thumbnailUrl() !== null
                    ? $this->ogImages->url($template->thumbnailUrl())
                    : $this->ogImages->url($this->firstConfig($sections, 'cover')['background_image'] ?? null, $this->firstConfig($sections, 'cover')['background_image_focus'] ?? null)),
                'canonical' => null,
                'indexable' => false,
            ],
            countdownTarget: $this->countdownTarget($sections, self::PREVIEW_TIMEZONE),
            isPreview: true,
            music: $coverOnly ? null : $this->music->forTemplate($template),
            interaction: [
                'token' => null,
                'rsvp' => ['open' => true, 'action' => null, 'max_guests' => 5, 'meal_options' => [], 'existing' => null],
                // A wish sent here is kept for the sender only (PreviewGuestbook); template cards have no form.
                'wishes' => [
                    'open' => true,
                    'action' => $coverOnly ? null : route('templates.preview.wishes', $template),
                    'preview' => true,
                    'messages' => $coverOnly || ! ($this->firstConfig($sections, 'wishes')['show_messages'] ?? true)
                        ? []
                        : $this->previewGuestbook->messages(PreviewGuestbook::templateScope($template)),
                ],
            ],
            // Template cards show the cover alone, without a menu.
            nav: $coverOnly ? [] : $this->navigation->items($sections, $decoration, $design),
        );
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{key: string, type: string, variant: string, view: string, native: bool, background: string, height: string, heading_size: string, heading_align: string, divider: string, text_size: string, fonts: array<string, string>, colors: array<string, string>, animations: array<string, array{effect: string, delay: int}>, section_style: string, config: array<string, mixed>, ornaments: array<int, array<string, mixed>>, desktop_ornaments: array<int, array<string, mixed>>}
     */
    private function buildSection(string $key, string $type, ?string $variant, ?string $background, array $config, string $timezone, string $design, mixed $ornaments = [], mixed $desktopOrnaments = [], ?string $height = null, ?string $headingSize = null, ?string $textSize = null, mixed $fonts = [], mixed $colors = [], ?string $headingAlign = null, mixed $animations = [], ?string $divider = null): array
    {
        $variant = $this->registry->resolveVariant($type, $variant);
        $view = $this->designs->sectionView($design, $type, $variant);
        $fonts = $this->sectionFonts->clean($fonts);
        $colors = $this->sectionColors->clean($colors);

        return [
            'key' => $key,
            'type' => $type,
            'variant' => $variant,
            'view' => $view['view'],
            'native' => $view['native'],
            'background' => in_array($background, TemplateSchema::BACKGROUNDS, true) ? $background : 'default',
            'height' => in_array($height, TemplateSchema::HEIGHTS, true) ? $height : 'auto',
            'heading_size' => in_array($headingSize, TemplateSchema::FONT_SIZES, true) ? $headingSize : 'default',
            'heading_align' => in_array($headingAlign, TemplateSchema::HEADING_ALIGNS, true) ? $headingAlign : 'default',
            'divider' => in_array($divider, TemplateSchema::DIVIDERS, true) ? $divider : 'default',
            'text_size' => in_array($textSize, TemplateSchema::FONT_SIZES, true) ? $textSize : 'default',
            // The section's own fonts and colors (follow the theme when empty), applied by invitation.partials.section-style.
            'fonts' => $fonts,
            'colors' => $colors,
            // Entrance animations of single elements, read by the @animate directive in the section views.
            'animations' => $this->sectionAnimations->clean($type, $animations),
            'section_style' => trim($this->sectionFonts->style($fonts).' '.$this->sectionColors->style($colors).' '.$this->cardStyle($config).' '.$this->safeAreaStyle($type, $config)),
            // Text-free edges (invitation.partials.section-style prints data-inv-safe-area).
            'safe_area' => $this->safeAreaStyle($type, $config) !== '',
            // A frame picture of its own: the section is drawn framed in the flowing layout too (invitation.css "Card layout"),
            // on the classic page, where the builder offers the section frame (DesignRegistry feature "section_frame").
            'own_frame' => $this->designs->hasDesktopLayouts($design) && ($config['card_frame_style'] ?? null) === 'image' && $this->safeUrl($config['card_frame'] ?? null) !== null,
            'config' => $this->normalizeConfig($type, $config, $timezone),
            'ornaments' => $this->ornaments->clean($ornaments),
            // Only the cover uses these, on the desktop side panel of designs that have one.
            'desktop_ornaments' => $this->ornaments->clean($desktopOrnaments),
        ];
    }

    /**
     * Strip unsafe URLs and derive presentation values (embeds, phone links).
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    /**
     * A section's own card frame, space around its content and lengthened band (section fields "card_frame_style",
     * "card_frame", "card_safe_top", "card_safe_side", "card_frame_band"), as CSS variables the card layout reads (invitation.css "Card layout"). Empty when it
     * follows the theme. Written whatever the layout: outside the card layout nothing reads them.
     *
     * @param  array<string, mixed>  $config
     */
    private function cardStyle(array $config): string
    {
        $frame = match ($config['card_frame_style'] ?? null) {
            'none' => '--inv-card-frame: none;',
            'image' => ($url = $this->safeUrl($config['card_frame'] ?? null)) !== null ? '--inv-card-frame: '.CssUrl::wrap($url).';' : '',
            default => '',
        };

        $top = (int) $this->clampNumber($config['card_safe_top'] ?? null, 0, 0, 60);
        $side = (int) $this->clampNumber($config['card_safe_side'] ?? null, 0, 0, 40);
        $band = (int) $this->clampNumber($config['card_frame_band'] ?? null, 0, 0, 90);

        // Bare numbers: percent of the frame height (top, band) and of the card width (side), as invitation.css and
        // card-layout.js read them.
        return trim($frame
            .($top > 0 ? " --inv-card-safe-top: {$top};" : '')
            .($side > 0 ? " --inv-card-safe-side: {$side};" : '')
            // 1 to 9 is as high as the band goes (10, as card-layout.js), rather than silently following the theme.
            .($band > 0 ? ' --inv-card-band: '.max(10, $band).';' : ''));
    }

    /**
     * The section's text-free edges (section fields "safe_top", "safe_bottom", "safe_side") as bare numbers, percent of
     * the section width, which invitation.css ("Section safe area") turns into padding. Empty when none is set, and
     * always for the cover, whose fields of the same name are read by App\Support\CoverSafeArea.
     */
    private function safeAreaStyle(string $type, array $config): string
    {
        if ($type === 'cover') {
            return '';
        }

        $style = '';

        foreach (['top' => 60, 'bottom' => 60, 'side' => 30] as $edge => $max) {
            $percent = (int) round($this->clampNumber($config["safe_{$edge}"] ?? null, 0, 0, $max));

            if ($percent > 0) {
                $style .= " --inv-section-safe-{$edge}: {$percent};";
            }
        }

        return trim($style);
    }

    private function normalizeConfig(string $type, array $config, string $timezone): array
    {
        if (array_key_exists('background_photo', $config)) {
            $config['background_photo'] = $this->safeUrl($config['background_photo']);
            $config['background_overlay'] = in_array($config['background_overlay'] ?? null, ['strong', 'medium', 'light', 'none'], true) ? $config['background_overlay'] : 'strong';
        }

        if ($type === 'couple') {
            $config = PhotoSide::perPerson($config);
        }

        return match ($type) {
            'cover' => [
                ...$config,
                'background_image' => $this->safeUrl($config['background_image'] ?? null),
                'desktop_image' => $this->safeUrl($config['desktop_image'] ?? null),
                // The photo above the names (invitation.partials.cover-photo) and its optional frame.
                'photo' => $this->safeUrl($config['photo'] ?? null),
                'photo_frame' => $this->safeUrl($config['photo_frame'] ?? null),
                'photo_shape' => in_array($config['photo_shape'] ?? null, ['circle', 'oval', 'arch', 'rounded', 'none'], true) ? $config['photo_shape'] : 'circle',
                'photo_fade_top' => (bool) ($config['photo_fade_top'] ?? false),
                'photo_fade_bottom' => (bool) ($config['photo_fade_bottom'] ?? false),
                'photo_fade_left' => (bool) ($config['photo_fade_left'] ?? false),
                'photo_fade_right' => (bool) ($config['photo_fade_right'] ?? false),
                'photo_fade_size' => $this->clampNumber($config['photo_fade_size'] ?? null, 35, 5, 80),
                'photo_opacity' => $this->clampNumber($config['photo_opacity'] ?? null, 100, 10, 100),
                'photo_second' => $this->safeUrl($config['photo_second'] ?? null),
                'photo_placement' => in_array($config['photo_placement'] ?? null, ['above', 'below', 'free'], true) ? $config['photo_placement'] : 'above',
                'photo_x' => $this->clampNumber($config['photo_x'] ?? null, 50, -10, 110),
                'photo_y' => $this->clampNumber($config['photo_y'] ?? null, 30, -10, 110),
                'photo_layer' => ($config['photo_layer'] ?? null) === 'front' ? 'front' : 'back',
                'photo_width' => $this->clampNumber($config['photo_width'] ?? null, 50, 10, 100),
                'photo_tilt' => $this->clampNumber($config['photo_tilt'] ?? null, 0, -180, 180),
                'title_curve' => CurvedText::angle($config['title_curve'] ?? 0),
                'subtitle_curve' => CurvedText::angle($config['subtitle_curve'] ?? 0),
                'subtitle_size' => (int) round($this->clampNumber($config['subtitle_size'] ?? null, 100, 50, 250)),
                'subtitle_style' => ($config['subtitle_style'] ?? null) === 'script' ? 'script' : 'design',
                'date_style' => ($config['date_style'] ?? null) === 'ribbon' ? 'ribbon' : 'plain',
                'photo_border_width' => $this->clampNumber($config['photo_border_width'] ?? null, 0, 0, 12),
                'photo_border_color' => is_string($config['photo_border_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $config['photo_border_color']) === 1 ? $config['photo_border_color'] : '#ffffff',
                'photo_shadow' => in_array($config['photo_shadow'] ?? null, ['none', 'soft', 'strong'], true) ? $config['photo_shadow'] : 'none',
                'photo_frame_inset' => $this->clampNumber($config['photo_frame_inset'] ?? null, 12, 0, 40),
                'desktop_text_position' => in_array($config['desktop_text_position'] ?? null, ['top', 'center', 'bottom'], true) ? $config['desktop_text_position'] : 'center',
                'background_motion' => in_array($config['background_motion'] ?? null, ['none', 'zoom-out', 'drift'], true) ? $config['background_motion'] : 'none',
                'frame_style' => in_array($config['frame_style'] ?? null, ['blur', 'transparent', 'solid'], true) ? $config['frame_style'] : 'blur',
                'frame_shape' => in_array($config['frame_shape'] ?? null, ['rectangle', 'arch'], true) ? $config['frame_shape'] : 'rectangle',
                'button_display' => in_array($config['button_display'] ?? null, ['label', 'scroll', 'arrow'], true) ? $config['button_display'] : 'label',
                'button_position' => in_array($config['button_position'] ?? null, CoverButton::POSITIONS, true) ? $config['button_position'] : 'design',
                'button_align' => in_array($config['button_align'] ?? null, CoverButton::ALIGNS, true) ? $config['button_align'] : 'text',
            ],
            'greeting' => [...$config, 'emblem' => $this->safeUrl($config['emblem'] ?? null)],
            'quote' => [
                ...$config,
                'music_player' => (bool) ($config['music_player'] ?? false),
                'music_player_photo' => $this->safeUrl($config['music_player_photo'] ?? null),
                'music_player_title' => (bool) ($config['music_player_title'] ?? true),
            ],
            'countdown' => [
                ...$config,
                'calendar_mark' => in_array($config['calendar_mark'] ?? null, EventCalendar::MARKS, true) ? $config['calendar_mark'] : 'heart',
                'calendar_frame' => in_array($config['calendar_frame'] ?? null, EventCalendar::FRAMES, true) ? $config['calendar_frame'] : 'dashed',
                'calendar_week_start' => in_array($config['calendar_week_start'] ?? null, EventCalendar::WEEK_STARTS, true) ? $config['calendar_week_start'] : 'sunday',
                'calendar_day_names' => in_array($config['calendar_day_names'] ?? null, EventCalendar::DAY_NAMES, true) ? $config['calendar_day_names'] : 'id',
                'calendar_sunday' => (bool) ($config['calendar_sunday'] ?? true),
                'calendar_timer' => (bool) ($config['calendar_timer'] ?? false),
            ],
            'couple' => [
                ...$config,
                ...$this->photoCorners($config),
                'photo_shape' => in_array($config['photo_shape'] ?? null, ['default', 'rounded', 'circle', 'oval', 'arch', 'custom'], true) ? $config['photo_shape'] : 'default',
                'photo_frame' => $this->safeUrl($config['photo_frame'] ?? null),
                'photo_frame_inset' => is_numeric($config['photo_frame_inset'] ?? null) ? max(0.0, min(40.0, (float) $config['photo_frame_inset'])) : 12.0,
                'people' => $this->mapList($config['people'] ?? [], fn (array $person): array => [
                    ...$person,
                    'photo' => $this->safeUrl($person['photo'] ?? null),
                    'socials' => $this->socialLinks($person),
                ]),
            ],
            'story' => [...$config, 'entries' => $this->mapList($config['entries'] ?? [], fn (array $entry): array => [
                ...$entry,
                'image' => $this->safeUrl($entry['image'] ?? null),
                'icon_class' => ($entry['icon'] ?? '') === 'none' ? null : config('invitation.story_icons')[$entry['icon'] ?? ''] ?? config('invitation.story_icons.heart'),
            ])],
            'gallery' => [
                ...$config,
                'images' => array_values(array_filter(array_map(fn (mixed $url): ?string => $this->safeUrl($url), Arr::wrap($config['images'] ?? [])))),
                'collage_layout' => ($config['collage_layout'] ?? null) === 'grid' ? 'grid' : 'mixed',
                'collage_tape' => (bool) ($config['collage_tape'] ?? false),
            ],
            // The invitation video section only embeds YouTube and Vimeo players.
            'video' => [...$config, ...$this->streamingEmbed((string) ($config['url'] ?? ''))],
            'maps' => [...$config, 'maps_url' => $this->safeUrl($config['maps_url'] ?? null), 'embed_url' => $this->mapsEmbedUrl($config)],
            'contact' => [...$config, 'contacts' => $this->mapList($config['contacts'] ?? [], fn (array $contact): array => [...$contact, 'whatsapp' => $this->whatsAppNumber($contact['phone'] ?? null)])],
            'dress_code' => [
                ...$config,
                'colors' => array_values(array_filter(Arr::wrap($config['colors'] ?? []), fn (mixed $color): bool => is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1)),
                'notes' => $this->lines($config['notes'] ?? ''),
            ],
            'gift' => [...$config, 'wishlist' => $this->mapList($config['wishlist'] ?? [], fn (array $item): array => [...$item, 'url' => $this->safeUrl($item['url'] ?? null)])],
            'closing' => [...$config, 'photo' => $this->safeUrl($config['photo'] ?? null), 'inviters' => $this->lines($config['inviters'] ?? '')],
            'health_protocol' => [...$config, 'items' => $this->mapList($config['items'] ?? [], fn (array $item): array => [
                ...$item,
                'icon_class' => config('invitation.health_protocol_icons')[$item['icon'] ?? ''] ?? 'fa-solid fa-circle-check',
            ])],
            'event' => $this->events($config, $timezone),
            'rsvp' => [...$config, 'deadline_label' => $this->dateLabel($config['deadline'] ?? null)],
            default => $config,
        };
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    private function mapList(mixed $items, callable $callback): array
    {
        return collect(Arr::wrap($items))->filter(fn (mixed $item): bool => is_array($item))->map($callback)->values()->all();
    }

    /**
     * @param  array<string, mixed>  $person
     * @return array<string, string> network => safe URL, in display order
     */
    private function socialLinks(array $person): array
    {
        return collect(['instagram', 'tiktok', 'facebook', 'x', 'youtube'])
            ->mapWithKeys(fn (string $network): array => [$network => $this->safeUrl($person[$network] ?? null)])
            ->filter()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function lines(mixed $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text) ?: [])));
    }

    /**
     * Google Calendar "add event" link. Timed events are converted to UTC from the invitation
     * timezone; events without a start time become all-day events.
     *
     * @param  array<string, mixed>  $event
     */
    private function calendarUrl(array $event, string $timezone): ?string
    {
        if (empty($event['date'])) {
            return null;
        }

        try {
            if (filled($event['start_time'] ?? null)) {
                $start = CarbonImmutable::parse($event['date'].' '.$event['start_time'], $timezone)->utc();
                $end = filled($event['end_time'] ?? null) && empty($event['until_finished'])
                    ? CarbonImmutable::parse($event['date'].' '.$event['end_time'], $timezone)->utc()
                    : $start->addHours(2);
                $end = $end->greaterThan($start) ? $end : $start->addHours(2);
                $dates = $start->format('Ymd\THis\Z').'/'.$end->format('Ymd\THis\Z');
            } else {
                $day = CarbonImmutable::parse($event['date']);
                $dates = $day->format('Ymd').'/'.$day->addDay()->format('Ymd');
            }
        } catch (Throwable) {
            return null;
        }

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => (string) ($event['title'] ?? ''),
            'dates' => $dates,
            'location' => trim(($event['venue'] ?? '').' '.($event['address'] ?? '')),
            'details' => (string) ($event['description'] ?? ''),
        ]);
    }

    /**
     * Only http(s) URLs and root-relative paths may reach src/href attributes.
     */
    /**
     * Corner radii of the "custom" photo shape, in percent of the photo's width.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, float>
     */
    private function photoCorners(array $config): array
    {
        $corners = [];

        foreach (['top_left', 'top_right', 'bottom_right', 'bottom_left'] as $corner) {
            $value = $config["photo_radius_{$corner}"] ?? null;
            $corners["photo_radius_{$corner}"] = is_numeric($value) ? max(0.0, min(50.0, (float) $value)) : 0.0;
        }

        return $corners;
    }

    private function safeUrl(mixed $url): ?string
    {
        return SafeUrl::filter($url);
    }

    /**
     * A stored number kept inside [$min, $max]; anything not numeric becomes $default.
     */
    private function clampNumber(mixed $value, int|float $default, int|float $min, int|float $max): int|float
    {
        $number = is_numeric($value) ? $value + 0 : $default;

        return max($min, min($max, $number));
    }

    /**
     * @return array{provider: ?string, embed_url: ?string, thumbnail: ?string}
     */
    private function streamingEmbed(string $url): array
    {
        $embed = VideoEmbed::parse($url);

        return in_array($embed['provider'], ['youtube', 'vimeo'], true)
            ? $embed
            : ['provider' => null, 'embed_url' => null, 'thumbnail' => null];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function mapsEmbedUrl(array $config): ?string
    {
        if (! is_numeric($config['latitude'] ?? null) || ! is_numeric($config['longitude'] ?? null)) {
            return null;
        }

        return sprintf('https://www.google.com/maps?q=%F,%F&z=15&output=embed', (float) $config['latitude'], (float) $config['longitude']);
    }

    /**
     * Events with their icon, a readable time ("08.00 – 14.00 WIB", or "08.00 WIB – Until finished"), the end as the
     * designs print it ("end_label": the end time, "Until finished", or null) and safe links. "shared_place" holds the
     * venue when every event (two or more) takes place at the same one, so a list can show it once.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function events(array $config, string $timezone): array
    {
        $events = $this->mapList($config['events'] ?? [], fn (array $event): array => [
            ...$event,
            'icon_class' => $this->eventIcon($event),
            'icon_chosen' => isset(config('invitation.event_icons')[$event['icon'] ?? '']),
            'end_label' => ! empty($event['until_finished']) ? __('Until finished') : (filled($event['end_time'] ?? null) ? $event['end_time'] : null),
            'time_label' => $this->timeLabel($event['start_time'] ?? null, ! empty($event['until_finished']) ? null : ($event['end_time'] ?? null), $timezone, ! empty($event['until_finished'])),
            'maps_url' => $this->safeUrl($event['maps_url'] ?? null),
            'date_label' => $this->dateLabel($event['date'] ?? null),
            'calendar_url' => ! empty($event['add_to_calendar']) ? $this->calendarUrl($event, $timezone) : null,
        ]);

        $places = collect($events)->map(fn (array $event): array => [
            'venue' => trim((string) ($event['venue'] ?? '')),
            'address' => trim((string) ($event['address'] ?? '')),
            'maps_url' => $event['maps_url'],
        ])->unique(fn (array $place): string => (string) json_encode($place));

        $shared = count($events) > 1 && $places->count() === 1 && ($places->first()['venue'] !== '' || $places->first()['address'] !== '');

        return [...$config, 'events' => $events, 'shared_place' => $shared ? $places->first() : null];
    }

    /**
     * The chosen icon, or one picked from the title: a ring for the ceremony, glasses for the reception.
     *
     * @param  array<string, mixed>  $event
     */
    private function eventIcon(array $event): string
    {
        $icons = config('invitation.event_icons');

        if (isset($icons[$event['icon'] ?? ''])) {
            return $icons[$event['icon']];
        }

        $title = mb_strtolower((string) ($event['title'] ?? ''));

        return match (true) {
            Str::contains($title, ['akad', 'nikah', 'pemberkatan', 'matrimon', 'ceremony', 'holy']) => $icons['ring'],
            Str::contains($title, ['resepsi', 'reception', 'pesta', 'party', 'ngunduh']) => $icons['glasses'],
            default => $icons['calendar'],
        };
    }

    /**
     * "08.00 – 14.00 WIB": times as written in the invitation's language, with the Indonesian zone name.
     */
    private function timeLabel(mixed $start, mixed $end, string $timezone, bool $untilFinished = false): ?string
    {
        if (! is_string($start) || $start === '') {
            return null;
        }

        $format = fn (string $time): string => app()->getLocale() === 'id' ? str_replace(':', '.', $time) : $time;
        $zone = ['Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'][$timezone] ?? $timezone;

        if ($untilFinished) {
            return $format($start).' '.$zone.' – '.__('Until finished');
        }

        return $format($start).(is_string($end) && $end !== '' ? ' – '.$format($end) : '').' '.$zone;
    }

    private function dateLabel(mixed $date): ?string
    {
        if (! is_string($date) || $date === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($date)->translatedFormat('l, d F Y');
        } catch (Throwable) {
            return null;
        }
    }

    private function whatsAppNumber(mixed $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        return Str::startsWith($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<string, mixed>
     */
    private function firstConfig(array $sections, string $type): array
    {
        return collect($sections)->firstWhere('type', $type)['config'] ?? [];
    }

    /**
     * The moment every countdown of the page counts to (the timer, its calendar, a design's cover countdown), in the
     * invitation timezone: the event the countdown section names ("target_event", its place in the Events list), or
     * the earliest dated event when it names none, or the one it names has no usable date.
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    private function countdownTarget(array $sections, string $timezone): ?CarbonImmutable
    {
        $moments = collect($this->firstConfig($sections, 'event')['events'] ?? [])
            ->map(function (mixed $event) use ($timezone): ?CarbonImmutable {
                if (! is_array($event) || empty($event['date'])) {
                    return null;
                }

                try {
                    return CarbonImmutable::parse(trim($event['date'].' '.($event['start_time'] ?? '00:00')), $timezone);
                } catch (Throwable) {
                    return null;
                }
            });

        $chosen = $this->firstConfig($sections, 'countdown')['target_event'] ?? 'earliest';

        if (is_numeric($chosen) && ($moment = $moments->get((int) $chosen - 1)) !== null) {
            return $moment;
        }

        return $moments->filter()->sort()->first();
    }
}
