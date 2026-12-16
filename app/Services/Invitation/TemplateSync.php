<?php

namespace App\Services\Invitation;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Carries a saved template's look over to the invitations made from it (builder "Apply to client invitations").
 * An invitation is a copy of its template from the day it was made; this refreshes only what the template owns and
 * clients cannot edit:
 * - settings: design, base theme (template_theme) and decoration;
 * - each section the template made: its presentation (InvitationService::sectionTheme()) and its template-only fields
 *   ("admin_only", SectionRegistry::adminOnlyKeys()).
 * The client's content, own theme colors (settings.theme), music, layout choice (variant), and which sections there
 * are, in what order and shown or hidden, stay as they are. Sections are paired by type, in order: the template's
 * second "event" with the invitation's second "event". Sections the client added beyond those keep their own look;
 * sections the template gained later are not added (owner's choice, 2026-12-16).
 */
class TemplateSync
{
    public function __construct(
        private SectionRegistry $registry,
        private InvitationService $invitations,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * How many invitations were made from $template.
     */
    public function count(InvitationTemplate $template): int
    {
        return Invitation::query()->where('invitation_template_id', $template->getKey())->count();
    }

    /**
     * Apply $template's look to every invitation made from it. Returns how many were updated.
     */
    public function apply(InvitationTemplate $template, User $admin): int
    {
        $updated = 0;

        Invitation::query()
            ->where('invitation_template_id', $template->getKey())
            ->with(['settings', 'sections'])
            ->chunkById(100, function ($invitations) use ($template, &$updated): void {
                foreach ($invitations as $invitation) {
                    DB::transaction(fn () => $this->applyTo($invitation, $template));
                    $updated++;
                }
            });

        $this->auditLogger->record('template.applied_to_invitations', $admin, $template, ['invitations' => $updated]);

        return $updated;
    }

    private function applyTo(Invitation $invitation, InvitationTemplate $template): void
    {
        $invitation->settings?->update([
            'design' => $template->design ?? DesignRegistry::DEFAULT,
            'template_theme' => $template->theme ?? [],
            'decoration' => $template->decoration ?? [],
        ]);

        $defaults = $template->default_configuration ?? [];
        $blueprints = collect($template->sectionBlueprint())->groupBy('type');

        $invitation->sections
            ->sortBy('sort_order')
            ->groupBy('type')
            ->each(function ($sections, string $type) use ($blueprints, $defaults): void {
                if (! $this->registry->has($type)) {
                    return;
                }

                $sections->values()->each(function ($section, int $index) use ($blueprints, $defaults, $type): void {
                    $blueprint = $blueprints->get($type)?->get($index);

                    if ($blueprint === null) {
                        return;
                    }

                    $section->update([
                        'theme' => $this->invitations->sectionTheme($blueprint),
                        'configuration' => $this->templateFields($type, $section->configuration ?? [], $defaults[$type] ?? []),
                    ]);
                });
            });
    }

    /**
     * $configuration with its template-only fields taken from the template (or the section's defaults when the
     * template leaves one unset); every other field, the client's content, is kept.
     *
     * @param  array<string, mixed>  $configuration
     * @param  array<string, mixed>  $templateConfiguration
     * @return array<string, mixed>
     */
    private function templateFields(string $type, array $configuration, array $templateConfiguration): array
    {
        $sectionDefaults = $this->registry->defaults($type);

        foreach ($this->registry->adminOnlyKeys($type) as $key) {
            if (array_key_exists($key, $templateConfiguration)) {
                $configuration[$key] = $templateConfiguration[$key];
            } elseif (array_key_exists($key, $sectionDefaults)) {
                $configuration[$key] = $sectionDefaults[$key];
            } else {
                unset($configuration[$key]);
            }
        }

        return $configuration;
    }
}
