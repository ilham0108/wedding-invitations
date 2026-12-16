<?php

namespace Tests\Feature;

use App\Livewire\SectionSettings;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use App\Services\WhatsApp\MessageRenderer;
use App\Support\FieldVisibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Event field "until_finished": "08.00 – Until finished" instead of an end time, in every design and layout.
 */
class EventUntilFinishedTest extends TestCase
{
    use RefreshDatabase;

    private const EVENT = ['title' => 'Resepsi', 'date' => '2027-06-12', 'start_time' => '08:00', 'end_time' => '14:00', 'until_finished' => true];

    public function test_every_design_and_layout_prints_until_finished_instead_of_the_end_time(): void
    {
        $cases = [['classic', 'cards'], ['classic', 'list'], ['classic', 'centered'], ['botanical-cream', 'cards'], ['mocha-glass', 'cards']];

        foreach ($cases as [$design, $variant]) {
            $template = InvitationTemplate::factory()->create([
                'design' => $design,
                'schema' => ['sections' => ['cover', ['type' => 'event', 'variant' => $variant]]],
                'default_configuration' => ['event' => ['events' => [self::EVENT]]],
            ]);

            $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

            $this->assertStringContainsString('Until finished', $html, "[{$design} {$variant}]");
            $this->assertStringNotContainsString('14:00', $html, "[{$design} {$variant}]");
            $this->assertStringNotContainsString('14.00', $html, "[{$design} {$variant}]");
        }
    }

    public function test_the_end_time_field_hides_while_until_finished_is_on(): void
    {
        $field = collect(config('invitation.fields.event'))->firstWhere('key', 'events')['fields'];
        $endTime = collect($field)->firstWhere('key', 'end_time');

        $shown = fn (array $event): bool => FieldVisibility::shown($endTime, ['events' => [$event]], 'events.0.end_time', 'cards', []);

        $this->assertFalse($shown(['until_finished' => true]));
        $this->assertTrue($shown(['until_finished' => false]));
        $this->assertTrue($shown([]));
    }

    public function test_whatsapp_messages_say_until_finished(): void
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover', 'event']]]);
        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);
        $invitation->sections()->where('type', 'event')->update(['configuration' => ['events' => [self::EVENT]]]);

        $this->assertSame('08:00 – Until finished', app(MessageRenderer::class)->eventContext($invitation)['event_time']);
    }

    public function test_clients_switch_it_on_in_the_editor(): void
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover', 'event']]]);
        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);
        $invitation->sections()->where('type', 'event')->update(['configuration' => ['events' => [[...self::EVENT, 'until_finished' => false]]]]);

        Livewire::actingAs($invitation->user)->test(SectionSettings::class, [
            'invitationUlid' => $invitation->ulid,
            'sectionUlid' => $invitation->sections()->where('type', 'event')->value('ulid'),
        ])
            ->assertSee('Until finished (no end time)')
            ->assertSee('End time')
            ->set('config.events.0.until_finished', true)
            ->assertHasNoErrors()
            ->assertDontSee('End time');

        $this->assertTrue($invitation->sections()->where('type', 'event')->value('configuration')['events'][0]['until_finished']);
    }
}
