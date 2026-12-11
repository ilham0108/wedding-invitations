<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Gallery layout "collage": the 2 × 2 grid paged with dots ("collage_layout" grid) and tape ("collage_tape").
 */
class GalleryPolaroidTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_grid_pages_four_prints_at_a_time_with_dots_in_every_design(): void
    {
        foreach (['classic', 'mocha-glass', 'botanical-cream'] as $design) {
            $html = $this->page($design, 9, ['collage_layout' => 'grid', 'collage_tape' => true]);

            $this->assertSame(3, substr_count($html, 'class="inv-polaroids__page"'), $design);
            $this->assertSame(9, substr_count($html, 'inv-polaroids__item'), $design);
            $this->assertSame(3, substr_count($html, 'class="inv-polaroids__dot"'), $design);
            $this->assertStringContainsString('class="inv-polaroids inv-collage--tape"', $html, $design);
            $this->assertStringContainsString('data-inv-swipe-own', $html, $design);
            $this->assertStringContainsString('aria-label="'.__('Page :number of :total', ['number' => 3, 'total' => 3]).'"', $html, $design);
        }
    }

    public function test_four_prints_or_fewer_show_no_dots(): void
    {
        $html = $this->page('classic', 4, ['collage_layout' => 'grid']);

        $this->assertSame(1, substr_count($html, 'class="inv-polaroids__page"'));
        $this->assertStringNotContainsString('inv-polaroids__dot', $html);
        $this->assertStringNotContainsString('inv-collage--tape', $html);
    }

    public function test_the_mixed_arrangement_stays_the_default_and_takes_tape(): void
    {
        $html = $this->page('botanical-cream', 8, ['collage_tape' => true]);

        $this->assertStringContainsString('class="inv-collage inv-collage--tape"', $html);
        $this->assertStringNotContainsString('inv-polaroids', $html);
        // Botanical Cream still shows six until "See all" in this arrangement.
        $this->assertStringContainsString(__('See all photos (:count)', ['count' => 8]), $html);
        $this->assertStringNotContainsString('inv-polaroids', $this->page('classic', 3, ['collage_layout' => 'zigzag']));
    }

    public function test_the_paged_grid_drops_see_all_in_botanical_cream(): void
    {
        $html = $this->page('botanical-cream', 8, ['collage_layout' => 'grid']);

        $this->assertStringNotContainsString(__('See all photos (:count)', ['count' => 8]), $html);
        $this->assertStringNotContainsString('x-show="all"', $html);
    }

    /**
     * @param  array<string, mixed>  $gallery
     */
    private function page(string $design, int $photos, array $gallery): string
    {
        $template = InvitationTemplate::factory()->create([
            'design' => $design,
            'schema' => ['sections' => ['cover', ['type' => 'gallery', 'variant' => 'collage']]],
            'default_configuration' => ['gallery' => $gallery],
            'sample_content' => ['gallery' => ['images' => array_map(fn (int $n): string => "/images/demo/gallery-{$n}.svg", range(1, $photos))]],
        ]);

        return $this->get(route('templates.preview', $template))->assertOk()->getContent();
    }
}
