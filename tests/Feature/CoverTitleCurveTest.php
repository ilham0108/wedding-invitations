<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use App\Support\CurvedText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cover fields "title_curve" and "subtitle_curve": text set on an arc, in every design.
 */
class CoverTitleCurveTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGNS = ['classic', 'mocha-glass', 'botanical-cream'];

    public function test_curved_title_and_subtitle_render_in_every_design(): void
    {
        foreach (self::DESIGNS as $design) {
            $html = $this->cover($design, ['title' => 'Bayu & Gissel', 'subtitle' => 'The Wedding of', 'title_curve' => 40, 'subtitle_curve' => -30]);

            // Screen readers get each text whole; the letters are hidden decoration.
            $this->assertStringContainsString('<span class="inv-curve__label">The Wedding of</span>', $html, $design);
            $this->assertStringContainsString('<span class="inv-curve__letters" aria-hidden="true">', $html, $design);
            $this->assertMatchesRegularExpression('/<span class="inv-curve__label">Bayu( &amp; Gissel)?<\/span>/', $html, $design);
            $this->assertStringContainsString('class="inv-curve__letter" style="transform: translate(', $html, $design);
        }
    }

    public function test_a_straight_title_keeps_the_plain_markup(): void
    {
        $html = $this->cover('classic', ['title' => 'Bayu & Gissel', 'subtitle' => 'The Wedding of', 'title_curve' => 0]);

        $this->assertStringNotContainsString('inv-curve', $html);
        $this->assertStringContainsString('Bayu &amp; Gissel', $html);
    }

    public function test_the_arc_is_symmetric_and_bends_the_right_way(): void
    {
        $up = CurvedText::layout('ABCDE', 60);
        $down = CurvedText::layout('ABCDE', -60);

        $this->assertCount(5, $up['letters']);
        $this->assertStringContainsString('translate(0.000em, 0.000em) rotate(0.00deg)', $up['letters'][2]['style']);
        // Rainbow: the ends drop below the baseline; smile: they rise.
        $this->assertGreaterThan(0, $up['room']);
        $this->assertLessThan(0, $down['room']);
        $this->assertSame(-$up['room'], $down['room']);
        $this->assertStringContainsString('rotate(-24.00deg)', $up['letters'][0]['style']);
        $this->assertStringContainsString('rotate(24.00deg)', $up['letters'][4]['style']);
        $this->assertStringContainsString('rotate(24.00deg)', $down['letters'][0]['style']);
    }

    public function test_angles_are_clamped_and_html_is_escaped(): void
    {
        $this->assertSame(180, CurvedText::angle(500));
        $this->assertSame(-180, CurvedText::angle('-999'));
        $this->assertSame(0, CurvedText::angle('lengkung'));

        $html = CurvedText::html('<b>A</b>', 30)->toHtml();
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;b&gt;A&lt;/b&gt;', $html);
        $this->assertSame('&lt;b&gt;', CurvedText::html('<b>', 0)->toHtml());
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
            'sample_content' => ['cover' => ['title' => $cover['title'], 'subtitle' => $cover['subtitle'] ?? '']],
        ]);

        return $this->get(route('templates.preview', $template))->assertOk()->getContent();
    }
}
