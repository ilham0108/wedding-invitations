<?php

namespace Tests\Feature;

use App\Models\Illustration;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Database\Seeders\TemplateCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Royal Burgundy: a template made only of builder settings (card layout, frames from the library, motion).
 */
class RoyalBurgundyTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_is_a_classic_template_on_cards_with_its_frames_and_motion(): void
    {
        $template = $this->installed();

        $this->assertSame('classic', $template->design);

        $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

        $this->assertStringContainsString('data-inv-layout="cards"', $html);
        $this->assertStringContainsString('data-inv-card-page="primary"', $html);
        $this->assertStringContainsString('card-royal-arch.webp', $html);
        $this->assertStringContainsString('ornament-royal-divider.webp', $html);
        $this->assertStringContainsString('data-inv-opening="doors"', $html);
        $this->assertStringContainsString('data-inv-card-tilt="on"', $html);
        $this->assertStringContainsString('data-inv-particles="both"', $html);
        $this->assertStringContainsString('data-inv-animation="card3d"', $html);
        // The burgundy sections: light text on the primary color, starting below the hanging lanterns.
        $this->assertMatchesRegularExpression('/data-section="quote"[^>]*style="--inv-card-safe-top: 28;"/s', $html);
        $this->assertMatchesRegularExpression('/data-section="countdown"[^>]*style="--inv-card-safe-top: 28;"/s', $html);
        $this->assertMatchesRegularExpression('/data-section="countdown"[^>]*inv-section--primary/s', $html);
        $this->assertStringContainsString('Aisyah', $html);
    }

    public function test_its_ornaments_move_like_the_original_design(): void
    {
        $html = $this->get(route('templates.preview', $this->installed()))->assertOk()->getContent();

        // The design's components as separate layers: on every card four corner flowers that enter and sway, and the
        // light sweep; on the three burgundy cards the lattice and two hanging lanterns that swing, each with a glow.
        $this->assertSame(14, substr_count($html, 'ornament-royal-floral-tl.webp'));
        $this->assertSame(14 * 4 + 3 * 2, substr_count($html, 'inv-ornament--enter inv-ornament--sway'));
        $this->assertSame(14, substr_count($html, 'inv-ornament--shimmer'));
        $this->assertSame(3, substr_count($html, 'ornament-royal-lattice.webp'));
        $this->assertSame(3 * 2, substr_count($html, 'ornament-royal-hanging-lantern.webp'));
        $this->assertSame(3 * 2, substr_count($html, 'inv-ornament--glow'));
    }

    public function test_its_images_ship_with_the_app_and_are_in_the_library(): void
    {
        $template = $this->installed();

        $this->assertSame(18, Illustration::query()->where('path', 'like', '%royal%')->count());
        Illustration::query()->where('path', 'like', '%royal%')->get()
            ->each(fn (Illustration $illustration) => $this->assertFileExists(public_path($illustration->path)));

        foreach (['bride', 'groom', 'gallery-bouquet', 'gallery-rings', 'gallery-tablepiece', 'gallery-lanterns'] as $photo) {
            $this->assertFileExists(public_path("images/demo/royal-burgundy/{$photo}.webp"));
        }

        $this->assertSame(['attire', 'no_smoking'], array_values(array_intersect(
            array_column($template->default_configuration['health_protocol']['items'], 'icon'),
            ['attire', 'no_smoking'],
        )));
    }

    public function test_invitations_made_from_it_keep_the_cards(): void
    {
        $template = $this->installed();

        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Aisyah & Rizal', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))
            ->assertOk()
            ->assertSee('data-inv-layout="cards"', false)
            ->assertSee('ornament-royal-hanging-lantern.webp', false);
    }

    private function installed(): InvitationTemplate
    {
        $this->seed(TemplateCategorySeeder::class);
        $this->artisan('templates:install', ['slug' => 'royal-burgundy'])->assertSuccessful();

        return InvitationTemplate::query()->where('slug', 'royal-burgundy')->firstOrFail();
    }
}
