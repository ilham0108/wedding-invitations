<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use App\Models\MusicTrack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Quote field "music_player": a player card for the invitation's song under the quote, in every design.
 */
class MusicPlayerCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_card_shows_under_the_quote_in_every_design(): void
    {
        $track = MusicTrack::factory()->create(['title' => 'Our Song', 'artist' => 'Duo Biru', 'path' => 'music/library/our-song.mp3']);

        foreach (['classic', 'mocha-glass', 'botanical-cream'] as $design) {
            $html = $this->page($design, $track, ['music_player' => true, 'music_player_photo' => '/images/demo/couple.webp']);

            $this->assertStringContainsString('data-inv-music-player', $html, $design);
            $this->assertStringContainsString('<p class="inv-player__title">Our Song · Duo Biru</p>', $html, $design);
            $this->assertStringContainsString('src="/images/demo/couple.webp"', $html, $design);
            $this->assertStringContainsString('data-inv-player-skip="-10"', $html, $design);
            $this->assertStringContainsString('aria-label="'.__('Song position').'"', $html, $design);
            // The floating button drives the same audio, so it is still there.
            $this->assertStringContainsString('data-inv-music-toggle', $html, $design);
        }
    }

    public function test_the_card_is_off_by_default_and_hidden_without_music(): void
    {
        $track = MusicTrack::factory()->create(['path' => 'music/library/our-song.mp3']);

        $this->assertStringNotContainsString('data-inv-music-player', $this->page('classic', $track, []));
        $this->assertStringNotContainsString('data-inv-music-player', $this->page('classic', null, ['music_player' => true]));
    }

    public function test_the_title_can_be_hidden_and_unsafe_photos_are_dropped(): void
    {
        $track = MusicTrack::factory()->create(['title' => 'Our Song', 'path' => 'music/library/our-song.mp3']);
        $html = $this->page('classic', $track, ['music_player' => true, 'music_player_title' => false, 'music_player_photo' => 'javascript:alert(1)']);

        $this->assertStringContainsString('data-inv-music-player', $html);
        $this->assertStringNotContainsString('inv-player__title', $html);
        $this->assertStringNotContainsString('inv-player__photo', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
    }

    /**
     * @param  array<string, mixed>  $quote
     */
    private function page(string $design, ?MusicTrack $track, array $quote): string
    {
        $template = InvitationTemplate::factory()->create([
            'design' => $design,
            'schema' => ['sections' => ['cover', 'quote']],
            'default_configuration' => ['quote' => $quote],
            'sample_content' => ['quote' => ['text' => 'Dan di antara tanda-tanda kebesaran-Nya.']],
            'music' => $track ? ['track' => $track->ulid, 'start_at' => 0, 'loop' => true] : null,
        ]);

        return $this->get(route('templates.preview', $template))->assertOk()->getContent();
    }
}
