<?php

namespace Tests\Feature;

use App\Livewire\SectionSettings;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationRenderer;
use App\Services\Invitation\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Countdown field "target_event": the countdown counts to the earliest event, or to the one chosen in the Events list.
 */
class CountdownTargetTest extends TestCase
{
    use RefreshDatabase;

    private const EVENTS = [
        ['title' => 'Akad Nikah', 'date' => '2027-06-12', 'start_time' => '08:00'],
        ['title' => 'Resepsi', 'date' => '2027-06-13', 'start_time' => '11:00'],
        ['title' => 'Ngunduh Mantu', 'date' => '', 'start_time' => ''],
    ];

    private function invitation(mixed $target)
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover', 'countdown', 'event']]]);
        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);
        $invitation->sections()->where('type', 'event')->update(['configuration' => ['heading' => 'Acara', 'events' => self::EVENTS]]);

        if ($target !== null) {
            $countdown = $invitation->sections()->where('type', 'countdown')->first();
            $countdown->update(['configuration' => [...$countdown->configuration, 'target_event' => $target]]);
        }

        return $invitation->fresh();
    }

    private function target(mixed $choice): string
    {
        return app(InvitationRenderer::class)->forInvitation($this->invitation($choice), isPreview: true)->countdownTarget->format('Y-m-d H:i');
    }

    public function test_it_counts_to_the_earliest_event_unless_another_is_chosen(): void
    {
        $this->assertSame('2027-06-12 08:00', $this->target(null));
        $this->assertSame('2027-06-12 08:00', $this->target('earliest'));
        $this->assertSame('2027-06-13 11:00', $this->target('2'));
    }

    public function test_a_chosen_event_without_a_date_falls_back_to_the_earliest(): void
    {
        $this->assertSame('2027-06-12 08:00', $this->target('3'));
        $this->assertSame('2027-06-12 08:00', $this->target('9'));
    }

    public function test_the_editor_lists_the_events_by_title(): void
    {
        $invitation = $this->invitation(null);

        Livewire::actingAs($invitation->user)->test(SectionSettings::class, [
            'invitationUlid' => $invitation->ulid,
            'sectionUlid' => $invitation->sections()->where('type', 'countdown')->value('ulid'),
        ])
            ->assertSee('Count down to')
            ->assertSee('Earliest event')
            ->assertSeeInOrder(['Akad Nikah', 'Resepsi', 'Ngunduh Mantu'])
            ->assertDontSee('<option value="4">', false)
            ->set('config.target_event', '2')
            ->assertHasNoErrors()
            ->set('config.target_event', '11')
            ->assertHasErrors('config.target_event');
    }
}
