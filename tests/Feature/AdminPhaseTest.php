<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\SectionSettings;
use App\Livewire\TemplateBuilder;
use App\Models\AuditLog;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Concerns\CreatesInvitations;
use Tests\Concerns\InteractsWithPlans;
use Tests\TestCase;

/**
 * Phase 9 (rules.md sections 60 and 63): the admin dashboard's figures and charts, and "invitation.updated" in the
 * audit log.
 */
class AdminPhaseTest extends TestCase
{
    use CreatesInvitations, InteractsWithPlans, RefreshDatabase;

    public function test_the_admin_dashboard_shows_the_platform_figures_and_charts(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $client = User::factory()->client()->create();
        $invitation = $this->createInvitation($client);
        $invitation->guests()->create(['name' => 'Budi', 'number_of_guests' => 1]);
        $this->subscribe($client, ['analytics' => true]);
        Order::factory()->create(['user_id' => $client->id, 'status' => OrderStatus::Paid, 'paid_at' => now(), 'amount' => 149000]);
        Order::factory()->create(['user_id' => $client->id, 'status' => OrderStatus::Paid, 'paid_at' => now()->subMonths(3), 'amount' => 99000]);
        Order::factory()->create(['user_id' => $client->id, 'status' => OrderStatus::Pending, 'amount' => 500000]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Users', '2', 'Active subscriptions', '1', 'Invitations', '1', 'Published invitations', '0', 'Guests', '1'])
            ->assertSee('Rp 248.000')
            ->assertSee('This month: Rp 149.000')
            ->assertSee('New users')
            ->assertSee('New invitations')
            ->assertSee('New paid subscriptions')
            ->assertDontSee('Rp 748.000');
    }

    public function test_the_owners_edits_are_noted_at_most_once_an_hour(): void
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover', 'closing']]]);
        $owner = User::factory()->client()->create();
        $invitation = app(InvitationService::class)->createFromTemplate($owner, $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);
        $this->assertSame(0, AuditLog::query()->where('action', 'invitation.updated')->count());
        Cache::forget("audit:invitation-updated:{$invitation->id}");

        $this->travel(2)->minutes();
        $settings = Livewire::actingAs($owner)->test(SectionSettings::class, [
            'invitationUlid' => $invitation->ulid,
            'sectionUlid' => $invitation->sections()->where('type', 'closing')->value('ulid'),
        ]);
        $settings->set('config.heading', 'Terima kasih');
        $settings->set('config.heading', 'Terima kasih banyak');

        $log = AuditLog::query()->where('action', 'invitation.updated')->sole();
        $this->assertSame($owner->id, $log->user_id);
        $this->assertSame('section', $log->metadata['part']);

        // An admin carrying the template over is its own entry, not an edit by the owner.
        Cache::forget("audit:invitation-updated:{$invitation->id}");
        Livewire::actingAs(User::factory()->superAdmin()->create())->test(TemplateBuilder::class, ['template' => $template])->call('applyToInvitations');
        $this->assertSame(1, AuditLog::query()->where('action', 'invitation.updated')->count());
    }
}
