<?php

namespace Tests\Feature;

use App\Livewire\TemplateBuilder;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use App\Services\Template\TemplateSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Section "divider": "none" hides the theme's divider marks in that section only (builder Layout & background).
 */
class SectionDividerTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGNS = ['classic', 'botanical-cream', 'mocha-glass'];

    public function test_sections_follow_the_theme_divider_until_one_hides_it(): void
    {
        $this->get(route('templates.preview', InvitationTemplate::factory()->create()))->assertOk()->assertDontSee('inv-section-divider--', false);
    }

    public function test_every_design_hides_the_divider_on_that_section_only(): void
    {
        foreach (self::DESIGNS as $design) {
            $template = InvitationTemplate::factory()->create([
                'design' => $design,
                'schema' => ['sections' => ['cover', ['type' => 'event', 'divider' => 'none'], 'closing']],
            ]);

            $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, 'inv-section-divider--none'), "[{$design}]");
            $this->assertMatchesRegularExpression('/data-section="event"[^>]*inv-section-divider--none/s', $html, "[{$design}]");
        }
    }

    public function test_an_unknown_value_is_ignored_when_rendering_and_rejected_by_the_schema(): void
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => [['type' => 'event', 'divider' => '" onload="x']]]]);
        $this->get(route('templates.preview', $template))->assertOk()->assertDontSee('inv-section-divider--', false);

        $this->expectException(ValidationException::class);
        app(TemplateSchema::class)->validate(['schema' => ['sections' => [['type' => 'event', 'divider' => 'dots']]]]);
    }

    public function test_the_builder_hides_previews_and_restores_the_divider(): void
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover', 'event', 'closing']]]);
        $builder = Livewire::actingAs(User::factory()->superAdmin()->create())->test(TemplateBuilder::class, ['template' => $template]);
        $event = $builder->get('sections')[1]['key'];

        $builder->call('select', $event)
            ->assertSee('Hide in this section')
            ->call('setSectionDivider', $event, 'none')
            ->assertDispatched('template-preview-patch', fn (string $name, array $params): bool => $params['patch'] === ['kind' => 'section-class', 'owner' => 'preview-1', 'prefix' => 'inv-section-divider--', 'value' => 'none'])
            ->call('setSectionDivider', $event, 'sideways')
            ->assertSet('sections.1.divider', 'none')
            ->call('save');

        $this->assertSame('none', $template->fresh()->schema['sections'][1]['divider']);

        $builder->call('setSectionDivider', $event, 'default')->call('save');

        $this->assertArrayNotHasKey('divider', $template->fresh()->schema['sections'][1]);
    }

    public function test_invitations_keep_the_hidden_divider(): void
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover', ['type' => 'event', 'divider' => 'none'], 'closing']]]);

        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->assertSame('none', $invitation->sections()->where('type', 'event')->first()->theme['divider']);

        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))
            ->assertSee('inv-section-divider--none', false);
    }
}
