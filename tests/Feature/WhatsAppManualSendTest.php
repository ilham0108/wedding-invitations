<?php

namespace Tests\Feature;

use App\Enums\GuestInvitationStatus;
use App\Enums\InvitationStatus;
use App\Livewire\GuestTable;
use App\Livewire\WhatsAppManualSend;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\User;
use App\Services\Guest\GuestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\CreatesInvitations;
use Tests\TestCase;

/**
 * Sending one by one from the client's own WhatsApp (ManualSendService).
 */
class WhatsAppManualSendTest extends TestCase
{
    use CreatesInvitations, RefreshDatabase;

    private Invitation $invitation;

    private Guest $budi;

    private Guest $siti;

    protected function setUp(): void
    {
        parent::setUp();

        $this->invitation = $this->createInvitation(sections: ['cover', 'event']);
        $this->invitation->forceFill(['status' => InvitationStatus::Published, 'published_at' => now()])->save();
        $this->budi = Guest::factory()->for($this->invitation)->create(['name' => 'Budi', 'phone' => '6281234567890']);
        $this->siti = Guest::factory()->for($this->invitation)->create(['name' => 'Siti', 'phone' => null]);
    }

    public function test_the_button_opens_whatsapp_with_the_guests_own_message(): void
    {
        $html = $this->page()->assertSee('Budi')->assertDontSee('&quot;Siti&quot;', false)->html();
        $link = $this->whatsAppLink($html);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $link);
        $text = rawurldecode(explode('text=', $link)[1]);
        $this->assertStringContainsString('Budi', $text);
        $this->assertStringContainsString(app(GuestService::class)->personalUrl($this->budi, $this->invitation), $text);
    }

    public function test_sending_moves_to_the_next_guest_and_can_be_undone(): void
    {
        $page = $this->page()->call('sent', $this->budi->ulid);

        $this->assertSame(GuestInvitationStatus::Sent, $this->budi->fresh()->invitation_status);
        // A guest without a number: WhatsApp asks for the contact.
        $this->assertStringStartsWith('https://wa.me/?text=', $this->whatsAppLink($page->html()));

        $page->call('undo');
        $this->assertSame(GuestInvitationStatus::NotSent, $this->budi->fresh()->invitation_status);
        $this->assertStringContainsString('6281234567890', $this->whatsAppLink($page->html()));
    }

    public function test_skipped_guests_stay_unsent_and_survive_a_reload(): void
    {
        $this->page()->call('skip', $this->budi->ulid);

        $page = $this->page();
        $this->assertStringStartsWith('https://wa.me/?text=', $this->whatsAppLink($page->html()));
        $this->assertSame(GuestInvitationStatus::NotSent, $this->budi->fresh()->invitation_status);

        $page->call('skip', $this->siti->ulid)->assertSee(__('Everyone on this list is done.'))->call('restart');
        $this->assertStringContainsString('6281234567890', $this->whatsAppLink($page->html()));
    }

    public function test_a_reminder_round_keeps_the_status_of_opened_invitations(): void
    {
        $this->budi->update(['invitation_status' => GuestInvitationStatus::Sent]);
        $this->siti->update(['invitation_status' => GuestInvitationStatus::Opened]);

        $page = $this->page()->set('status', 'sent');
        $this->assertStringContainsString('6281234567890', $this->whatsAppLink($page->html()));
        $page->call('sent', $this->budi->ulid)->assertSee(__('Everyone on this list is done.'))->call('undo');

        $this->assertSame(GuestInvitationStatus::Sent, $this->budi->fresh()->invitation_status);
        $page->call('sent', $this->siti->ulid);
        $this->assertSame(GuestInvitationStatus::Opened, $this->siti->fresh()->invitation_status);
    }

    public function test_the_message_is_kept_and_checked(): void
    {
        $this->page()->set('message', 'Halo {{guest_name}}, buka {{invitation_url}}')->assertHasNoErrors();
        $this->assertStringContainsString('Halo Budi, buka', rawurldecode($this->whatsAppLink($this->page()->html())));

        $this->page()->set('message', 'Halo {{nama}}')->assertHasErrors('message');
        $this->assertSame('Halo {{guest_name}}, buka {{invitation_url}}', $this->invitation->settings()->value('manual_message'));
    }

    public function test_a_draft_invitation_cannot_be_sent(): void
    {
        $this->invitation->forceFill(['status' => InvitationStatus::Draft])->save();

        $page = $this->page()->assertSee(__('Publish the invitation first. Until then guests cannot open its link.'));
        $this->assertStringNotContainsString('https://wa.me/', $page->html());
        $page->call('sent', $this->budi->ulid);
        $this->assertSame(GuestInvitationStatus::NotSent, $this->budi->fresh()->invitation_status);
    }

    public function test_the_guest_list_sends_and_resends_to_one_guest(): void
    {
        $this->siti->update(['invitation_status' => GuestInvitationStatus::Opened]);
        $table = Livewire::actingAs($this->invitation->user)->test(GuestTable::class, ['invitationUlid' => $this->invitation->ulid])
            ->assertSeeHtml('href="https://wa.me/6281234567890?text=')
            ->assertSee(__('Send via WhatsApp to :name', ['name' => 'Budi']))
            ->assertSee(__('Send again via WhatsApp to :name', ['name' => 'Siti']));

        $table->call('sent', $this->budi->ulid)->assertSee(__('Marked as sent: :name', ['name' => 'Budi']));
        $this->assertSame(GuestInvitationStatus::Sent, $this->budi->fresh()->invitation_status);
        $table->call('undoSent')->assertDontSee(__('Marked as sent: :name', ['name' => 'Budi']));
        $this->assertSame(GuestInvitationStatus::NotSent, $this->budi->fresh()->invitation_status);

        // Sending again keeps the status, so there is nothing to undo.
        $table->call('sent', $this->siti->ulid)->assertSet('lastSent', null);
        $this->assertSame(GuestInvitationStatus::Opened, $this->siti->fresh()->invitation_status);

        $this->invitation->forceFill(['status' => InvitationStatus::Draft])->save();
        Livewire::test(GuestTable::class, ['invitationUlid' => $this->invitation->ulid])->assertDontSeeHtml('https://wa.me/');
    }

    public function test_only_the_owner_reaches_it(): void
    {
        $this->actingAs($this->invitation->user)->get(route('dashboard.whatsapp.manual', ['invitation' => $this->invitation->ulid]))
            ->assertOk()->assertSeeLivewire(WhatsAppManualSend::class);

        Livewire::actingAs(User::factory()->client()->create())
            ->test(WhatsAppManualSend::class, ['invitationUlid' => $this->invitation->ulid])
            ->assertForbidden();
    }

    private function page(): Testable
    {
        return Livewire::actingAs($this->invitation->user)->test(WhatsAppManualSend::class, ['invitationUlid' => $this->invitation->ulid]);
    }

    private function whatsAppLink(string $html): string
    {
        $this->assertSame(1, preg_match('#href="(https://wa\.me/[^"]*)"#', $html, $match));

        return html_entity_decode($match[1]);
    }
}
