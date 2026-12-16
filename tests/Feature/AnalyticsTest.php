<?php

namespace Tests\Feature;

use App\Enums\AnalyticsEvent;
use App\Enums\InvitationStatus;
use App\Models\AnalyticsEventRecord;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesInvitations;
use Tests\Concerns\InteractsWithPlans;
use Tests\TestCase;

/**
 * Phase 8 (rules.md sections 53-54): public invitation events and the invitation analytics dashboard.
 */
class AnalyticsTest extends TestCase
{
    use CreatesInvitations, InteractsWithPlans, RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private const TABLET = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1';

    private function published(array $sections = ['cover', 'rsvp', 'gallery']): Invitation
    {
        $invitation = $this->createInvitation(sections: $sections);
        $invitation->forceFill(['status' => InvitationStatus::Published, 'published_at' => now()])->save();

        return $invitation;
    }

    private function track(Invitation $invitation, string $event, string $agent = self::PHONE, string $ip = '10.0.0.1')
    {
        return $this->withHeader('User-Agent', $agent)->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('invitations.track', $invitation->slug), ['event' => $event]);
    }

    public function test_guest_events_are_stored_without_personal_data(): void
    {
        $invitation = $this->published();

        $this->track($invitation, 'invitation_view')->assertNoContent();
        $this->track($invitation, 'maps_click', self::TABLET, '10.0.0.2')->assertNoContent();

        $view = AnalyticsEventRecord::query()->where('event', 'invitation_view')->sole();
        $this->assertSame($invitation->id, $view->invitation_id);
        $this->assertSame('mobile', $view->device);
        $this->assertSame(16, strlen($view->visitor));
        $this->assertSame('tablet', AnalyticsEventRecord::query()->where('event', 'maps_click')->sole()->device);
        $this->assertSame(['id', 'invitation_id', 'event', 'visitor', 'device', 'created_at'], array_keys($view->getAttributes()));
    }

    public function test_unknown_and_server_only_events_are_refused(): void
    {
        $invitation = $this->published();

        $this->track($invitation, 'hack')->assertSessionHasErrors('event');
        $this->track($invitation, 'rsvp_submit')->assertSessionHasErrors('event');
        $this->assertSame(0, AnalyticsEventRecord::query()->count());
    }

    public function test_bots_link_previews_the_owner_and_unpublished_pages_are_not_counted(): void
    {
        $invitation = $this->published();

        $this->track($invitation, 'invitation_view', 'WhatsApp/2.23.20.0 A')->assertNoContent();
        $this->track($invitation, 'invitation_view', 'facebookexternalhit/1.1')->assertNoContent();
        $this->track($invitation, 'invitation_view', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->assertNoContent();
        $this->actingAs($invitation->user)->track($invitation, 'invitation_view')->assertNoContent();

        $draft = $this->createInvitation();
        $this->track($draft, 'invitation_view')->assertNoContent();

        $this->assertSame(0, AnalyticsEventRecord::query()->count());
    }

    public function test_a_saved_rsvp_is_recorded_by_the_server(): void
    {
        $invitation = $this->published();

        $this->withHeader('User-Agent', self::PHONE)
            ->post(route('invitations.rsvp', $invitation->slug), ['name' => 'Aunt May', 'attendance' => 'attending', 'number_of_guests' => 2])
            ->assertRedirect();

        $this->assertSame(AnalyticsEvent::RsvpSubmit, AnalyticsEventRecord::query()->sole()->event);
    }

    public function test_only_guests_pages_report_events(): void
    {
        $invitation = $this->published();
        $guest = $invitation->guests()->create(['name' => 'Budi', 'number_of_guests' => 1]);

        $this->get(route('invitations.public', $invitation->slug))
            ->assertSee('data-inv-track="'.route('invitations.track', $invitation->slug).'"', false)
            ->assertDontSee('data-inv-track-guest', false);
        $this->get(route('invitations.personal', [$invitation->slug, $guest->token]))->assertSee('data-inv-track-guest', false);
        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', ['invitation' => $invitation, 'embed' => 1]))
            ->assertDontSee('data-inv-track', false);
    }

    public function test_the_dashboard_shows_the_numbers_of_the_period(): void
    {
        $invitation = $this->published();
        $this->subscribe($invitation->user, ['analytics' => true]);
        $record = fn (string $event, string $visitor, string $device, $at) => AnalyticsEventRecord::query()->create([
            'invitation_id' => $invitation->id, 'event' => $event, 'visitor' => $visitor, 'device' => $device, 'created_at' => $at,
        ]);

        // Two visitors today (one twice), one yesterday, one long before the period.
        $record('invitation_view', 'aaaaaaaaaaaaaaaa', 'mobile', now());
        $record('invitation_view', 'aaaaaaaaaaaaaaaa', 'mobile', now());
        $record('invitation_view', 'bbbbbbbbbbbbbbbb', 'desktop', now());
        $record('invitation_view', 'aaaaaaaaaaaaaaaa', 'tablet', now()->subDay());
        $record('invitation_view', 'cccccccccccccccc', 'mobile', now()->subDays(60));
        $record('whatsapp_click', 'aaaaaaaaaaaaaaaa', 'mobile', now());
        $invitation->rsvps()->create(['name' => 'Aunt May', 'attendance' => 'attending', 'number_of_guests' => 1]);

        $this->actingAs($invitation->user)->get(route('dashboard.analytics.index', ['period' => '30']))
            ->assertOk()
            ->assertSeeInOrder(['Views', '4', 'Unique visitors', '3', 'RSVP', '1', 'RSVP conversion', '33.3%', 'WhatsApp clicks', '1'])
            ->assertSee('Mobile phone')
            ->assertSee('(50%)', false);

        $this->actingAs($invitation->user)->get(route('dashboard.analytics.index', ['period' => 'all']))
            ->assertSeeInOrder(['Views', '5']);
    }

    public function test_plans_without_analytics_see_what_it_offers(): void
    {
        $invitation = $this->published();
        $this->subscribe($invitation->user, ['analytics' => false]);

        $this->actingAs($invitation->user)->get(route('dashboard.analytics.index'))
            ->assertOk()
            ->assertSee('Analytics is not in your plan.')
            ->assertDontSee('Views by date');
    }

    public function test_old_events_are_pruned(): void
    {
        $invitation = $this->published();
        AnalyticsEventRecord::query()->create(['invitation_id' => $invitation->id, 'event' => 'invitation_view', 'created_at' => now()->subDays(AnalyticsEventRecord::PRUNE_AFTER_DAYS + 1)]);
        AnalyticsEventRecord::query()->create(['invitation_id' => $invitation->id, 'event' => 'invitation_view', 'created_at' => now()]);

        $this->artisan('model:prune', ['--model' => [AnalyticsEventRecord::class]]);

        $this->assertSame(1, AnalyticsEventRecord::query()->count());
    }

    public function test_other_users_never_see_an_invitation_they_do_not_own(): void
    {
        $invitation = $this->published();
        $stranger = User::factory()->client()->create();
        $this->subscribe($stranger, ['analytics' => true]);

        $this->actingAs($stranger)->get(route('dashboard.analytics.index', ['invitation' => $invitation->ulid]))
            ->assertOk()
            ->assertDontSee($invitation->title);
    }
}
