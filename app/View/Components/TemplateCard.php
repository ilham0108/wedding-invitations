<?php

namespace App\View\Components;

use App\Models\InvitationTemplate;
use App\Services\Invitation\ThemeResolver;
use App\Support\SafeUrl;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Component;

/**
 * Template showcase card. It shows the uploaded thumbnail, or else the template's real cover: the still page of
 * TemplateCardController in a frame the size of a phone (9:14), scaled down to the card's width by the view.
 */
class TemplateCard extends Component
{
    public const FRAME_WIDTH = 390;

    public const FRAME_HEIGHT = 607;

    public string $styleVariables;

    /** Shown behind the frame while it loads. */
    public ?string $coverImage;

    public string $frameUrl;

    public function __construct(
        public InvitationTemplate $template,
        public ?string $useUrl = null,
        // A tall cover with only the name under it (marketing showcase).
        public bool $compact = false,
        ThemeResolver $themes = new ThemeResolver,
    ) {
        $this->styleVariables = $themes->cssVariables($themes->resolve($template->theme ?? []));
        $this->coverImage = SafeUrl::filter(($template->sample_content['cover'] ?? [])['background_image'] ?? ($template->default_configuration['cover'] ?? [])['background_image'] ?? null);
        // The browser keeps a card for an hour. "v" refreshes it once the template is saved, "b" once a new build
        // ships: a kept copy would still point at the previous build's CSS, which Vite removed, and show unstyled.
        $this->frameUrl = route('templates.card', array_filter([
            'template' => $template,
            'v' => $template->updated_at?->timestamp,
            'b' => Vite::manifestHash(),
        ]));
    }

    public function render(): View|Closure|string
    {
        return view('components.template-card');
    }
}
