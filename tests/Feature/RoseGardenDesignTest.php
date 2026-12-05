<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Database\Seeders\TemplateCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fourth design pack: a rose greenhouse in layers with the envelope opening.
 */
class RoseGardenDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_cover_is_a_layered_rose_garden_that_opens_like_an_envelope(): void
    {
        $template = $this->installedTemplate();

        $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

        $this->assertStringContainsString('inv-design-rose-garden', $html);
        $this->assertStringContainsString('data-inv-depth-motion="both"', $html);
        $this->assertStringContainsString('data-inv-opening="envelope"', $html);
        foreach (['-3', '-1', '3', '4'] as $depth) {
            $this->assertStringContainsString('data-inv-depth="'.$depth.'"', $html);
        }
        $this->assertStringContainsString('data-inv-credits', $html);
    }

    public function test_the_open_button_is_never_under_a_front_layer_that_reaches_it(): void
    {
        $cover = collect($this->installedTemplate()->schema['sections'])->firstWhere('type', 'cover');

        // Only the hanging blossoms stay in front, at the top corners; everything that rises from the bottom is behind.
        $front = collect($cover['ornaments'])->where('layer', 'front');
        $this->assertSame(['ornament-hanging-blossom.webp'], $front->map(fn (array $o): string => basename($o['image']))->unique()->values()->all());
        $front->each(fn (array $o) => $this->assertSame('top', $o['anchor']));
    }

    public function test_every_layer_image_ships_with_the_app_and_invitations_keep_them(): void
    {
        $template = $this->installedTemplate();

        collect($template->schema['sections'])->pluck('ornaments')->flatten(1)->filter()->pluck('image')->unique()
            ->each(fn (string $image) => $this->assertFileExists(public_path(ltrim($image, '/'))));

        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Romeo & Juliet', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->assertSame('rose-garden', $invitation->settings->design);
    }

    private function installedTemplate(): InvitationTemplate
    {
        $this->seed(TemplateCategorySeeder::class);
        $this->artisan('templates:install', ['slug' => 'rose-garden'])->assertSuccessful();

        return InvitationTemplate::query()->where('slug', 'rose-garden')->firstOrFail();
    }
}
