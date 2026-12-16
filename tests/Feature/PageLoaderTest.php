<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The loading screen (invitation.partials.page-loader): for guests and the public template preview, never in the
 * frames the editors reload on every change, the marketing demo, or the still template cards.
 */
class PageLoaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_wait_on_the_loading_screen(): void
    {
        $invitation = Invitation::factory()->published()->create();

        $html = $this->get(route('invitations.public', $invitation->slug))->assertOk()->getContent();

        $this->assertStringContainsString('data-inv-loader', $html);
        $this->assertStringContainsString("classList.add('inv-js', 'inv-loading')", $html);
        $this->assertStringContainsString('Preparing the invitation…', $html);
    }

    public function test_the_public_template_preview_has_it_but_the_embedded_demo_does_not(): void
    {
        $template = InvitationTemplate::factory()->create();

        $this->get(route('templates.preview', $template))->assertOk()->assertSee('data-inv-loader', false);
        $this->get(route('templates.preview', [$template, 'embed' => 1]))->assertOk()->assertDontSee('data-inv-loader', false)->assertDontSee('inv-loading', false);
    }

    public function test_the_builder_preview_and_template_cards_never_show_it(): void
    {
        $template = InvitationTemplate::factory()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('admin.templates.builder.preview', $template))
            ->assertOk()
            ->assertDontSee('data-inv-loader', false);

        $this->get(route('templates.card', $template))->assertOk()->assertDontSee('data-inv-loader', false);
    }

    public function test_only_the_editors_frames_scroll_without_opening_the_cover(): void
    {
        $template = InvitationTemplate::factory()->create();
        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);
        $off = 'data-inv-cover-lock="off"';

        $this->actingAs($invitation->user)->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))->assertSee($off, false);
        $this->actingAs($invitation->user)->get(route('dashboard.invitations.preview', $invitation))->assertDontSee($off, false);
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.templates.builder.preview', $template))->assertSee($off, false);
        $this->get(route('templates.preview', $template))->assertDontSee($off, false);
    }
}
