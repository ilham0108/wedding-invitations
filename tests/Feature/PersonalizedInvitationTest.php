<?php

namespace Tests\Feature;

use App\Enums\GuestInvitationStatus;
use App\Enums\InvitationStatus;
use App\Models\Guest;
use App\Models\Invitation;
use App\Services\Guest\GuestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesInvitations;
use Tests\TestCase;

class PersonalizedInvitationTest extends TestCase
{
    use CreatesInvitations, RefreshDatabase;

    private function publishedInvitation(): Invitation
    {
        $invitation = $this->createInvitation(sections: ['cover', 'closing']);
        $invitation->forceFill(['status' => InvitationStatus::Published, 'published_at' => now()])->save();

        return $invitation;
    }

    public function test_a_token_link_sent_earlier_greets_the_guest_and_marks_it_opened(): void
    {
        $invitation = $this->publishedInvitation();
        $guest = Guest::factory()->for($invitation)->create(['name' => 'Mr. Robert']);

        $this->get('/invitation/'.$invitation->slug.'/'.$guest->token)
            ->assertOk()
            ->assertSee('Dear')
            ->assertSee('Mr. Robert')
            ->assertHeader('Cache-Control', 'no-store, private');

        $guest->refresh();
        $this->assertSame(GuestInvitationStatus::Opened, $guest->invitation_status);
        $this->assertNotNull($guest->opened_at);
    }

    public function test_a_link_shows_the_guests_name_and_a_short_code(): void
    {
        $invitation = $this->publishedInvitation();
        $guest = Guest::factory()->for($invitation)->create(['name' => 'Bpk. Budi Santoso']);
        $url = app(GuestService::class)->personalUrl($guest, $invitation);

        $this->assertMatchesRegularExpression('#/invitation/'.$invitation->slug.'/bpk-budi-santoso-[2-9a-z]{4}$#', $url);
        $this->get($url)->assertOk()->assertSee('Bpk. Budi Santoso');
        $this->get(dirname($url).'/'.strtoupper(basename($url)))->assertSee('Bpk. Budi Santoso');
        $this->assertSame(GuestInvitationStatus::Opened, $guest->fresh()->invitation_status);

        // Names without Latin letters still get a link.
        $this->assertStringStartsWith('tamu-', Guest::factory()->for($invitation)->create(['name' => '💐'])->linkKey());
    }

    public function test_the_code_only_opens_with_its_own_name_and_invitation(): void
    {
        $invitation = $this->publishedInvitation();
        $guest = Guest::factory()->for($invitation)->create(['name' => 'Budi Santoso']);

        $this->get("/invitation/{$invitation->slug}/siti-aminah-{$guest->link_code}")->assertOk()->assertDontSee('Budi Santoso');
        $this->get("/invitation/{$invitation->slug}/budi-santoso")->assertOk()->assertDontSee('Budi Santoso');
        $this->get("/invitation/{$this->publishedInvitation()->slug}/{$guest->linkKey()}")->assertOk()->assertDontSee('Budi Santoso');
        $this->assertNull($guest->fresh()->opened_at);
    }

    public function test_a_link_sent_before_a_rename_keeps_working(): void
    {
        $invitation = $this->publishedInvitation();
        $guest = Guest::factory()->for($invitation)->create(['name' => 'Budi Santosa']);
        $sent = $guest->linkKey();
        $guest->update(['name' => 'Budi Santoso']);

        $this->assertNotSame($sent, $guest->linkKey());
        $this->get("/invitation/{$invitation->slug}/{$sent}")->assertSee('Budi Santoso');
        $this->get("/invitation/{$invitation->slug}/{$guest->linkKey()}")->assertSee('Budi Santoso');
    }

    public function test_guessing_codes_for_a_name_is_stopped(): void
    {
        $invitation = $this->publishedInvitation();
        $guests = app(GuestService::class);
        $guest = Guest::factory()->for($invitation)->create(['name' => 'Budi Santoso']);
        $other = Guest::factory()->for($invitation)->create(['name' => 'Siti Aminah']);

        for ($i = 0; $i < 30; $i++) {
            // "0" and "1" never appear in a code.
            $this->assertNull($guests->findByLink($invitation, 'budi-santoso-0'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)));
        }

        $this->assertNull($guests->findByLink($invitation, $guest->linkKey()));
        $this->assertTrue($other->is($guests->findByLink($invitation, $other->linkKey())));

        $this->travel(61)->minutes();
        $this->assertTrue($guest->is($guests->findByLink($invitation, $guest->linkKey())));
    }

    public function test_personal_links_are_never_indexed_even_when_the_public_page_is(): void
    {
        $invitation = $this->publishedInvitation();
        $invitation->settings->update(['allow_search_indexing' => true]);
        $guest = Guest::factory()->for($invitation)->create(['name' => 'Mr. Robert']);

        $this->get('/invitation/'.$invitation->slug)->assertSee('<meta name="robots" content="index, follow">', false);
        $this->get('/invitation/'.$invitation->slug.'/'.$guest->token)->assertSee('noindex, nofollow', false);
    }

    public function test_guest_name_is_escaped(): void
    {
        $invitation = $this->publishedInvitation();
        $guest = Guest::factory()->for($invitation)->create(['name' => '<script>alert(1)</script>']);

        $this->get('/invitation/'.$invitation->slug.'/'.$guest->token)
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_unknown_or_foreign_tokens_show_the_generic_invitation(): void
    {
        $invitation = $this->publishedInvitation();
        $otherGuest = Guest::factory()->for($this->publishedInvitation())->create(['name' => 'Other Party Guest']);

        // Without a guest the cover greets "our honored guest".
        $this->get('/invitation/'.$invitation->slug.'/'.str_repeat('x', 32))
            ->assertOk()
            ->assertSee(__('Our honored guest'));

        $this->get('/invitation/'.$invitation->slug.'/'.$otherGuest->token)
            ->assertOk()
            ->assertDontSee('Other Party Guest');
    }

    public function test_deleted_guest_token_no_longer_personalizes(): void
    {
        $invitation = $this->publishedInvitation();
        $guest = Guest::factory()->for($invitation)->create(['name' => 'Removed Guest']);
        $guest->delete();

        $this->get('/invitation/'.$invitation->slug.'/'.$guest->token)
            ->assertOk()
            ->assertDontSee('Removed Guest');
    }

    public function test_personal_link_of_a_draft_invitation_is_not_found(): void
    {
        $invitation = $this->createInvitation();
        $guest = Guest::factory()->for($invitation)->create();

        $this->get('/invitation/'.$invitation->slug.'/'.$guest->token)->assertNotFound();
        $this->assertSame(GuestInvitationStatus::NotSent, $guest->fresh()->invitation_status);
    }
}
