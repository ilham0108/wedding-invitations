<?php

namespace Tests\Feature;

use App\Livewire\TemplateSectionContent;
use App\Models\InvitationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Section fields safe_top / safe_bottom / safe_side: room the content keeps clear of, on every section but the cover.
 */
class SectionSafeAreaTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGNS = ['classic', 'botanical-cream', 'mocha-glass'];

    public function test_sections_keep_the_design_spacing_until_an_edge_is_set(): void
    {
        $html = $this->get(route('templates.preview', InvitationTemplate::factory()->create()))->assertOk()->getContent();

        $this->assertStringNotContainsString('data-inv-safe-area', $html);
        $this->assertStringNotContainsString('--inv-section-safe-', $html);
    }

    public function test_every_design_renders_the_text_free_edges(): void
    {
        foreach (self::DESIGNS as $design) {
            $template = InvitationTemplate::factory()->create([
                'design' => $design,
                'default_configuration' => ['countdown' => ['safe_top' => 22, 'safe_bottom' => 0, 'safe_side' => 8]],
            ]);

            $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/data-section="countdown"\s+data-inv-safe-area/', $html, "[{$design}]");
            $this->assertStringContainsString('--inv-section-safe-top: 22; --inv-section-safe-side: 8;', $html, "[{$design}]");
            $this->assertStringNotContainsString('--inv-section-safe-bottom', $html, "[{$design}]");
        }
    }

    public function test_values_are_clamped_and_the_cover_keeps_its_own_fields(): void
    {
        $template = InvitationTemplate::factory()->create([
            'default_configuration' => [
                'countdown' => ['safe_top' => 95, 'safe_side' => '7.6'],
                'cover' => ['safe_top' => 10],
            ],
        ]);

        $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

        $this->assertStringContainsString('--inv-section-safe-top: 60; --inv-section-safe-side: 8;', $html);
        $this->assertStringContainsString('--inv-cover-safe-top: 10;', $html);
        $this->assertStringNotContainsString('--inv-section-safe-top: 10;', $html);
    }

    public function test_the_builder_offers_the_edges_to_admins_on_sections_but_not_twice_on_the_cover(): void
    {
        $template = InvitationTemplate::factory()->create();
        $admin = User::factory()->superAdmin()->create();

        Livewire::actingAs($admin)
            ->test(TemplateSectionContent::class, ['templateUlid' => $template->ulid, 'type' => 'countdown', 'group' => 'default_configuration'])
            ->assertSee('Text-free area at the top (% of the section width)')
            ->set('config.safe_top', 30)
            ->assertHasNoErrors()
            ->set('config.safe_top', 90)
            ->assertHasErrors('config.safe_top');

        Livewire::actingAs($admin)
            ->test(TemplateSectionContent::class, ['templateUlid' => $template->ulid, 'type' => 'cover', 'group' => 'default_configuration'])
            ->assertSee('Text-free area at the top (% of the screen height)')
            ->assertDontSee('Text-free area at the top (% of the section width)');
    }
}
