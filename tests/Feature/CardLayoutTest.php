<?php

namespace Tests\Feature;

use App\Enums\IllustrationCategory;
use App\Livewire\TemplateBuilder;
use App\Livewire\TemplateSectionContent;
use App\Models\Illustration;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Database\Seeders\IllustrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Card layout (decoration "section_layout" = cards), card tilt, the 3D card entrance and falling particles.
 */
class CardLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_card_layout_puts_the_frame_and_safe_area_on_the_page(): void
    {
        $frame = $this->frame();
        $html = $this->page([
            'section_layout' => 'cards', 'card_frame' => 'image', 'card_frame_image' => $frame->ulid,
            'card_safe_top' => '34', 'card_safe_side' => '12', 'card_safe_bottom' => '22', 'card_page' => 'primary',
        ]);

        $this->assertStringContainsString('data-inv-layout="cards"', $html);
        $this->assertStringContainsString('data-inv-card-page="primary"', $html);
        $this->assertStringContainsString('--inv-card-frame: url(&quot;/illustrations/card-arch-gold.svg&quot;)', $html);
        $this->assertStringContainsString('--inv-card-safe-top: 34; --inv-card-safe-side: 12; --inv-card-safe-bottom: 22; --inv-card-band: 50', $html);
    }

    public function test_flowing_pages_and_designs_with_their_own_page_keep_no_cards(): void
    {
        $this->assertStringContainsString('data-inv-layout="flow"', $this->page([]));
        $this->assertStringContainsString('data-inv-layout="flow"', $this->page(['section_layout' => 'cards'], 'mocha-glass'));
        $this->assertStringNotContainsString('--inv-card-safe-top', $this->page(['section_layout' => 'cards'], 'mocha-glass'));
    }

    public function test_a_missing_frame_image_leaves_the_cards_without_a_frame(): void
    {
        $html = $this->page(['section_layout' => 'cards', 'card_frame' => 'image', 'card_frame_image' => '01hzzzzzzzzzzzzzzzzzzzzzzz']);

        $this->assertStringContainsString('data-inv-layout="cards"', $html);
        $this->assertStringNotContainsString('--inv-card-frame', $html);
    }

    public function test_a_section_takes_its_own_frame_none_or_more_room_above(): void
    {
        $html = $this->page(['section_layout' => 'cards'], 'classic', [
            'quote' => ['card_frame_style' => 'none'],
            'closing' => ['card_frame_style' => 'image', 'card_frame' => '/illustrations/card-arch-gold.svg', 'card_safe_top' => 48, 'card_safe_side' => 12, 'card_frame_band' => 70],
            'greeting' => ['card_frame_style' => 'image', 'card_frame' => 'javascript:alert(1)'],
        ]);

        $this->assertMatchesRegularExpression('/data-section="quote"[^>]*style="[^"]*--inv-card-frame: none;/', $html);
        $this->assertMatchesRegularExpression('/data-section="closing"[^>]*style="[^"]*--inv-card-frame: url\(&quot;\/illustrations\/card-arch-gold.svg&quot;\); --inv-card-safe-top: 48; --inv-card-safe-side: 12; --inv-card-band: 70;/', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
    }

    public function test_a_section_with_its_own_frame_picture_stays_framed_in_the_flowing_layout(): void
    {
        $html = $this->page([], 'classic', [
            'closing' => ['card_frame_style' => 'image', 'card_frame' => '/illustrations/card-arch-gold.svg', 'card_safe_top' => 9],
            'quote' => ['card_frame_style' => 'none'],
            'greeting' => ['card_frame_style' => 'image', 'card_frame' => 'javascript:alert(1)'],
        ]);

        $this->assertStringContainsString('data-inv-layout="flow"', $html);
        $this->assertMatchesRegularExpression('/data-section="closing"[^>]*data-inv-own-frame/', $html);
        // No frame, or an unsafe one, leaves the section as it is.
        $this->assertDoesNotMatchRegularExpression('/data-section="(quote|greeting)"[^>]*data-inv-own-frame/', $html);
        $this->assertSame(1, substr_count($html, 'data-inv-own-frame'));

        // Designs with their own page frame do not offer section frames.
        $this->assertStringNotContainsString('data-inv-own-frame', $this->page([], 'mocha-glass', ['closing' => ['card_frame_style' => 'image', 'card_frame' => '/illustrations/card-arch-gold.svg']]));
    }

    public function test_motion_attributes_follow_the_decoration_and_still_pages_stay_still(): void
    {
        $decoration = ['section_layout' => 'cards', 'depth_motion' => 'tilt', 'card_tilt' => 'on', 'particles' => 'both', 'animation' => 'card3d'];
        $html = $this->page($decoration);

        $this->assertStringContainsString('data-inv-card-tilt="on"', $html);
        $this->assertStringContainsString('data-inv-particles="both"', $html);
        $this->assertStringContainsString('data-inv-animation="card3d"', $html);

        $card = $this->get(route('templates.card', $this->template($decoration)))->assertOk()->getContent();
        $this->assertStringContainsString('data-inv-card-tilt="off"', $card);
        $this->assertStringContainsString('data-inv-particles="none"', $card);

        $this->assertStringContainsString('data-inv-particles="none"', $this->page(['particles' => 'confetti']));
    }

    public function test_the_builder_sets_the_card_layout_and_only_library_frames(): void
    {
        $frame = $this->frame();
        $ornament = Illustration::query()->where('category', IllustrationCategory::Ornament)->firstOrFail();
        $template = $this->template([]);

        $component = Livewire::actingAs(User::factory()->superAdmin()->create())->test(TemplateBuilder::class, ['template' => $template])
            ->set('panel', 'theme')
            ->assertSee('Section layout')
            ->assertDontSee('Space for the content')
            ->call('setDecoration', 'section_layout', 'cards')
            ->assertSee('Space for the content')
            ->call('setDecoration', 'card_frame', 'image')
            ->call('setDecoration', 'card_frame_image', $frame->ulid)
            ->assertSet('decoration.card_frame', 'none')
            ->set('cardFramePicker', true)
            ->assertSee($frame->name)
            ->call('chooseCardFrame', $frame->ulid)
            ->assertSet('decoration.card_frame', 'image')
            ->call('setDecoration', 'card_safe_top', '40')
            ->call('setDecoration', 'card_safe_top', '75')
            ->assertSet('decoration.card_safe_top', '40')
            ->call('setDecoration', 'depth_motion', 'tilt')
            ->assertSee('Cards turn with the tilt too')
            ->call('setDecoration', 'card_tilt', 'on')
            ->call('setDecoration', 'particles', 'petals')
            ->call('setDecoration', 'animation', 'card3d');

        $component->call('save');

        // An ornament is not a card frame.
        Livewire::actingAs(User::factory()->superAdmin()->create())->test(TemplateBuilder::class, ['template' => $template->fresh()])
            ->call('chooseCardFrame', $ornament->ulid)
            ->assertNotFound();

        $decoration = $template->fresh()->decoration;
        $this->assertSame(['cards', 'image', $frame->ulid, '40', 'on', 'petals', 'card3d'], [
            $decoration['section_layout'], $decoration['card_frame'], $decoration['card_frame_image'], $decoration['card_safe_top'],
            $decoration['card_tilt'], $decoration['particles'], $decoration['animation'],
        ]);

        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template->fresh(), [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))
            ->assertSee('data-inv-layout="cards"', false)
            ->assertSee('card-arch-gold.svg', false);
    }

    public function test_section_frame_fields_show_on_the_classic_page_in_either_layout(): void
    {
        $admin = User::factory()->superAdmin()->create();

        foreach ([['cards', 'classic', true], ['flow', 'classic', true], ['cards', 'mocha-glass', false]] as [$layout, $design, $shown]) {
            $component = Livewire::actingAs($admin)->test(TemplateSectionContent::class, [
                'templateUlid' => $this->template(['section_layout' => $layout], $design)->ulid, 'type' => 'quote', 'group' => 'default_configuration',
            ]);

            $shown ? $component->assertSee('Card frame') : $component->assertDontSee('Card frame');
        }
    }

    private function frame(): Illustration
    {
        $this->seed(IllustrationSeeder::class);

        return Illustration::query()->where('category', IllustrationCategory::Card)->firstOrFail();
    }

    /**
     * @param  array<string, string>  $decoration
     * @param  array<string, array<string, mixed>>  $defaults
     */
    private function page(array $decoration, string $design = 'classic', array $defaults = []): string
    {
        return $this->get(route('templates.preview', $this->template($decoration, $design, $defaults)))->assertOk()->getContent();
    }

    /**
     * @param  array<string, string>  $decoration
     * @param  array<string, array<string, mixed>>  $defaults
     */
    private function template(array $decoration, string $design = 'classic', array $defaults = []): InvitationTemplate
    {
        return InvitationTemplate::factory()->create([
            'design' => $design,
            'decoration' => $decoration,
            'schema' => ['sections' => ['cover', 'greeting', 'quote', 'closing']],
            'default_configuration' => $defaults,
        ]);
    }
}
