<?php

namespace Tests\Feature;

use App\Livewire\TemplateBuilder;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Decoration "opening": the cover opens in 3D when the guest taps its open button (resources/js/cover-opening.js).
 */
class CoverOpeningTest extends TestCase
{
    use RefreshDatabase;

    /** Design => the mark on its cover's open button that cover-opening.js (or the design's own script) listens to. */
    private const OPENERS = ['classic' => 'data-inv-open', 'botanical-cream' => 'data-inv-open', 'mocha-glass' => 'data-mg-open'];

    public function test_every_design_has_an_open_button_the_opening_can_follow(): void
    {
        foreach (self::OPENERS as $design => $mark) {
            $html = $this->page($design, ['opening' => 'doors']);

            $this->assertStringContainsString('data-inv-opening="doors"', $html, "[{$design}]");
            $this->assertMatchesRegularExpression('/<(button|a)\b[^>]*\b'.$mark.'\b/', $html, "[{$design}]");
        }
    }

    public function test_there_is_no_opening_unless_the_template_picks_one(): void
    {
        $this->assertStringContainsString('data-inv-opening="none"', $this->page('classic', []));
        $this->assertStringContainsString('data-inv-opening="none"', $this->page('classic', ['opening' => 'explode']));
    }

    public function test_template_cards_stay_a_still_page(): void
    {
        $template = $this->template('classic', ['opening' => 'flip']);

        $this->get(route('templates.card', $template))->assertOk()->assertSee('data-inv-opening="none"', false);
    }

    public function test_the_builder_changes_the_opening_in_place_and_invitations_keep_it(): void
    {
        $template = $this->template('classic', []);

        Livewire::actingAs(User::factory()->superAdmin()->create())->test(TemplateBuilder::class, ['template' => $template])
            ->set('panel', 'theme')
            ->assertSee('Plays when guests tap the open button on the cover.')
            ->call('setDecoration', 'opening', 'envelope')
            ->assertDispatched('template-preview-patch', patch: ['kind' => 'attributes', 'attributes' => ['data-inv-opening' => 'envelope']])
            ->call('setDecoration', 'opening', 'spin')
            ->assertSet('decoration.opening', 'envelope')
            ->call('save');

        $this->assertSame(['opening' => 'envelope'], $template->fresh()->decoration);

        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template->fresh(), [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))
            ->assertSee('data-inv-opening="envelope"', false);
    }

    /**
     * @param  array<string, string>  $decoration
     */
    private function page(string $design, array $decoration): string
    {
        return $this->get(route('templates.preview', $this->template($design, $decoration)))->assertOk()->getContent();
    }

    /**
     * @param  array<string, string>  $decoration
     */
    private function template(string $design, array $decoration): InvitationTemplate
    {
        return InvitationTemplate::factory()->create([
            'design' => $design,
            'decoration' => $decoration,
            'schema' => ['sections' => ['cover', 'greeting', 'closing']],
        ]);
    }
}
