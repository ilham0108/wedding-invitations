<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesInvitations;
use Tests\Concerns\InteractsWithPlans;
use Tests\TestCase;

/**
 * Page guides (config/tours.php): every tour's page carries the tour and every part its steps point at, a tour starts
 * by itself only until it is closed, and the help menu offers it again.
 */
class PageTourTest extends TestCase
{
    use CreatesInvitations, InteractsWithPlans, RefreshDatabase;

    private function client(): array
    {
        $invitation = $this->createInvitation(sections: ['cover', 'rsvp']);
        $invitation->forceFill(['status' => InvitationStatus::Published, 'published_at' => now()])->save();
        $invitation->guests()->create(['name' => 'Budi', 'number_of_guests' => 1]);
        $this->subscribe($invitation->user, ['analytics' => true, 'max_guests' => null, 'max_whatsapp_messages' => 100]);

        return [$invitation->user, $invitation];
    }

    /**
     * @return array<string, array{0: User, 1: string}>
     */
    private function pages(): array
    {
        [$client, $invitation] = $this->client();
        $admin = User::factory()->superAdmin()->create();

        return [
            'invitations' => [$client, route('dashboard.invitations.index')],
            'guests' => [$client, route('dashboard.guests.index')],
            'whatsapp' => [$client, route('dashboard.whatsapp.index')],
            'rsvp' => [$client, route('dashboard.rsvp.index')],
            'analytics' => [$client, route('dashboard.analytics.index')],
            'subscription' => [$client, route('dashboard.subscription.index')],
            'template-builder' => [$admin, route('admin.templates.builder', InvitationTemplate::query()->findOrFail($invitation->invitation_template_id))],
        ];
    }

    public function test_every_tour_page_has_the_tour_and_all_its_parts(): void
    {
        $pages = $this->pages();
        $this->assertSame(array_keys(config('tours')), array_keys($pages), 'Every tour in config/tours.php needs a page here.');

        foreach ($pages as $name => [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('x-data="pageTour(', $html, "[{$name}]");
            $this->assertStringContainsString('Guide: this page', $html, "[{$name}]");

            foreach (config("tours.{$name}.steps") as $step) {
                $this->assertStringContainsString('data-tour="'.$step['target'].'"', $html, "[{$name}] missing {$step['target']}");
            }
        }
    }

    public function test_a_tour_starts_by_itself_until_it_is_closed(): void
    {
        [$client] = $this->client();
        // @js() writes quotes as \u0022; built in two parts so the code style fixer leaves it alone.
        $quote = '\\'.'u0022';
        $auto = fn (bool $on): string => $quote.'autoStart'.$quote.':'.($on ? 'true' : 'false');

        $this->actingAs($client)->get(route('dashboard.guests.index'))->assertSee($auto(true), false);

        $this->actingAs($client)->post(route('dashboard.onboarding.seen', 'guests'))->assertNoContent();
        $this->actingAs($client)->post(route('dashboard.onboarding.seen', 'guests'))->assertNoContent();

        $this->assertSame(['guests'], $client->fresh()->tours_seen);
        $this->actingAs($client)->get(route('dashboard.guests.index'))
            ->assertSee($auto(false), false)
            ->assertSee('Guide: this page');
        $this->actingAs($client)->get(route('dashboard.rsvp.index'))->assertSee($auto(true), false);
    }

    public function test_unknown_guides_are_refused_and_pages_without_a_tour_show_none(): void
    {
        [$client] = $this->client();

        $this->actingAs($client)->post(route('dashboard.onboarding.seen', 'nope'))->assertNotFound();
        $this->actingAs($client)->get(route('dashboard'))->assertDontSee('x-data="pageTour(', false)->assertDontSee('Guide: this page');
    }

    public function test_the_editor_keeps_its_own_tour(): void
    {
        [$client, $invitation] = $this->client();

        $this->actingAs($client)->get(route('dashboard.invitations.edit', $invitation))
            ->assertOk()
            ->assertSee('x-data="editorTour(', false)
            ->assertSee('start-editor-tour', false);
        $this->assertInstanceOf(Invitation::class, $invitation);
    }
}
