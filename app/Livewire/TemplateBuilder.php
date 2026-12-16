<?php

namespace App\Livewire;

use App\Enums\IllustrationCategory;
use App\Livewire\Concerns\Notifies;
use App\Models\Illustration;
use App\Models\InvitationTemplate;
use App\Models\MusicTrack;
use App\Services\FontRegistry;
use App\Services\Invitation\DecorationResolver;
use App\Services\Invitation\DesignRegistry;
use App\Services\Invitation\NavigationMenu;
use App\Services\Invitation\Ornaments;
use App\Services\Invitation\SectionAnimations;
use App\Services\Invitation\SectionColors;
use App\Services\Invitation\SectionFonts;
use App\Services\Invitation\SectionRegistry;
use App\Services\Invitation\TemplateSync;
use App\Services\Invitation\ThemeResolver;
use App\Services\MusicService;
use App\Services\Template\TemplateDraft;
use App\Services\Template\TemplateSchema;
use App\Services\Template\TemplateService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Admin template builder (rules.md section 51): section structure, layouts, backgrounds,
 * theme, default and sample content, default music, with a live preview of the unsaved draft.
 * Changes stay in a TemplateDraft until the admin saves them.
 */
class TemplateBuilder extends Component
{
    use Notifies;

    /** Decoration keys the preview applies in place (body data-inv-* attributes); the rest reload it. */
    private const LIVE_DECORATIONS = ['divider', 'divider_size', 'texture', 'heading_ornament_size', 'heading_scale', 'text_scale', 'opening', 'crayon'];

    #[Locked]
    public string $templateUlid = '';

    /**
     * Ordered sections. "key" only identifies an item inside the builder; it is never stored.
     *
     * @var array<int, array{key: string, type: string, variant: string, background: string, fonts: array<string, string>, colors: array<string, string>, ornaments: array<int, array<string, mixed>>, desktop_ornaments: array<int, array<string, mixed>>}>
     */
    #[Locked]
    public array $sections = [];

    #[Locked]
    public ?string $selected = null;

    public string $panel = 'section';

    public string $content = 'default_configuration';

    /** @var array<string, string> */
    public array $theme = [];

    public ?string $preset = null;

    #[Locked]
    public string $design = DesignRegistry::DEFAULT;

    /** @var array<string, mixed> Resolved decoration; changed through setDecoration() and the menu methods only. */
    #[Locked]
    public array $decoration = [];

    public bool $ornamentPicker = false;

    /** Library picker for the image under section headings (decoration "heading_ornament" = image). */
    public bool $headingOrnamentPicker = false;

    /** Library picker for the divider image (decoration "divider" = image). */
    public bool $dividerPicker = false;

    public bool $cardFramePicker = false;

    /** Which ornament list of the selected section is edited: "ornaments", or the cover's "desktop_ornaments". */
    public string $ornamentTarget = 'ornaments';

    public bool $hasChanges = false;

    /** @var array{track: ?string, start_at: int, clip: int, loop: bool} Default music; the song changes through chooseMusic() only. */
    public array $music = [];

    public function mount(InvitationTemplate $template): void
    {
        Gate::authorize('templates.manage');

        $this->templateUlid = $template->ulid;
        $this->loadDraft();
    }

    public function select(string $key): void
    {
        $index = $this->sectionIndex($key);
        $this->selected = $key;
        $this->panel = 'section';
        $this->ornamentTarget = 'ornaments';

        // The preview scrolls to the section (preview sections are anchored by position).
        $this->dispatch('builder-section-selected', anchor: 'preview-'.$index);
    }

    public function addSection(string $type, SectionRegistry $registry): void
    {
        if (! $registry->has($type)) {
            return;
        }

        $key = $this->newKey();
        $this->sections[] = ['key' => $key, 'type' => $type, 'variant' => $registry->resolveVariant($type, null), 'background' => 'default', 'height' => 'auto', 'heading_size' => 'default', 'heading_align' => 'default', 'divider' => 'default', 'text_size' => 'default', 'fonts' => [], 'colors' => [], 'animations' => [], 'ornaments' => [], 'desktop_ornaments' => []];
        $this->selected = $key;
        $this->panel = 'section';
        $this->persistSections();
    }

    public function duplicateSection(string $key): void
    {
        $index = $this->sectionIndex($key);
        $copy = [...$this->sections[$index], 'key' => $this->newKey()];

        array_splice($this->sections, $index + 1, 0, [$copy]);
        $this->selected = $copy['key'];
        $this->persistSections();
    }

    public function removeSection(string $key): void
    {
        if (count($this->sections) <= 1) {
            $this->notify('warning', __('A template needs at least one section.'));

            return;
        }

        $index = $this->sectionIndex($key);
        array_splice($this->sections, $index, 1);

        if ($this->selected === $key) {
            $this->selected = $this->sections[max(0, $index - 1)]['key'];
        }

        $this->persistSections();
    }

    /**
     * wire:sort handler: receives the dragged item key and its new zero-based position.
     */
    public function reorder(string $key, int $position): void
    {
        $moved = array_splice($this->sections, $this->sectionIndex($key), 1);
        array_splice($this->sections, max(0, min($position, count($this->sections))), 0, $moved);

        $this->persistSections();
    }

    public function setVariant(string $key, string $variant, SectionRegistry $registry): void
    {
        $index = $this->sectionIndex($key);

        if (in_array($variant, $registry->variants($this->sections[$index]['type']), true)) {
            $this->sections[$index]['variant'] = $variant;
            $this->persistSections();
        }
    }

    public function setBackground(string $key, string $background): void
    {
        $index = $this->sectionIndex($key);

        if (in_array($background, TemplateSchema::BACKGROUNDS, true)) {
            $this->sections[$index]['background'] = $background;
            $this->persistSections();
        }
    }

    public function setHeight(string $key, string $height): void
    {
        $index = $this->sectionIndex($key);

        if (in_array($height, TemplateSchema::HEIGHTS, true)) {
            $this->sections[$index]['height'] = $height;
            $this->persistSections();
        }
    }

    /**
     * Heading or text size of one section, relative to the theme's ($which: heading_size | text_size).
     */
    public function setFontSize(string $key, string $which, string $size): void
    {
        $index = $this->sectionIndex($key);

        if (in_array($which, ['heading_size', 'text_size'], true) && in_array($size, TemplateSchema::FONT_SIZES, true)) {
            $this->sections[$index][$which] = $size;
            // Same classes as invitation.partials.section: inv-heading-size--{size} / inv-text-size--{size}.
            $this->persistSections(fn (): array => [
                'kind' => 'section-class',
                'owner' => 'preview-'.$index,
                'prefix' => $which === 'heading_size' ? 'inv-heading-size--' : 'inv-text-size--',
                'value' => $size === 'default' ? null : $size,
            ]);
        }
    }

    /**
     * Alignment of one section's title; "default" keeps the design's own.
     */
    public function setHeadingAlign(string $key, string $align): void
    {
        $index = $this->sectionIndex($key);

        if (in_array($align, TemplateSchema::HEADING_ALIGNS, true)) {
            $this->sections[$index]['heading_align'] = $align;
            $this->persistSections(fn (): array => [
                'kind' => 'section-class',
                'owner' => 'preview-'.$index,
                'prefix' => 'inv-heading-align--',
                'value' => $align === 'default' ? null : $align,
            ]);
        }
    }

    /**
     * Whether one section shows the theme's dividers ("default") or none of them ("none").
     */
    public function setSectionDivider(string $key, string $divider): void
    {
        $index = $this->sectionIndex($key);

        if (in_array($divider, TemplateSchema::DIVIDERS, true)) {
            $this->sections[$index]['divider'] = $divider;
            $this->persistSections(fn (): array => [
                'kind' => 'section-class',
                'owner' => 'preview-'.$index,
                'prefix' => 'inv-section-divider--',
                'value' => $divider === 'default' ? null : $divider,
            ]);
        }
    }

    /**
     * Entrance of one element of a section ($which: effect | delay | pattern, see SectionAnimations). The preview reloads,
     * so the new entrance plays.
     */
    public function setAnimation(string $key, string $target, string $which, string $value, SectionAnimations $sectionAnimations): void
    {
        $index = $this->sectionIndex($key);
        $type = $this->sections[$index]['type'];

        if (! array_key_exists($target, $sectionAnimations->targets($type)) || ! in_array($which, ['effect', 'delay', 'pattern'], true)) {
            return;
        }

        $animations = $this->sections[$index]['animations'] ?? [];
        $animation = $animations[$target] ?? ['effect' => 'default', 'delay' => 0];

        if ($which === 'effect' && in_array($value, SectionAnimations::EFFECTS, true)) {
            $animation['effect'] = $value;
        } elseif ($which === 'delay' && is_numeric($value)) {
            $animation['delay'] = (int) $value;
        } elseif ($which === 'pattern' && in_array($value, SectionAnimations::PATTERNS, true)) {
            $animation['pattern'] = $value;
        } else {
            return;
        }

        $this->sections[$index]['animations'] = $sectionAnimations->clean($type, [...$animations, $target => $animation]);
        $this->persistSections();
    }

    /**
     * Back to the design's block animation for the whole section.
     */
    public function resetAnimations(string $key): void
    {
        $index = $this->sectionIndex($key);
        $this->sections[$index]['animations'] = [];
        $this->persistSections();
    }

    /**
     * A section's own font or weight ($which: font_heading | font_body | heading_weight | body_weight).
     * "default" goes back to the theme's. The preview reloads, so a newly chosen font gets loaded.
     */
    public function setSectionFont(string $key, string $which, string $value, SectionFonts $sectionFonts): void
    {
        $index = $this->sectionIndex($key);

        if (! in_array($which, [...SectionFonts::FONTS, ...SectionFonts::WEIGHTS], true)) {
            return;
        }

        $fonts = $this->sections[$index]['fonts'] ?? [];

        if ($value === 'default') {
            unset($fonts[$which]);
        } elseif ($sectionFonts->isValid($which, $value)) {
            $fonts[$which] = $value;
        } else {
            return;
        }

        $this->sections[$index]['fonts'] = $fonts;
        $this->persistSections();
    }

    /**
     * A section's own heading or text color ($which: heading | text), "#rrggbb"; "default" goes back to the theme's.
     */
    public function setSectionColor(string $key, string $which, string $value, SectionColors $sectionColors): void
    {
        $index = $this->sectionIndex($key);
        $colors = $this->sections[$index]['colors'] ?? [];

        if ($value === 'default' && in_array($which, SectionColors::KEYS, true)) {
            unset($colors[$which]);
        } elseif ($sectionColors->isValid($which, $value)) {
            $colors[$which] = strtolower($value);
        } else {
            return;
        }

        $this->sections[$index]['colors'] = $colors;
        $this->persistSections();
    }

    public function updatedContent(string $content): void
    {
        if (! in_array($content, TemplateSectionContent::GROUPS, true)) {
            $this->content = 'default_configuration';
        }

        $this->dispatch('template-preview-refresh');
    }

    public function updatedTheme(ThemeResolver $themes): void
    {
        $this->validate($themes->rules());
        $this->persistTheme();
    }

    public function applyPreset(string $preset, ThemeResolver $themes): void
    {
        if (! isset($themes->presets()[$preset])) {
            return;
        }

        $this->preset = $preset;
        $this->theme = $themes->resolve(['preset' => $preset]);
        $this->persistTheme();
    }

    public function setDesign(string $design, DesignRegistry $designs): void
    {
        if (! $designs->has($design)) {
            return;
        }

        $this->design = $design;
        $this->persist(fn (array $definition): array => [...$definition, 'design' => $design]);
    }

    /**
     * Change one decoration value, e.g. the entrance animation or its speed.
     */
    public function setDecoration(string $key, string $value, DecorationResolver $decorations): void
    {
        // Library images are only picked from the library (chooseHeadingOrnamentImage, chooseDividerImage, chooseCardFrame).
        if (! $decorations->isValid($key, $value) || in_array($key, DecorationResolver::IMAGE_KEYS, true)
            || (in_array($key, ['heading_ornament', 'divider', 'card_frame'], true) && $value === 'image')) {
            return;
        }

        $this->decoration[$key] = $value;
        $this->persist(
            fn (array $definition): array => [...$definition, 'decoration' => [...($definition['decoration'] ?? []), $key => $value]],
            // These are read by invitation.css from body data attributes (layouts.invitation), so they change in place.
            in_array($key, self::LIVE_DECORATIONS, true)
                ? fn (): array => ['kind' => 'attributes', 'attributes' => ['data-inv-'.str_replace('_', '-', $key) => $value]]
                : null,
        );
    }

    /**
     * Start editing the floating menu from the entries picked automatically, so the list matches what guests see.
     */
    public function customizeNav(NavigationMenu $navigation): void
    {
        $entries = $navigation->entries([...$this->decoration, 'nav_items' => []], $this->design, $this->sectionTypes());

        $this->persistNavItems($entries !== [] ? $entries : array_map(
            fn (string $type): array => ['type' => $type, 'label' => '', 'icon' => $navigation->defaultIcon($type)],
            array_slice($this->sectionTypes(), 0, 2),
        ));
    }

    /**
     * Add an entry for the first section type the menu does not list yet.
     */
    public function addNavItem(NavigationMenu $navigation): void
    {
        $items = $this->decoration['nav_items'];
        $type = collect($this->sectionTypes())->first(fn (string $type): bool => ! in_array($type, array_column($items, 'type'), true));

        if ($type === null || count($items) >= config('invitation.navigation.max_items')) {
            return;
        }

        $this->persistNavItems([...$items, ['type' => $type, 'label' => '', 'icon' => $navigation->defaultIcon($type)]]);
    }

    /**
     * Change an entry's section ("type"), its label or its icon. A section is listed once; an icon still on the
     * old section's default follows the new section.
     */
    public function updateNavItem(int $index, string $field, string $value, NavigationMenu $navigation): void
    {
        $items = $this->decoration['nav_items'];

        if (! isset($items[$index]) || ! in_array($field, ['type', 'label', 'icon'], true)) {
            return;
        }

        if ($field === 'type') {
            if (! in_array($value, $this->sectionTypes(), true) || collect($items)->except($index)->contains('type', $value)) {
                return;
            }

            if ($items[$index]['icon'] === $navigation->defaultIcon($items[$index]['type'])) {
                $items[$index]['icon'] = $navigation->defaultIcon($value);
            }
        }

        if ($field === 'icon' && ! isset(config('invitation.navigation.icons')[$value])) {
            return;
        }

        $items[$index][$field] = $value;
        $this->persistNavItems($items);
    }

    public function moveNavItem(int $index, int $direction): void
    {
        $items = $this->decoration['nav_items'];
        $target = $index + ($direction < 0 ? -1 : 1);

        if (! isset($items[$index], $items[$target])) {
            return;
        }

        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
        $this->persistNavItems($items);
    }

    /**
     * Remove an entry. Without entries the menu is picked automatically again.
     */
    public function removeNavItem(int $index): void
    {
        $items = $this->decoration['nav_items'];

        if (! isset($items[$index])) {
            return;
        }

        unset($items[$index]);
        $this->persistNavItems(array_values($items));
    }

    public function resetNavItems(): void
    {
        $this->persistNavItems([]);
    }

    /**
     * Use a library ornament under every section heading. Only active "ornament" illustrations,
     * stored by ULID, so no arbitrary image URL ends up on invitations.
     */
    public function chooseHeadingOrnamentImage(string $illustrationUlid): void
    {
        $illustration = Illustration::query()->active()->where('category', IllustrationCategory::Ornament)->where('ulid', $illustrationUlid)->firstOrFail();

        $this->decoration = [...$this->decoration, 'heading_ornament' => 'image', 'heading_ornament_image' => $illustration->ulid];
        $this->headingOrnamentPicker = false;
        $this->persist(fn (array $definition): array => [...$definition, 'decoration' => [
            ...($definition['decoration'] ?? []),
            'heading_ornament' => 'image',
            'heading_ornament_image' => $illustration->ulid,
        ]]);
    }

    /**
     * Use a library ornament as the divider, in every design. Same rules as the heading ornament:
     * active "ornament" illustrations only, stored by ULID.
     */
    public function chooseDividerImage(string $illustrationUlid): void
    {
        $illustration = Illustration::query()->active()->where('category', IllustrationCategory::Ornament)->where('ulid', $illustrationUlid)->firstOrFail();

        $this->decoration = [...$this->decoration, 'divider' => 'image', 'divider_image' => $illustration->ulid];
        $this->dividerPicker = false;
        $this->persist(fn (array $definition): array => [...$definition, 'decoration' => [
            ...($definition['decoration'] ?? []),
            'divider' => 'image',
            'divider_image' => $illustration->ulid,
        ]]);
    }

    /**
     * The frame every card stands on in the card layout. Only active "card" illustrations, stored by ULID.
     */
    public function chooseCardFrame(string $illustrationUlid): void
    {
        $illustration = Illustration::query()->active()->where('category', IllustrationCategory::Card)->where('ulid', $illustrationUlid)->firstOrFail();

        $this->decoration = [...$this->decoration, 'card_frame' => 'image', 'card_frame_image' => $illustration->ulid];
        $this->cardFramePicker = false;
        $this->persist(fn (array $definition): array => [...$definition, 'decoration' => [
            ...($definition['decoration'] ?? []),
            'card_frame' => 'image',
            'card_frame_image' => $illustration->ulid,
        ]]);
    }

    /**
     * Add a library ornament to the selected section. Only active illustrations of the "ornament"
     * category can be used, so no arbitrary image URL ends up on invitations.
     */
    public function addOrnament(string $illustrationUlid): void
    {
        $index = $this->selectedIndex();
        $ornaments = $this->sections[$index][$this->ornamentList()] ?? [];

        if (count($ornaments) >= config('invitation.ornament_options.max_per_section')) {
            $this->notify('warning', __('A section can have up to :max ornaments.', ['max' => config('invitation.ornament_options.max_per_section')]));

            return;
        }

        $illustration = Illustration::query()->active()->where('category', IllustrationCategory::Ornament)->where('ulid', $illustrationUlid)->firstOrFail();

        // Alternate sides, so a mirrored pair (left + right) is two clicks away.
        $right = count($ornaments) % 2 === 1;
        $ornaments[] = [
            ...config('invitation.ornament_options.defaults'),
            'image' => $illustration->url(),
            'x' => $right ? 100 : 0,
            'anchor' => $right ? 'bottom-right' : 'bottom-left',
            'flip' => $right,
        ];

        $this->ornamentPicker = false;
        $this->setOrnaments($index, $ornaments);
    }

    /**
     * Change one property of an ornament of the selected section; values are cleaned by Ornaments.
     */
    public function updateOrnament(int $ornament, string $key, string $value): void
    {
        $index = $this->selectedIndex();
        $ornaments = $this->sections[$index][$this->ornamentList()] ?? [];
        $editable = ['x', 'y', 'width', 'anchor', 'flip', 'flip_y', 'rotate', 'layer', 'enter', 'duration', 'delay', 'motion', 'opacity', 'depth'];

        if (! isset($ornaments[$ornament]) || ! in_array($key, $editable, true)) {
            return;
        }

        $ornaments[$ornament][$key] = in_array($key, ['flip', 'flip_y'], true) ? $value === '1' : $value;
        // A new layer or depth moves the ornament into another container, which needs a fresh render.
        $this->setOrnaments($index, $ornaments, in_array($key, ['layer', 'depth'], true) ? null : $ornament);
    }

    /**
     * Position and width of an ornament dragged or resized in the preview, stored in one step.
     */
    public function placeOrnament(int $ornament, float $x, float $y, float $width): void
    {
        $index = $this->selectedIndex();
        $ornaments = $this->sections[$index][$this->ornamentList()] ?? [];

        if (! isset($ornaments[$ornament])) {
            return;
        }

        $ornaments[$ornament] = [...$ornaments[$ornament], 'x' => $x, 'y' => $y, 'width' => $width];
        $this->setOrnaments($index, $ornaments, $ornament);
    }

    public function duplicateOrnament(int $ornament): void
    {
        $index = $this->selectedIndex();
        $ornaments = $this->sections[$index][$this->ornamentList()] ?? [];

        if (isset($ornaments[$ornament]) && count($ornaments) < config('invitation.ornament_options.max_per_section')) {
            array_splice($ornaments, $ornament + 1, 0, [$ornaments[$ornament]]);
            $this->setOrnaments($index, $ornaments);
        }
    }

    /**
     * Later ornaments are drawn on top; moving changes the stacking order.
     */
    public function moveOrnament(int $ornament, int $direction): void
    {
        $index = $this->selectedIndex();
        $ornaments = $this->sections[$index][$this->ornamentList()] ?? [];
        $target = $ornament + ($direction < 0 ? -1 : 1);

        if (isset($ornaments[$ornament], $ornaments[$target])) {
            [$ornaments[$ornament], $ornaments[$target]] = [$ornaments[$target], $ornaments[$ornament]];
            $this->setOrnaments($index, $ornaments);
        }
    }

    public function removeOrnament(int $ornament): void
    {
        $index = $this->selectedIndex();
        $ornaments = $this->sections[$index][$this->ornamentList()] ?? [];

        if (isset($ornaments[$ornament])) {
            array_splice($ornaments, $ornament, 1);
            $this->setOrnaments($index, $ornaments);
        }
    }

    /**
     * Replace the selected section's ornaments with a copy of another section's.
     */
    public function copyOrnamentsFrom(string $key): void
    {
        $source = $this->sectionIndex($key);
        $this->setOrnaments($this->selectedIndex(), $this->sections[$source][$this->ornamentList()] ?? []);
    }

    /**
     * Default music: played on the template preview and given to new invitations
     * (unless the owner's plan does not include the song).
     */
    public function chooseMusic(string $trackUlid): void
    {
        $track = MusicTrack::query()->active()->where('ulid', $trackUlid)->firstOrFail();

        $this->persistMusic([...$this->storedMusic(), 'track' => $track->ulid]);
    }

    /**
     * The part of the default song that plays, from the music panel's timeline (0 = to the end).
     */
    public function setMusicClip(int $startAt, int $clip): void
    {
        $stored = $this->storedMusic();

        if ($stored !== []) {
            $this->persistMusic(app(MusicService::class)->normalizeTemplateMusic([...$stored, 'start_at' => $startAt, 'clip' => $clip]));
        }
    }

    public function removeMusic(): void
    {
        $this->persistMusic([]);
    }

    /**
     * Only the start time and repeat switch are bound to inputs.
     */
    public function updatedMusic(): void
    {
        $stored = $this->storedMusic();

        if ($stored === []) {
            $this->music = $this->musicState([]);

            return;
        }

        $this->persistMusic([...$stored, 'start_at' => (int) ($this->music['start_at'] ?? 0), 'loop' => (bool) ($this->music['loop'] ?? true)]);
    }

    /**
     * $patched: the preview was already updated in place (TemplateSectionContent cover title).
     */
    #[On('template-draft-updated')]
    public function draftUpdated(bool $patched = false): void
    {
        $this->hasChanges = true;
    }

    public function save(TemplateService $templates, TemplateDraft $draft): void
    {
        Gate::authorize('templates.manage');

        $template = $this->template();
        $templates->updateDefinition($template, $draft->definition($template, Auth::user()), Auth::user());
        $draft->discard($template, Auth::user());

        $this->hasChanges = false;
        $this->notify('success', $template->isPublished()
            ? __('Template saved. New invitations use this version; existing ones change when you apply it to client invitations.')
            : __('Template saved.'));
        $this->dispatch('template-preview-refresh');
    }

    /**
     * Carry the saved template's look over to the invitations made from it (TemplateSync); never unsaved changes.
     */
    public function applyToInvitations(TemplateSync $sync): void
    {
        Gate::authorize('templates.manage');

        if ($this->hasChanges) {
            $this->notify('error', __('Save the template first: only saved changes go to client invitations.'));

            return;
        }

        $count = $sync->apply($this->template(), Auth::user());

        $this->notify('success', trans_choice('Applied to :count client invitation.|Applied to :count client invitations.', $count, ['count' => $count]));
    }

    public function discard(TemplateDraft $draft): void
    {
        Gate::authorize('templates.manage');

        $draft->discard($this->template(), Auth::user());
        $this->loadDraft();

        $this->notify('info', __('Unsaved changes discarded.'));
        $this->dispatch('template-preview-refresh');
    }

    public function render(SectionRegistry $registry, ThemeResolver $themes): View
    {
        $template = $this->template();
        $selected = $this->selected !== null ? collect($this->sections)->firstWhere('key', $this->selected) : null;

        return view('livewire.template-builder', [
            'template' => $template,
            'registry' => $registry,
            'selectedSection' => $selected,
            'sharedCount' => $selected ? collect($this->sections)->where('type', $selected['type'])->count() : 0,
            'addableTypes' => collect($registry->types())->mapWithKeys(fn (string $type): array => [$type => $registry->label($type)]),
            'backgrounds' => ['default' => 'Continue previous', 'plain' => 'Plain', 'muted' => 'Muted', 'primary' => 'Primary'],
            'heights' => ['auto' => 'Fit content', 'screen-top' => 'Screen height, content at the top', 'screen-center' => 'Screen height, content in the middle', 'screen-bottom' => 'Screen height, content at the bottom'],
            'previewUrl' => route('admin.templates.builder.preview', $template),
            'invitationCount' => app(TemplateSync::class)->count($template),
            'presets' => array_keys($themes->presets()),
            'fontsByCategory' => app(FontRegistry::class)->forPicker([$this->theme['font_heading'] ?? '', $this->theme['font_body'] ?? '', ...array_values(array_intersect_key($selected['fonts'] ?? [], array_flip(SectionFonts::FONTS)))]),
            'sectionFontWeights' => $selected ? $this->sectionWeights($selected['fonts'] ?? []) : [],
            // Contrast of the section's own colors against its background color (photos are not measured).
            'sectionColorContrast' => $selected ? app(SectionColors::class)->contrast(
                $selected['colors'] ?? [],
                app(SectionColors::class)->background($this->theme, $selected['background'] ?? 'default'),
            ) : [],
            'fontWeights' => app(FontRegistry::class)->themeWeights($this->theme),
            'themeOptions' => config('invitation.theme_options'),
            'designs' => app(DesignRegistry::class)->all(),
            'animations' => [
                'none' => ['None', 'fa-solid fa-ban'],
                'fade' => ['Fade', 'fa-solid fa-circle-half-stroke'],
                'fade-up' => ['Fade up', 'fa-solid fa-arrow-up'],
                'zoom' => ['Zoom', 'fa-solid fa-magnifying-glass-plus'],
                'slide' => ['Slide in', 'fa-solid fa-right-left'],
                'reveal' => ['Reveal', 'fa-solid fa-eye'],
                'card3d' => ['3D card', 'fa-regular fa-id-card'],
            ],
            'animationSpeeds' => ['slow' => 'Slow', 'normal' => 'Normal', 'fast' => 'Fast'],
            'scrollDirections' => ['vertical' => ['Up and down', 'fa-solid fa-arrows-up-down'], 'horizontal' => ['Sideways', 'fa-solid fa-arrows-left-right']],
            'depthMotions' => [
                'none' => ['Off', 'fa-solid fa-ban'],
                'scroll' => ['On scroll', 'fa-solid fa-arrows-up-down'],
                'tilt' => ['On tilt', 'fa-solid fa-mobile-screen'],
                'both' => ['Scroll and tilt', 'fa-solid fa-layer-group'],
            ],
            'depthStrengths' => ['subtle' => 'Subtle', 'normal' => 'Normal', 'strong' => 'Strong'],
            'openings' => [
                'none' => ['None', 'fa-solid fa-ban'],
                'doors' => ['Doors', 'fa-solid fa-door-open'],
                'flip' => ['Card turn', 'fa-solid fa-book-open'],
                'envelope' => ['Envelope', 'fa-regular fa-envelope-open'],
            ],
            'ornamentIllustrations' => $this->ornamentPicker
                ? Illustration::query()->active()->where('category', IllustrationCategory::Ornament)->ordered()->get()
                : collect(),
            'ornamentAnchors' => ['top-left' => 'Top left', 'top' => 'Top', 'top-right' => 'Top right', 'left' => 'Left', 'center' => 'Center', 'right' => 'Right', 'bottom-left' => 'Bottom left', 'bottom' => 'Bottom', 'bottom-right' => 'Bottom right'],
            'ornamentEnters' => [
                'none' => 'No entrance', 'fade' => 'Fade', 'fade-up' => 'Fade up', 'fade-down' => 'Fade down', 'fade-left' => 'Fade from the right', 'fade-right' => 'Fade from the left',
                'zoom-in' => 'Zoom in', 'zoom-in-up' => 'Zoom in, rising', 'zoom-in-left' => 'Zoom in from the right', 'zoom-in-right' => 'Zoom in from the left', 'zoom-out' => 'Zoom out',
            ],
            'ornamentMotions' => ['none' => 'Still', 'sway' => 'Sway', 'float' => 'Float', 'glow' => 'Pulse', 'shimmer' => 'Shimmer sweep'],
            'ornamentList' => $this->ornamentList(),
            // Preview anchor of the section whose ornaments can be dragged in the preview (Section panel only).
            'ornamentOwner' => $this->panel === 'section' && $this->selected !== null ? 'preview-'.$this->sectionIndex($this->selected) : '',
            'hasDesktopPanel' => $this->hasDesktopPanel(),
            'hasDesktopLayouts' => app(DesignRegistry::class)->hasDesktopLayouts($this->design),
            'musicTracks' => $this->panel === 'music' ? app(MusicService::class)->library() : collect(),
            'selectedTrack' => $this->music['track'] ? MusicTrack::query()->where('ulid', $this->music['track'])->first() : null,
            'maxStartAt' => (int) config('invitation.music.max_start_at'),
            'clipLengths' => config('invitation.music.clip_lengths'),
            // Label and a small text sample of each decoration choice.
            // Designs with their own page draw their own divider marks: there "line" means the design's own,
            // and the classic-only styles (dots, flourish) are not offered.
            'dividers' => app(DesignRegistry::class)->hasDesktopLayouts($this->design)
                ? ['line' => ['Line', '─────'], 'dots' => ['Dots', '• • •'], 'flourish' => ['Flourish', '~◆~'], 'none' => ['None', '∅']]
                : ['line' => ['Design default', '◆'], 'none' => ['None', '∅']],
            'dividerImage' => app(DecorationResolver::class)->dividerUrl($this->decoration),
            'dividerIllustrations' => $this->dividerPicker
                ? Illustration::query()->active()->where('category', IllustrationCategory::Ornament)->ordered()->get()
                : collect(),
            'cardFrameImage' => app(DecorationResolver::class)->forPage($this->decoration)['card_frame_url'] ?: null,
            'cardFrameIllustrations' => $this->cardFramePicker
                ? Illustration::query()->active()->where('category', IllustrationCategory::Card)->ordered()->get()
                : collect(),
            'hasCardLayout' => app(DesignRegistry::class)->hasDesktopLayouts($this->design),
            'textures' => ['none' => 'None', 'paper' => 'Paper', 'linen' => 'Linen', 'grain' => 'Grain'],
            'headingOrnaments' => ['design' => 'Design default', 'none' => 'None', 'sprig' => 'Sprig', 'heart' => 'Heart', 'diamond' => 'Diamond', 'flower' => 'Flower', 'dots' => 'Dots', 'line' => 'Line'],
            'headingOrnamentSizes' => ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'],
            'fontScales' => ['small' => 'Small', 'normal' => 'Normal', 'large' => 'Large', 'xlarge' => 'Extra large'],
            'sectionFontSizes' => ['default' => 'Follow the theme', 'smaller' => 'Smaller', 'larger' => 'Larger', 'largest' => 'Much larger'],
            'headingOrnamentImage' => ($this->decoration['heading_ornament'] ?? null) === 'image'
                ? app(DecorationResolver::class)->headingOrnamentUrl($this->decoration)
                : null,
            'headingOrnamentIllustrations' => $this->headingOrnamentPicker
                ? Illustration::query()->active()->where('category', IllustrationCategory::Ornament)->ordered()->get()
                : collect(),
            // Floating section menu (Theme tab, "Motion & navigation").
            'navShown' => app(NavigationMenu::class)->isShown($this->decoration, $this->design),
            'navEntries' => app(NavigationMenu::class)->entries($this->decoration, $this->design, $this->sectionTypes()),
            'navTypes' => collect($this->sectionTypes())->mapWithKeys(fn (string $type): array => [$type => __($registry->label($type))])->all(),
            'navIcons' => config('invitation.navigation.icons'),
            'navMax' => (int) config('invitation.navigation.max_items'),
            'desktopLayouts' => [
                'column' => ['Centered column', 'The invitation stays phone-sized in the middle, on a blurred cover photo.', 'fa-solid fa-mobile-screen'],
                'split' => ['Side panel', 'A cover panel with its own text and ornaments beside the invitation.', 'fa-solid fa-table-columns'],
                'full' => ['Full width', 'Sections stretch across the whole screen.', 'fa-solid fa-display'],
            ],
        ]);
    }

    private function loadDraft(): void
    {
        $template = $this->template();
        $draft = app(TemplateDraft::class);
        $definition = $draft->definition($template, Auth::user());
        $registry = app(SectionRegistry::class);

        // Upgrades older drafts (e.g. the template-wide ornament set) to the current format.
        try {
            $definition = app(TemplateSchema::class)->validate($definition);
        } catch (ValidationException) {
            // Keep the draft as it is; the next change reports what is wrong.
        }

        $this->sections = collect($template->forceFill($definition)->sectionBlueprint())
            ->filter(fn (array $section): bool => $registry->has($section['type']))
            ->map(fn (array $section): array => [
                'key' => $this->newKey(),
                'type' => $section['type'],
                'variant' => $registry->resolveVariant($section['type'], $section['variant']),
                'background' => $section['background'] ?? 'default',
                'height' => $section['height'] ?? 'auto',
                'heading_size' => $section['heading_size'] ?? 'default',
                'heading_align' => $section['heading_align'] ?? 'default',
                'divider' => in_array($section['divider'] ?? null, TemplateSchema::DIVIDERS, true) ? $section['divider'] : 'default',
                'text_size' => $section['text_size'] ?? 'default',
                'fonts' => app(SectionFonts::class)->clean($section['fonts']),
                'colors' => app(SectionColors::class)->clean($section['colors']),
                'animations' => app(SectionAnimations::class)->clean($section['type'], $section['animations']),
                'ornaments' => app(Ornaments::class)->clean($section['ornaments']),
                'desktop_ornaments' => app(Ornaments::class)->clean($section['desktop_ornaments']),
            ])
            ->values()
            ->all();

        $this->selected = $this->sections[0]['key'] ?? null;
        $this->preset = $definition['theme']['preset'] ?? null;
        $this->design = app(DesignRegistry::class)->resolve($definition['design'] ?? null);
        $this->decoration = app(DecorationResolver::class)->resolve($definition['decoration'] ?? []);
        $this->theme = app(ThemeResolver::class)->resolve($definition['theme'] ?? []);
        $this->music = $this->musicState($definition['music'] ?? []);
        $this->hasChanges = $draft->hasChanges($template, Auth::user());
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function persistNavItems(array $items): void
    {
        $items = app(DecorationResolver::class)->navItems($items);
        $this->decoration['nav_items'] = $items;
        $this->persist(fn (array $definition): array => [...$definition, 'decoration' => [...($definition['decoration'] ?? []), 'nav_items' => $items]]);
    }

    /**
     * The section types of the template, in order, each once.
     *
     * @return array<int, string>
     */
    private function sectionTypes(): array
    {
        return collect($this->sections)->pluck('type')->unique()->values()->all();
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|null  $patch  See persist().
     */
    private function persistSections(?callable $patch = null): void
    {
        $sections = array_map(fn (array $section): array => [
            'type' => $section['type'],
            'variant' => $section['variant'],
            'background' => $section['background'],
            'height' => $section['height'] ?? 'auto',
            'heading_size' => $section['heading_size'] ?? 'default',
            'heading_align' => $section['heading_align'] ?? 'default',
            'divider' => $section['divider'] ?? 'default',
            'text_size' => $section['text_size'] ?? 'default',
            'fonts' => $section['fonts'] ?? [],
            'colors' => $section['colors'] ?? [],
            'animations' => $section['animations'] ?? [],
            'ornaments' => $section['ornaments'] ?? [],
            'desktop_ornaments' => $section['desktop_ornaments'] ?? [],
        ], $this->sections);

        $this->persist(fn (array $definition): array => [...$definition, 'schema' => ['sections' => $sections]], $patch);
    }

    /**
     * @param  array<int, array<string, mixed>>  $ornaments
     * @param  int|null  $restyled  An ornament whose look alone changed: patched in the preview, no reload.
     */
    private function setOrnaments(int $index, array $ornaments, ?int $restyled = null): void
    {
        $this->sections[$index][$this->ornamentList()] = app(Ornaments::class)->clean($ornaments);
        $this->persistSections($restyled === null ? null : fn (): array => $this->ornamentPatch($index, $restyled));
    }

    /**
     * The cover's desktop panel has its own ornaments, for designs with a desktop panel.
     */
    private function ornamentList(): string
    {
        $selected = collect($this->sections)->firstWhere('key', $this->selected);

        return $this->ornamentTarget === 'desktop_ornaments' && ($selected['type'] ?? null) === 'cover' && $this->hasDesktopPanel()
            ? 'desktop_ornaments'
            : 'ornaments';
    }

    private function hasDesktopPanel(): bool
    {
        return in_array('desktop_panel', app(DesignRegistry::class)->features($this->design, $this->decoration), true);
    }

    private function selectedIndex(): int
    {
        abort_if($this->selected === null, 404);

        return $this->sectionIndex($this->selected);
    }

    /**
     * @param  array<string, mixed>  $music
     */
    private function persistMusic(array $music): void
    {
        $this->persist(fn (array $definition): array => [...$definition, 'music' => $music]);
        $this->music = $this->musicState($this->storedMusic());
    }

    /**
     * @return array<string, mixed>
     */
    private function storedMusic(): array
    {
        return app(TemplateDraft::class)->definition($this->template(), Auth::user())['music'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $music
     * @return array{track: ?string, start_at: int, clip: int, loop: bool}
     */
    private function musicState(array $music): array
    {
        return ['track' => $music['track'] ?? null, 'start_at' => (int) ($music['start_at'] ?? 0), 'clip' => (int) ($music['clip'] ?? 0), 'loop' => (bool) ($music['loop'] ?? true)];
    }

    private function persistTheme(): void
    {
        $theme = array_filter(['preset' => $this->preset, ...$this->theme], fn (mixed $value): bool => $value !== null);

        $this->persist(fn (array $definition): array => [...$definition, 'theme' => $theme], $this->themePatch(...));
    }

    /**
     * Store a change in the draft. With $patch, the preview is updated in place from the patch
     * (resources/js/builder-preview.js) instead of reloading; use it only for changes the patch fully covers.
     *
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     * @param  (callable(array<string, mixed>): array<string, mixed>)|null  $patch  Receives the new definition.
     */
    private function persist(callable $change, ?callable $patch = null): void
    {
        Gate::authorize('templates.manage');

        $definition = app(TemplateDraft::class)->update($this->template(), Auth::user(), $change);

        $this->resetValidation();
        $this->hasChanges = true;

        $patch === null
            ? $this->dispatch('template-preview-refresh')
            : $this->dispatch('template-preview-patch', patch: $patch($definition));
    }

    /**
     * Theme colors, fonts and shapes as CSS variables (the same ones the page renders).
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function themePatch(array $definition): array
    {
        $themes = app(ThemeResolver::class);
        $theme = $themes->resolve($definition['theme'] ?? []);

        return [
            'kind' => 'theme',
            'css' => $themes->cssVariables($theme),
            'font' => $themes->fontStylesheetUrl($theme, [
                ...app(DesignRegistry::class)->fonts($this->design),
                ...app(SectionFonts::class)->families($this->sections),
            ]),
            'button' => $theme['button_style'],
            // Body attributes as in layouts.invitation; null removes the attribute (back to the design's weights).
            'attributes' => [
                'data-inv-heading-weight' => $theme['heading_weight'] !== 'default' ? $theme['heading_weight'] : null,
                'data-inv-body-weight' => $theme['body_weight'] !== 'default' ? $theme['body_weight'] : null,
            ],
        ];
    }

    /**
     * One ornament's box, restyled in place.
     *
     * @return array<string, mixed>
     */
    private function ornamentPatch(int $sectionIndex, int $ornament): array
    {
        $ornaments = app(Ornaments::class);
        $list = $this->sections[$sectionIndex][$this->ornamentList()];

        return [
            'kind' => 'ornament',
            'owner' => 'preview-'.$sectionIndex,
            'list' => $this->ornamentList(),
            'index' => $ornament,
            'style' => $ornaments->style($list[$ornament], $ornaments->phase($list, $ornament)),
            'classes' => $ornaments->classes($list[$ornament]),
        ];
    }

    /**
     * Weight choices of a section: the weights its font loads (its own font, else the theme's), plus its
     * current weight so that stays selected after the font changed.
     *
     * @param  array<string, string>  $fonts
     * @return array{heading_weight: array<int, string>, body_weight: array<int, string>}
     */
    private function sectionWeights(array $fonts): array
    {
        $choices = fn (string $font, string $weight): array => collect(app(FontRegistry::class)->weights($fonts[$font] ?? $this->theme[$font] ?? ''))
            ->map(fn (int $value): string => (string) $value)
            ->when(isset($fonts[$weight]), fn ($weights) => $weights->push($fonts[$weight]))
            ->unique()
            ->sort()
            ->values()
            ->all();

        return ['heading_weight' => $choices('font_heading', 'heading_weight'), 'body_weight' => $choices('font_body', 'body_weight')];
    }

    private function sectionIndex(string $key): int
    {
        $index = collect($this->sections)->search(fn (array $section): bool => $section['key'] === $key);
        abort_if($index === false, 404);

        return $index;
    }

    private function newKey(): string
    {
        return Str::lower(Str::random(10));
    }

    private function template(): InvitationTemplate
    {
        return InvitationTemplate::query()->where('ulid', $this->templateUlid)->firstOrFail();
    }
}
