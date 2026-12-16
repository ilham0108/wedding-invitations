<?php

namespace Tests\Feature;

use App\Livewire\TemplateBuilder;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Builder "Apply to client invitations" (App\Services\Invitation\TemplateSync): the template's look reaches the
 * invitations made from it, the clients' content and choices stay.
 */
class TemplateSyncTest extends TestCase
{
    use RefreshDatabase;

    private function template(): InvitationTemplate
    {
        return InvitationTemplate::factory()->create([
            'schema' => ['sections' => [['type' => 'cover'], ['type' => 'event'], ['type' => 'closing']]],
            'decoration' => ['animation' => 'fade'],
        ]);
    }

    private function clientInvitation(InvitationTemplate $template): Invitation
    {
        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        // The client's own work: content, own theme colors, a section of their own, a hidden section.
        $cover = $invitation->sections()->where('type', 'cover')->first();
        $cover->update(['configuration' => [...$cover->configuration, 'title' => 'Alya & Pradana', 'button_label' => 'Buka di sini']]);
        $invitation->sections()->where('type', 'closing')->update(['is_enabled' => false]);
        $invitation->sections()->create(['type' => 'event', 'variant' => 'default', 'sort_order' => 9, 'is_enabled' => true, 'configuration' => [], 'theme' => null]);
        $invitation->settings->update(['theme' => ['primary_color' => '#123456']]);

        return $invitation->fresh(['settings', 'sections']);
    }

    public function test_the_template_look_reaches_client_invitations_and_their_content_stays(): void
    {
        $template = $this->template();
        $invitation = $this->clientInvitation($template);

        // The admin changes and saves the template.
        $template->update([
            'schema' => ['sections' => [
                ['type' => 'cover', 'ornaments' => [['image' => '/storage/illustrations/ornament/leaf.png', 'x' => 10, 'y' => 0]]],
                ['type' => 'event', 'height' => 'screen-center'],
                ['type' => 'closing'],
                ['type' => 'gallery'],
            ]],
            'decoration' => ['animation' => 'zoom'],
            'theme' => ['font_heading' => 'Lora'],
            'default_configuration' => ['cover' => ['title_offset' => -8, 'safe_top' => 12, 'button_label' => 'Open now']],
        ]);

        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(TemplateBuilder::class, ['template' => $template->fresh()])
            ->assertSee('Apply to 1 client invitation')
            ->call('applyToInvitations')
            ->assertDispatched('notify');

        $invitation->refresh()->load(['settings', 'sections']);
        $cover = $invitation->sections->firstWhere('type', 'cover');
        [$templateEvent, $ownEvent] = $invitation->sections->where('type', 'event')->sortBy('sort_order')->values()->all();

        // The template's part is new.
        $this->assertSame('zoom', $invitation->settings->decoration['animation']);
        $this->assertSame('Lora', $invitation->settings->template_theme['font_heading']);
        $this->assertSame('/storage/illustrations/ornament/leaf.png', $cover->theme['ornaments'][0]['image']);
        $this->assertSame(-8, $cover->configuration['title_offset']);
        $this->assertSame(12, $cover->configuration['safe_top']);
        $this->assertSame('screen-center', $templateEvent->theme['height']);

        // The client's part is untouched.
        $this->assertSame('Alya & Pradana', $cover->configuration['title']);
        $this->assertSame('Buka di sini', $cover->configuration['button_label']);
        $this->assertSame('#123456', $invitation->settings->theme['primary_color']);
        $this->assertNull($ownEvent->theme);
        $this->assertFalse($invitation->sections->firstWhere('type', 'closing')->is_enabled);
        $this->assertNull($invitation->sections->firstWhere('type', 'gallery'));
        $this->assertCount(4, $invitation->sections);
    }

    public function test_unsaved_changes_never_reach_clients(): void
    {
        $template = $this->template();
        $invitation = $this->clientInvitation($template);

        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(TemplateBuilder::class, ['template' => $template])
            ->call('setDecoration', 'animation', 'zoom')
            ->assertSet('hasChanges', true)
            ->call('applyToInvitations');

        $this->assertSame('fade', $invitation->settings->fresh()->decoration['animation']);
    }

    public function test_the_button_only_shows_when_invitations_use_the_template(): void
    {
        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(TemplateBuilder::class, ['template' => $this->template()])
            ->assertDontSee('client invitation');
    }
}
