<?php

namespace App\Livewire;

use App\Livewire\Concerns\ResolvesEditableInvitation;
use App\Models\Invitation;
use App\Services\FontRegistry;
use App\Services\Invitation\InvitationRenderer;
use App\Services\Invitation\InvitationService;
use App\Services\Invitation\RenderedInvitation;
use App\Services\Invitation\ShareImage;
use App\Services\Invitation\ThemeResolver;
use App\Services\MediaService;
use App\Services\Subscription\SubscriptionLimitService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Editor shell (rules.md sections 17–19): section list, live preview, property/theme/settings panels.
 */
class InvitationEditor extends Component
{
    use ResolvesEditableInvitation, WithFileUploads;

    public ?string $selectedSection = null;

    public string $panel = 'section';

    /** @var array<string, string> */
    public array $theme = [];

    /** @var array{title: string, timezone: string, meta_title: ?string, meta_description: ?string, allow_search_indexing: bool} */
    public array $settings = [];

    /** Photo of the shared link: '' picks one by itself, else ShareImage::COUPLE or a photo's URL. */
    public string $shareImage = '';

    /** @var TemporaryUploadedFile|null */
    public mixed $shareUpload = null;

    public string $status = '';

    public ?string $savedAt = null;

    public function mount(Invitation $invitation, ThemeResolver $themes): void
    {
        Gate::authorize('update', $invitation);

        $invitation->loadMissing('settings');

        $this->invitationUlid = $invitation->ulid;
        $this->selectedSection = $invitation->sections()->value('ulid');
        $this->status = $invitation->status->value;
        $this->theme = $themes->resolve($invitation->settings?->template_theme ?? [], $invitation->settings?->theme ?? []);
        $this->settings = [
            'title' => $invitation->title,
            'timezone' => $invitation->timezone,
            'meta_title' => $invitation->settings?->meta_title,
            'meta_description' => $invitation->settings?->meta_description,
            'allow_search_indexing' => (bool) $invitation->settings?->allow_search_indexing,
        ];
    }

    #[On('section-selected')]
    public function selectSection(string $ulid): void
    {
        $this->selectedSection = $ulid;
        $this->panel = 'section';
    }

    #[On('section-removed')]
    public function sectionRemoved(?string $next = null): void
    {
        $this->selectedSection = $next;
    }

    public function updatedTheme(InvitationService $invitations, ThemeResolver $themes): void
    {
        abort_unless($this->canCustomizeTheme(), 403);

        $this->validate($themes->rules());

        $invitations->updateTheme($this->invitation(), $this->theme);
        $this->markSaved();
    }

    public function applyPreset(string $preset, ThemeResolver $themes, InvitationService $invitations): void
    {
        abort_unless($this->canCustomizeTheme(), 403);

        if (! isset($themes->presets()[$preset])) {
            return;
        }

        $this->theme = $themes->resolve(['preset' => $preset]);
        $invitations->updateTheme($this->invitation(), [...$this->theme, 'preset' => $preset]);
        $this->markSaved();
    }

    public function updatedSettings(InvitationService $invitations): void
    {
        $this->validate([
            'settings.title' => ['required', 'string', 'max:120'],
            'settings.timezone' => ['required', 'timezone:all'],
            'settings.meta_title' => ['nullable', 'string', 'max:120'],
            'settings.meta_description' => ['nullable', 'string', 'max:300'],
            'settings.allow_search_indexing' => ['boolean'],
        ]);

        $invitations->updateSettings($this->invitation(), $this->settings);
        $this->markSaved();
    }

    public function updatedShareImage(string $choice, InvitationService $invitations, ShareImage $shareImages): void
    {
        $invitation = $this->invitation();

        // The photo may have left its section since the list was drawn; render() puts the stored choice back.
        if ($choice !== '' && ! $shareImages->isAllowed($invitation, $this->renderedInvitation($invitation)->sections, $choice)) {
            return;
        }

        $invitations->updateShareImage($invitation, $choice ?: null);
        $this->markSaved();
    }

    public function updatedShareUpload(InvitationService $invitations, ShareImage $shareImages): void
    {
        $this->validate(['shareUpload' => ['required', ...MediaService::imageRules()]], attributes: ['shareUpload' => mb_strtolower(__('Photo'))]);

        $url = $shareImages->storeUpload($this->invitation(), $this->shareUpload);
        $this->shareUpload = null;

        $invitations->updateShareImage($this->invitation(), $url);
        $this->markSaved();
    }

    public function publish(InvitationService $invitations): void
    {
        $invitation = $invitations->publish($this->invitation(), Auth::user());
        $this->status = $invitation->status->value;
        $this->markSaved();
    }

    public function unpublish(InvitationService $invitations): void
    {
        $invitation = $invitations->unpublish($this->invitation(), Auth::user());
        $this->status = $invitation->status->value;
        $this->markSaved();
    }

    public function render(ThemeResolver $themes): View
    {
        $invitation = $this->invitation();
        $canCustomizeTheme = $this->canCustomizeTheme();

        if ($this->panel === 'theme' && ! $canCustomizeTheme) {
            $this->panel = 'section';
        }

        return view('livewire.invitation-editor', [
            'invitation' => $invitation,
            'canCustomizeTheme' => $canCustomizeTheme,
            'previewUrl' => route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]),
            'publicUrl' => route('invitations.public', $invitation->slug),
            'presets' => array_keys($themes->presets()),
            'fontsByCategory' => app(FontRegistry::class)->forPicker([$this->theme['font_heading'] ?? '', $this->theme['font_body'] ?? '']),
            'fontWeights' => app(FontRegistry::class)->themeWeights($this->theme),
            'themeOptions' => config('invitation.theme_options'),
            'timezones' => timezone_identifiers_list(),
            // Only built while the Settings tab is open: it renders the invitation's share tags.
            'sharePreview' => $this->panel === 'settings' ? $this->sharePreview($invitation) : null,
            // The editor tour starts by itself until this user has closed or finished it once.
            'tourAutoStart' => Auth::user()?->editor_tour_seen_at === null,
        ]);
    }

    /**
     * What a chat app shows for the invitation link: the same title, description and picture as the public page's
     * share tags (InvitationRenderer meta), with the fields being typed taking over as soon as they are filled.
     *
     * @return array{title: string, description: string, image: ?string, host: string, photos: array<int, array{url: string, focus: ?string, label: string}>, pair: ?array, uploaded: ?string}
     */
    private function sharePreview(Invitation $invitation): array
    {
        $rendered = $this->renderedInvitation($invitation);
        $meta = $rendered->meta;
        $shareImages = app(ShareImage::class);
        $this->shareImage = (string) $shareImages->current($invitation, $rendered->sections);
        $publicUrl = route('invitations.public', $invitation->slug);

        return [
            'title' => filled($this->settings['meta_title'] ?? null) ? $this->settings['meta_title'] : ($this->settings['title'] ?: $meta['title']),
            'description' => filled($this->settings['meta_description'] ?? null) ? $this->settings['meta_description'] : $meta['description'],
            'image' => $meta['image'],
            'host' => (string) parse_url($publicUrl, PHP_URL_HOST),
            // What the owner can choose as the picture.
            'photos' => $shareImages->choices($rendered->sections),
            'pair' => $shareImages->pair($rendered->sections),
            'uploaded' => $shareImages->uploaded($invitation),
        ];
    }

    private function renderedInvitation(Invitation $invitation): RenderedInvitation
    {
        return app(InvitationRenderer::class)->forInvitation($invitation, isPreview: true);
    }

    /**
     * The Theme panel follows the invitation owner's plan, so an admin editing it sees what the owner sees.
     */
    private function canCustomizeTheme(): bool
    {
        return app(SubscriptionLimitService::class)->canCustomizeTheme($this->invitation()->user);
    }

    private function markSaved(): void
    {
        $this->savedAt = now()->format('H:i:s');
        $this->dispatch('invitation-updated', section: $this->selectedSection);
    }
}
