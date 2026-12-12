<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cover photo placement "below" (title, then photo, then date) and "photo_second" for frames with two openings.
 */
class CoverPhotoBelowTest extends TestCase
{
    use RefreshDatabase;

    public function test_below_puts_the_photo_after_the_names_in_every_design(): void
    {
        foreach (['classic', 'mocha-glass', 'botanical-cream'] as $design) {
            $html = $this->cover($design, ['photo_placement' => 'below']);

            $names = strpos($html, 'Bayu &amp; Gissel');
            $photo = strpos($html, 'src="/images/demo/groom.webp"');

            $this->assertNotFalse($photo, $design);
            $this->assertGreaterThan($names, $photo, $design);
            $this->assertSame(1, substr_count($html, 'src="/images/demo/groom.webp"'), $design);
        }
    }

    public function test_above_stays_the_default(): void
    {
        $html = $this->cover('classic', []);

        $this->assertLessThan(strpos($html, 'Bayu &amp; Gissel'), strpos($html, 'src="/images/demo/groom.webp"'));
    }

    public function test_a_second_photo_joins_a_frame_and_is_dropped_without_one(): void
    {
        $framed = $this->cover('classic', ['photo_frame' => '/illustrations/frame.webp', 'photo_second' => '/images/demo/bride.webp']);

        $this->assertStringContainsString('class="inv-photo__image inv-photo__image--second"', $framed);
        $this->assertStringContainsString('src="/images/demo/bride.webp"', $framed);

        $unframed = $this->cover('classic', ['photo_second' => '/images/demo/bride.webp']);
        $this->assertStringNotContainsString('/images/demo/bride.webp', $unframed);

        $unsafe = $this->cover('classic', ['photo_frame' => '/illustrations/frame.webp', 'photo_second' => 'javascript:alert(1)']);
        $this->assertStringNotContainsString('inv-photo__image--second', $unsafe);
    }

    public function test_template_cards_fit_photo_frames_without_the_invitation_script(): void
    {
        $template = InvitationTemplate::factory()->create([
            'design' => 'classic',
            'schema' => ['sections' => ['cover']],
            'default_configuration' => ['cover' => ['photo_frame' => '/illustrations/frame.webp', 'photo_second' => '/images/demo/bride.webp']],
            'sample_content' => ['cover' => ['title' => 'Bayu & Gissel', 'photo' => '/images/demo/groom.webp']],
        ]);

        $card = $this->get(route('templates.card', $template))->assertOk()->getContent();

        // Only resources/js/static-cover.js: the frames are fitted, nothing else moves.
        $this->assertMatchesRegularExpression('/static-cover[^"]*\.js/', $card);
        $this->assertDoesNotMatchRegularExpression('/\/invitation-[^"]*\.js/', $card);
        $this->assertStringContainsString('inv-photo__image--second', $card);
    }

    /**
     * @param  array<string, mixed>  $cover
     */
    private function cover(string $design, array $cover): string
    {
        $template = InvitationTemplate::factory()->create([
            'design' => $design,
            'schema' => ['sections' => ['cover', 'event']],
            'default_configuration' => ['cover' => [...$cover, 'title_layout' => 'line']],
            'sample_content' => ['cover' => ['title' => 'Bayu & Gissel', 'photo' => '/images/demo/groom.webp']],
        ]);

        return $this->get(route('templates.preview', $template))->assertOk()->getContent();
    }
}
