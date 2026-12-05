<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use App\Services\Invitation\Ornaments;
use App\Services\Template\TemplateSchema;
use Database\Seeders\IllustrationSeeder;
use Database\Seeders\InvitationTemplateSeeder;
use Database\Seeders\TemplateCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Third design pack: a palace in layers (ornaments at different depths) with the door opening.
 */
class PalaceDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeded_template_layers_the_cover_and_opens_like_doors(): void
    {
        $template = $this->seededTemplate();

        $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

        $this->assertStringContainsString('inv-design-palace', $html);
        $this->assertStringContainsString('data-inv-depth-motion="both"', $html);
        $this->assertStringContainsString('data-inv-opening="doors"', $html);
        $this->assertStringContainsString('data-inv-open', $html);
        // Far to near on the cover: palace, gate, two pillars, curtain.
        foreach (['-3', '-1', '2', '4'] as $depth) {
            $this->assertStringContainsString('data-inv-depth="'.$depth.'"', $html);
        }
        $this->assertStringContainsString('inv-frame--arch', $html);
    }

    public function test_every_layer_image_ships_with_the_app(): void
    {
        $images = collect($this->seededTemplate()->schema['sections'])->pluck('ornaments')->flatten(1)->filter()->pluck('image')->unique();

        $this->assertCount(4, $images);
        $images->each(fn (string $image) => $this->assertFileExists(public_path(ltrim($image, '/'))));
    }

    public function test_the_stock_images_are_credited_even_when_branding_is_hidden(): void
    {
        $template = $this->seededTemplate();

        // The builder preview hides the "Made with" line; the credit stays.
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('admin.templates.builder.preview', $template))
            ->assertOk()
            ->assertDontSee(__('Made with'))
            ->assertSee('data-inv-credits', false)
            ->assertSee('https://www.freepik.com', false);

        // Other designs have no credit line.
        $classic = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover']]]);
        $this->get(route('templates.preview', $classic))->assertOk()->assertDontSee('data-inv-credits', false);
    }

    public function test_invitations_keep_the_design_and_its_layers(): void
    {
        $template = $this->seededTemplate();

        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Romeo & Juliet', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->assertSame('palace', $invitation->settings->design);

        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))
            ->assertOk()
            ->assertSee('ornament-palace-gate.webp', false)
            ->assertSee('data-inv-credits', false);
    }

    public function test_backdrop_layers_may_overhang_the_section_but_not_endlessly(): void
    {
        $max = config('invitation.ornament_options.max_width');

        $this->assertSame([200.0, (float) $max], array_column(app(Ornaments::class)->clean([
            ['image' => '/a.webp', 'width' => 200],
            ['image' => '/a.webp', 'width' => 999],
        ]), 'width'));

        $this->expectException(ValidationException::class);
        app(TemplateSchema::class)->validate(['schema' => ['sections' => [['type' => 'cover', 'ornaments' => [['image' => '/a.webp', 'depth' => 9]]]]]]);
    }

    private function seededTemplate(): InvitationTemplate
    {
        $this->seed([TemplateCategorySeeder::class, IllustrationSeeder::class, InvitationTemplateSeeder::class]);

        return InvitationTemplate::query()->where('slug', 'palace')->firstOrFail();
    }
}
