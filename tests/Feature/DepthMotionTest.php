<?php

namespace Tests\Feature;

use App\Enums\IllustrationCategory;
use App\Livewire\TemplateBuilder;
use App\Models\Illustration;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use App\Services\Invitation\Ornaments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Decoration "depth_motion" / "depth_strength" and the ornament "depth" (resources/js/depth-motion.js).
 */
class DepthMotionTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGNS = ['classic', 'botanical-cream', 'mocha-glass'];

    public function test_ornament_depth_is_a_whole_step_within_the_range(): void
    {
        $clean = app(Ornaments::class)->clean([
            ['image' => '/a.svg', 'depth' => 9],
            ['image' => '/a.svg', 'depth' => '-2.6'],
            ['image' => '/a.svg', 'depth' => 'deep'],
            ['image' => '/a.svg'],
        ]);

        $this->assertSame([5, -3, 0, 0], array_column($clean, 'depth'));
    }

    public function test_only_ornaments_with_a_depth_get_a_depth_plane(): void
    {
        foreach (self::DESIGNS as $design) {
            $html = $this->page($design, ['depth_motion' => 'both'], [
                $this->item(['image' => '/illustrations/ornament-hanging-branch.svg', 'depth' => 3]),
                $this->item(['depth' => -2, 'layer' => 'back']),
                $this->item(),
            ]);

            $this->assertStringContainsString('<div class="inv-depth" data-inv-depth="3">', $html, "[{$design}]");
            $this->assertStringContainsString('<div class="inv-depth" data-inv-depth="-2">', $html, "[{$design}]");
            $this->assertStringNotContainsString('data-inv-depth="0"', $html, "[{$design}]");
            $this->assertStringContainsString('data-inv-depth-motion="both"', $html, "[{$design}]");
        }
    }

    public function test_depth_motion_is_off_unless_the_template_turns_it_on(): void
    {
        $html = $this->page('classic', [], [$this->item(['depth' => 2])]);

        $this->assertStringContainsString('data-inv-depth-motion="none"', $html);
        $this->assertStringContainsString('data-inv-depth-strength="normal"', $html);

        $html = $this->page('classic', ['depth_motion' => 'spin', 'depth_strength' => 'huge'], []);

        $this->assertStringContainsString('data-inv-depth-motion="none"', $html);
        $this->assertStringContainsString('data-inv-depth-strength="normal"', $html);
    }

    public function test_template_cards_stay_a_still_page(): void
    {
        $template = $this->template('classic', ['depth_motion' => 'scroll'], [$this->item(['depth' => 2])]);

        $this->get(route('templates.card', $template))->assertOk()->assertSee('data-inv-depth-motion="none"', false);
    }

    public function test_the_builder_sets_depth_motion_and_ornament_depth_and_invitations_keep_them(): void
    {
        $ornament = Illustration::query()->create([
            'category' => IllustrationCategory::Ornament, 'name' => 'Bunga', 'disk' => null, 'path' => 'illustrations/ornament-flower-corner.svg',
            'width' => 400, 'height' => 400, 'is_premium' => false, 'is_active' => true, 'sort_order' => 1,
        ]);
        $template = $this->template('classic', [], []);

        Livewire::actingAs(User::factory()->superAdmin()->create())->test(TemplateBuilder::class, ['template' => $template])
            ->call('addOrnament', $ornament->ulid)
            ->call('updateOrnament', 0, 'depth', '4')
            // The ornament moves into a depth plane, so the preview reloads.
            ->assertDispatched('template-preview-refresh')
            ->assertSee('Depth motion is off. Turn it on in Theme, under Motion & navigation.')
            ->set('panel', 'theme')
            ->assertSee('Depth motion')
            ->assertDontSee('Strength')
            ->call('setDecoration', 'depth_motion', 'tilt')
            ->assertSee('Strength')
            ->assertSee('iPhones ask the guest for permission at the first tap.')
            ->call('setDecoration', 'depth_strength', 'strong')
            ->call('setDecoration', 'depth_motion', 'sideways')
            ->assertSet('decoration.depth_motion', 'tilt')
            ->call('save');

        $template->refresh();
        $this->assertSame(4, $template->schema['sections'][0]['ornaments'][0]['depth']);
        $this->assertSame(['depth_motion' => 'tilt', 'depth_strength' => 'strong'], $template->decoration);

        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))
            ->assertSee('data-inv-depth-motion="tilt"', false)
            ->assertSee('data-inv-depth-strength="strong"', false)
            ->assertSee('data-inv-depth="4"', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function item(array $overrides = []): array
    {
        return ['image' => '/illustrations/ornament-flower-corner.svg', 'x' => 0, 'y' => 100, 'width' => 35, 'anchor' => 'bottom-left', ...$overrides];
    }

    /**
     * @param  array<string, string>  $decoration
     * @param  array<int, array<string, mixed>>  $ornaments  Placed on the cover.
     */
    private function page(string $design, array $decoration, array $ornaments): string
    {
        return $this->get(route('templates.preview', $this->template($design, $decoration, $ornaments)))->assertOk()->getContent();
    }

    /**
     * @param  array<string, string>  $decoration
     * @param  array<int, array<string, mixed>>  $ornaments
     */
    private function template(string $design, array $decoration, array $ornaments): InvitationTemplate
    {
        return InvitationTemplate::factory()->create([
            'design' => $design,
            'decoration' => $decoration,
            'schema' => ['sections' => [['type' => 'cover', 'ornaments' => $ornaments], 'greeting', 'closing']],
        ]);
    }
}
