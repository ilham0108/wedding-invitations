<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Livewire\InvitationEditor;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesInvitations;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use CreatesInvitations, RefreshDatabase;

    /** The guide's Alpine data is written with @js: JSON.parse('...') with each quote escaped as backslash, u, 0022. */
    private function flag(string $key, bool $value): string
    {
        $quote = '\\'.'u0022';

        return $quote.$key.$quote.':'.($value ? 'true' : 'false');
    }

    public function test_the_welcome_guide_opens_by_itself_for_a_new_account_only_until_closed(): void
    {
        $user = User::factory()->client()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Four steps until your invitation reaches your guests')
            ->assertSee($this->flag('open', true), false);

        $this->actingAs($user)->post(route('dashboard.onboarding.seen', 'welcome'))->assertNoContent();
        $this->assertNotNull($user->refresh()->onboarding_seen_at);

        // Still there for the help menu, but closed.
        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Four steps until your invitation reaches your guests')
            ->assertSee($this->flag('open', false), false);
    }

    public function test_accounts_that_already_have_an_invitation_are_not_interrupted(): void
    {
        $invitation = $this->createInvitation();

        $this->actingAs($invitation->user)->get('/dashboard')->assertSee($this->flag('open', false), false);
    }

    public function test_steps_are_ticked_from_the_accounts_real_data(): void
    {
        $invitation = $this->createInvitation();
        $user = $invitation->user;

        $this->actingAs($user)->get('/dashboard')->assertSeeInOrder(['done!', 'Open the editor'], false);

        Guest::factory()->for($invitation)->create();
        $invitation->forceFill(['status' => InvitationStatus::Published, 'published_at' => now()])->save();
        $user->forceFill(['editor_tour_seen_at' => now()])->save();

        $html = $this->actingAs($user)->get('/dashboard')->getContent();
        $this->assertSame(4, substr_count($html, 'done!'));
        $this->assertStringNotContainsString('Open the editor', $html);
    }

    public function test_only_known_guides_can_be_marked_and_guests_cannot(): void
    {
        $user = User::factory()->client()->create();

        $this->actingAs($user)->post('/dashboard/onboarding/anything/seen')->assertNotFound();
        auth()->logout();
        $this->post(route('dashboard.onboarding.seen', 'welcome'))->assertRedirect(route('login'));
    }

    public function test_the_editor_tour_starts_by_itself_until_it_is_seen(): void
    {
        $invitation = $this->createInvitation();
        $user = $invitation->user;

        Livewire::actingAs($user)->test(InvitationEditor::class, ['invitation' => $invitation])
            ->assertSee('Skip the guide')
            ->assertSee($this->flag('autoStart', true), false);

        $this->actingAs($user)->post(route('dashboard.onboarding.seen', 'editor'))->assertNoContent();

        Livewire::actingAs($user->refresh())->test(InvitationEditor::class, ['invitation' => $invitation])
            ->assertSee($this->flag('autoStart', false), false);
    }

    public function test_the_help_menu_offers_the_guides_on_the_client_dashboard_only(): void
    {
        $this->actingAs(User::factory()->client()->create())->get('/dashboard')->assertSee('Guide: making an invitation');
        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin')->assertDontSee('Guide: making an invitation')->assertSee('Contact support');
    }
}
