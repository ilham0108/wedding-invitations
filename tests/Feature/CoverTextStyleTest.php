<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cover "subtitle_style" (large handwriting) and "date_style" (the date on a ribbon), in every design.
 */
class CoverTextStyleTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGNS = ['classic', 'mocha-glass', 'botanical-cream'];

    public function test_script_subtitle_and_ribbon_date_render_in_every_design(): void
    {
        foreach (self::DESIGNS as $design) {
            $html = $this->cover($design, ['subtitle_style' => 'script', 'date_style' => 'ribbon']);

            $this->assertMatchesRegularExpression('/class="[^"]*inv-cover-subtitle--script[^"]*"/', $html, $design);
            $this->assertStringContainsString('class="inv-date-ribbon"', $html, $design);
            $this->assertStringContainsString('class="inv-date-ribbon__band"', $html, $design);
            // The date follows the ribbon's arch, and screen readers still get it whole.
            $this->assertStringContainsString('startOffset="50%">30 . 10 . 2026</textPath>', $html, $design);
            $this->assertStringContainsString('<span class="sr-only">30 . 10 . 2026</span>', $html, $design);
        }
    }

    public function test_the_defaults_keep_each_designs_own_look(): void
    {
        foreach (self::DESIGNS as $design) {
            $html = $this->cover($design, []);

            $this->assertStringNotContainsString('inv-cover-subtitle--script', $html, $design);
            $this->assertStringNotContainsString('inv-date-ribbon', $html, $design);
            $this->assertStringContainsString('30 . 10 . 2026', $html, $design);
        }

        // The classic cover keeps its small spaced capitals for the subtitle.
        $this->assertStringContainsString('class="text-xs uppercase tracking-[0.35em] inv-muted"', $this->cover('classic', []));
    }

    public function test_unknown_values_fall_back(): void
    {
        $html = $this->cover('classic', ['subtitle_style' => 'neon', 'date_style' => 'banner']);

        $this->assertStringNotContainsString('inv-cover-subtitle--script', $html);
        $this->assertStringNotContainsString('inv-date-ribbon', $html);
    }

    public function test_the_subtitle_size_scales_it_and_is_clamped(): void
    {
        foreach (self::DESIGNS as $design) {
            $this->assertStringContainsString('style="zoom: 1.5"', $this->cover($design, ['subtitle_size' => 150]), $design);
        }

        $this->assertStringContainsString('style="zoom: 2.5"', $this->cover('classic', ['subtitle_size' => 900]));
        $this->assertStringNotContainsString('zoom:', $this->cover('classic', []));
    }

    public function test_a_cover_without_a_photo_marks_its_gradient_so_back_ornaments_stay_visible(): void
    {
        // invitation.css moves the gradient to the section when the cover has ornaments, below the back layer.
        $this->assertStringContainsString('inv-cover--gradient', $this->cover('classic', []));
        $this->assertStringNotContainsString('radial-gradient(ellipse at top', $this->cover('classic', []));
        $this->assertStringNotContainsString('inv-cover--gradient', $this->cover('classic', ['background_image' => '/images/demo/cover.svg']));
    }

    /**
     * @param  array<string, mixed>  $cover
     */
    private function cover(string $design, array $cover): string
    {
        $template = InvitationTemplate::factory()->create([
            'design' => $design,
            'schema' => ['sections' => ['cover', 'event']],
            'default_configuration' => ['cover' => $cover],
            'sample_content' => ['cover' => ['title' => 'Bayu & Gissel', 'subtitle' => 'The Wedding of', 'date_text' => '30 . 10 . 2026']],
        ]);

        return $this->get(route('templates.preview', $template))->assertOk()->getContent();
    }
}
