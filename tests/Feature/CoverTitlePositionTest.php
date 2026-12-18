<?php

namespace Tests\Feature;

use App\Livewire\TemplateSectionContent;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CoverSafeArea;
use App\Support\CoverTitle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cover fields title_position / title_offset: where the cover title sits, in every design.
 */
class CoverTitlePositionTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGNS = ['classic', 'botanical-cream', 'mocha-glass'];

    public function test_covers_keep_the_design_place_until_a_position_is_chosen(): void
    {
        foreach (self::DESIGNS as $design) {
            $html = $this->get(route('templates.preview', InvitationTemplate::factory()->create(['design' => $design])))->assertOk()->getContent();

            $this->assertStringContainsString('data-inv-cover', $html, "[{$design}]");
            $this->assertStringNotContainsString('data-inv-title-position', $html, "[{$design}]");
            $this->assertStringNotContainsString('--inv-title-offset', $html, "[{$design}]");
            $this->assertStringNotContainsString('data-inv-safe-area', $html, "[{$design}]");
        }
    }

    public function test_every_design_renders_the_text_free_edges(): void
    {
        foreach (self::DESIGNS as $design) {
            $template = InvitationTemplate::factory()->create([
                'design' => $design,
                'default_configuration' => ['cover' => ['safe_top' => 18, 'safe_bottom' => 0, 'safe_side' => 12]],
            ]);

            $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

            $this->assertStringContainsString('data-inv-safe-area', $html, "[{$design}]");
            $this->assertStringContainsString('--inv-cover-safe-top: 18; --inv-cover-safe-side: 12;', $html, "[{$design}]");
            $this->assertStringNotContainsString('--inv-cover-safe-bottom', $html, "[{$design}]");
        }
    }

    public function test_text_free_edges_are_whole_numbers_up_to_forty_five(): void
    {
        $this->assertSame(['--inv-cover-safe-top' => '45', '--inv-cover-safe-bottom' => '8'], CoverSafeArea::variables(['safe_top' => 90, 'safe_bottom' => '7.6', 'safe_side' => -5]));
        $this->assertSame([], CoverSafeArea::variables(['safe_top' => '"><script>']));
        $this->assertSame('', CoverSafeArea::attributes([]));
        $this->assertSame('', CoverSafeArea::style(['safe_side' => 0]));
    }

    public function test_every_design_renders_the_chosen_position_and_nudge(): void
    {
        foreach (self::DESIGNS as $design) {
            $template = InvitationTemplate::factory()->create([
                'design' => $design,
                'default_configuration' => ['cover' => ['title_position' => 'top', 'title_offset' => -12]],
            ]);

            $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

            $this->assertStringContainsString('data-inv-title-position="top"', $html, "[{$design}]");
            $this->assertStringContainsString('--inv-title-offset: -12svh; --inv-title-offset-vh: -12vh;', $html, "[{$design}]");
        }
    }

    public function test_values_are_limited_to_the_known_positions_and_thirty_percent(): void
    {
        $this->assertNull(CoverTitle::position('design'));
        $this->assertNull(CoverTitle::position('"><script>'));
        $this->assertSame('bottom', CoverTitle::position('bottom'));
        $this->assertSame('30svh', CoverTitle::offset(80));
        $this->assertSame('-30svh', CoverTitle::offset('-45'));
        $this->assertNull(CoverTitle::offset(0));
        $this->assertNull(CoverTitle::offset('abc'));
    }

    public function test_the_builder_moves_the_title_in_place_and_reloads_for_other_fields(): void
    {
        $template = InvitationTemplate::factory()->create();
        $editor = Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(TemplateSectionContent::class, ['templateUlid' => $template->ulid, 'type' => 'cover', 'group' => 'default_configuration']);

        $editor->assertSeeHtml('type="range" min="-30" max="30"')
            ->set('config.title_offset', -10)
            ->assertDispatched('template-preview-patch', fn (string $name, array $params): bool => $params['patch'] === [
                'kind' => 'cover-title', 'group' => 'default_configuration', 'position' => null, 'offset' => '-10svh', 'safe' => [],
            ])
            ->assertDispatched('template-draft-updated', patched: true)
            ->set('config.title_position', 'center')
            ->assertDispatched('template-preview-patch', fn (string $name, array $params): bool => $params['patch']['position'] === 'center');

        $editor->set('config.safe_bottom', 20)
            ->assertDispatched('template-preview-patch', fn (string $name, array $params): bool => $params['patch']['safe'] === ['--inv-cover-safe-bottom' => '20']);
        $editor->set('config.safe_side', 60)->assertHasErrors('config.safe_side');

        // Out of range is refused before anything is stored.
        $editor->set('config.title_offset', 90)->assertHasErrors('config.title_offset');

        // Any other field still reloads the preview.
        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(TemplateSectionContent::class, ['templateUlid' => $template->ulid, 'type' => 'cover', 'group' => 'default_configuration'])
            ->set('config.date_text', 'Sabtu, 12 Desember 2026')
            ->assertNotDispatched('template-preview-patch');
    }
}
