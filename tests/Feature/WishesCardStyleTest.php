<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Wishes "card_style" (form card and each wish) and "button_icon", in every design.
 */
class WishesCardStyleTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGNS = ['classic', 'botanical-cream', 'mocha-glass'];

    public function test_the_design_card_stays_until_a_style_is_chosen(): void
    {
        foreach (self::DESIGNS as $design) {
            $html = $this->page($design, []);

            $this->assertStringContainsString('<form', $html, "[{$design}]");
            $this->assertStringNotContainsString('data-inv-card-style', $html, "[{$design}]");
            $this->assertStringNotContainsString('fa-paper-plane', $html, "[{$design}]");
        }
    }

    public function test_every_design_marks_the_form_and_the_wishes_with_the_chosen_style(): void
    {
        foreach (self::DESIGNS as $design) {
            $html = $this->page($design, ['card_style' => 'glass', 'button_icon' => true]);

            $this->assertMatchesRegularExpression('/<form[^>]*data-inv-card-style="glass"/s', $html, "[{$design}]");
            $this->assertMatchesRegularExpression('/data-inv-wishes-list[^>]*data-inv-card-style="glass"/s', $html, "[{$design}]");
            $this->assertStringContainsString('fa-regular fa-paper-plane', $html, "[{$design}]");
        }
    }

    public function test_an_unknown_style_is_ignored(): void
    {
        $this->assertStringNotContainsString('data-inv-card-style', $this->page('classic', ['card_style' => '" onload="x']));
    }

    /**
     * @param  array<string, mixed>  $wishes
     */
    private function page(string $design, array $wishes): string
    {
        $template = InvitationTemplate::factory()->create([
            'design' => $design,
            'schema' => ['sections' => ['cover', 'wishes']],
            'sample_content' => ['wishes' => ['heading' => 'Ucapan', ...$wishes]],
        ]);

        return $this->get(route('templates.preview', $template))->assertOk()->getContent();
    }
}
