<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use App\Livewire\UserDetail;
use App\Livewire\UserManager;
use App\Models\AuditLog;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesInvitations;
use Tests\Concerns\InteractsWithPlans;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use CreatesInvitations, InteractsWithPlans, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create();
    }

    private function published(User $owner): Invitation
    {
        $invitation = $this->createInvitation($owner);
        $invitation->forceFill(['status' => InvitationStatus::Published, 'published_at' => now()])->save();

        return $invitation;
    }

    public function test_only_admins_open_the_user_pages(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()->assertSeeLivewire(UserManager::class);
        $this->actingAs($this->admin)->get(route('admin.users.show', $client))->assertOk()->assertSeeLivewire(UserDetail::class)->assertSee($client->email);

        $this->actingAs($client)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.users.show', $this->admin))->assertForbidden();
    }

    public function test_the_list_searches_and_filters(): void
    {
        User::factory()->client()->create(['name' => 'Ana Lestari', 'email' => 'ana@example.test']);
        User::factory()->client()->create(['name' => 'Budi', 'email' => 'budi@example.test', 'status' => UserStatus::Suspended]);

        Livewire::actingAs($this->admin)->test(UserManager::class)
            ->assertSee('ana@example.test')
            ->assertSee('budi@example.test')
            ->set('search', 'lestari')
            ->assertSee('ana@example.test')
            ->assertDontSee('budi@example.test')
            ->set('search', '')
            ->set('status', 'suspended')
            ->assertSee('budi@example.test')
            ->assertDontSee('ana@example.test')
            ->set('status', '')
            ->set('role', 'super_admin')
            ->assertSee($this->admin->email)
            ->assertDontSee('ana@example.test');
    }

    public function test_the_user_page_shows_plan_and_invitations(): void
    {
        $client = User::factory()->client()->create();
        $invitation = $this->createInvitation($client);
        $this->subscribe($client, ['max_invitations' => 3]);

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $client])
            ->assertSee($invitation->title)
            ->assertSee('Suspend account');
    }

    public function test_suspending_signs_the_user_out_and_takes_invitations_offline(): void
    {
        $client = User::factory()->client()->create();
        $invitation = $this->published($client);

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $client])
            ->set('reason', 'Spam')
            ->call('suspend')
            ->assertDispatched('notify', type: 'success');

        $client->refresh();
        $this->assertSame(UserStatus::Suspended, $client->status);
        $this->assertNotNull($client->suspended_at);
        $this->assertSame('Spam', AuditLog::query()->where('action', 'user.suspended')->sole()->metadata['reason']);

        $this->get(route('invitations.public', $invitation->slug))->assertForbidden();
        $this->actingAs($client)->get(route('dashboard'))->assertRedirect(route('login'));

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $client])->call('activate');

        $this->assertTrue($client->fresh()->isActive());
        $this->get(route('invitations.public', $invitation->slug))->assertOk();
    }

    public function test_deleting_removes_invitations_for_good_and_frees_the_email(): void
    {
        $client = User::factory()->client()->create(['email' => 'klien@example.com']);
        $invitation = $this->published($client);
        Guest::factory()->for($invitation)->count(2)->create();
        $subscription = $this->subscribe($client);

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $client])
            ->assertSee('1 invitation, with its sections, photos, and music')
            ->assertSee('2 guests, with their personal links, RSVPs, and wishes')
            ->set('confirmPermanent', true)
            ->call('delete')
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted($client);
        $this->assertNull(Invitation::withTrashed()->find($invitation->id));
        $this->assertSame(0, Guest::withTrashed()->where('invitation_id', $invitation->id)->count());
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->fresh()->status);
        $this->assertNotSame('klien@example.com', User::withTrashed()->find($client->id)->email);
        $this->get(route('invitations.public', $invitation->slug))->assertNotFound();

        // The admin's audit entry still says whom they removed.
        $log = AuditLog::query()->where('action', 'user.deleted')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('klien@example.com', $log->metadata['email']);
        $this->assertSame(2, $log->metadata['guests']);
    }

    public function test_deleting_requires_ticking_the_confirmation(): void
    {
        $client = User::factory()->client()->create();
        $invitation = $this->published($client);

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $client])
            ->call('delete')
            ->assertHasErrors(['confirmPermanent' => 'accepted'])
            ->assertNoRedirect();

        $this->assertNotSoftDeleted($client);
        $this->assertNotNull($invitation->fresh());
    }

    public function test_admins_cannot_suspend_or_delete_themselves_or_other_admins(): void
    {
        $otherAdmin = User::factory()->superAdmin()->create();

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $this->admin])
            ->call('suspend')
            ->assertDispatched('notify', type: 'error');

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $otherAdmin])
            ->set('confirmPermanent', true)
            ->call('delete')
            ->assertDispatched('notify', type: 'error');

        $this->assertTrue($this->admin->fresh()->isActive());
        $this->assertNotSoftDeleted($otherAdmin);
    }

    public function test_clients_cannot_call_the_actions(): void
    {
        $client = User::factory()->client()->create();
        $other = User::factory()->client()->create();

        Livewire::actingAs($client)->test(UserDetail::class, ['user' => $other])->assertForbidden();
    }

    public function test_admins_give_replace_and_end_a_users_plan(): void
    {
        $client = User::factory()->client()->create();
        $premium = Plan::factory()->features(['analytics' => true])->create(['name' => 'Premium', 'is_free' => false]);
        $business = Plan::factory()->create(['name' => 'Business', 'is_free' => false]);

        $detail = Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $client]);

        $detail->assertSee('Give a plan')
            ->set('grantPlan', $premium->ulid)->set('grantDays', 14)->call('grantSubscription')
            ->assertHasNoErrors()
            ->assertSee('Replace the plan')
            ->assertSee('End subscription');

        $current = $client->subscriptions()->current()->sole();
        $this->assertSame($premium->id, $current->plan_id);
        $this->assertSame(14, (int) round(now()->diffInDays($current->ends_at)));
        $log = AuditLog::query()->where('action', 'subscription.granted')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($client->email, $log->metadata['user']);

        $detail->set('grantPlan', $business->ulid)->set('grantDays', 30)->call('grantSubscription');
        $this->assertSame($business->id, $client->subscriptions()->current()->sole()->plan_id);
        $this->assertSame(SubscriptionStatus::Cancelled, $current->fresh()->status);

        $detail->call('cancelSubscription');
        $this->assertNull($client->subscriptions()->current()->first());
        $this->assertSame($this->admin->id, AuditLog::query()->where('action', 'subscription.cancelled')->sole()->user_id);
    }

    public function test_free_plans_and_bad_lengths_cannot_be_given(): void
    {
        $client = User::factory()->client()->create();
        $free = Plan::factory()->create(['is_free' => true]);
        $paid = Plan::factory()->create(['is_free' => false]);

        Livewire::actingAs($this->admin)->test(UserDetail::class, ['user' => $client])
            ->set('grantPlan', $free->ulid)->call('grantSubscription')->assertHasErrors('grantPlan')
            ->set('grantPlan', $paid->ulid)->set('grantDays', 0)->call('grantSubscription')->assertHasErrors('grantDays');

        $this->assertSame(0, $client->subscriptions()->count());
    }
}
