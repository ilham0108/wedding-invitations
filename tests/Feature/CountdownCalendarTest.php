<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use App\Support\EventCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Countdown layout "calendar": the month of the event with its date marked, in every design.
 */
class CountdownCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_month_starts_on_the_right_weekday_and_marks_the_event_day(): void
    {
        $month = EventCalendar::month(CarbonImmutable::parse('2026-10-30 08:00', 'Asia/Jakarta'));

        $this->assertSame('Oktober 2026', $month['month']);
        $this->assertSame(['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'], array_column($month['weekdays'], 'short'));
        // 1 October 2026 is a Thursday: four empty cells first.
        $this->assertSame([null, null, null, null], array_slice($month['weeks'][0], 0, 4));
        $this->assertSame(1, $month['weeks'][0][4]['day']);
        $this->assertCount(5, $month['weeks']);
        $this->assertTrue($month['weeks'][4][5]['event']);
        $this->assertSame(30, $month['weeks'][4][5]['day']);
        $this->assertSame('Jumat, 30 Oktober 2026', $month['weeks'][4][5]['label']);
        $this->assertTrue($month['weeks'][1][0]['sunday']);
    }

    public function test_weeks_can_start_on_monday_in_english(): void
    {
        $month = EventCalendar::month(CarbonImmutable::parse('2026-10-30'), 'monday', 'en');

        $this->assertSame('October 2026', $month['month']);
        $this->assertSame(['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'], array_column($month['weekdays'], 'short'));
        $this->assertSame([null, null, null, 1, 2, 3, 4], array_map(fn (?array $cell): ?int => $cell['day'] ?? null, $month['weeks'][0]));
        $this->assertSame('Sunday', $month['weekdays'][6]['full']);
    }

    public function test_the_calendar_layout_renders_in_every_design(): void
    {
        foreach (['classic', 'mocha-glass', 'botanical-cream'] as $design) {
            $html = $this->page($design, ['calendar_mark' => 'circle']);

            $this->assertStringContainsString('class="inv-calendar inv-calendar--frame-dashed inv-calendar--sunday"', $html, $design);
            $this->assertStringContainsString('<p class="inv-calendar__month" aria-hidden="true">Oktober 2026</p>', $html, $design);
            $this->assertMatchesRegularExpression('/<td class="is-event"\s+aria-current="date"\s*>\s*<svg class="inv-calendar__mark" viewBox="0 0 40 40" aria-hidden="true"><circle/', $html, $design);
            // The running timer is off by default in this layout.
            $this->assertStringNotContainsString('x-data="countdown(', $html, $design);
        }
    }

    public function test_the_timer_can_be_shown_under_the_calendar_and_bad_options_fall_back(): void
    {
        $html = $this->page('classic', ['calendar_timer' => true, 'calendar_mark' => 'x"><b>bad', 'calendar_frame' => 'neon', 'calendar_sunday' => false]);

        $this->assertStringContainsString('x-data="countdown(', $html);
        $this->assertStringContainsString('inv-calendar__mark--heart', $html);
        $this->assertStringContainsString('class="inv-calendar inv-calendar--frame-dashed"', $html);
        $this->assertStringNotContainsString('<b>bad', $html);
        $this->assertStringNotContainsString('neon', $html);
    }

    public function test_the_default_layout_keeps_only_the_timer(): void
    {
        $template = $this->template('classic', 'default', []);
        $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

        $this->assertStringContainsString('x-data="countdown(', $html);
        $this->assertStringNotContainsString('inv-calendar', $html);
    }

    /**
     * @param  array<string, mixed>  $countdown
     */
    private function page(string $design, array $countdown): string
    {
        return $this->get(route('templates.preview', $this->template($design, 'calendar', $countdown)))->assertOk()->getContent();
    }

    /**
     * @param  array<string, mixed>  $countdown
     */
    private function template(string $design, string $variant, array $countdown): InvitationTemplate
    {
        return InvitationTemplate::factory()->create([
            'design' => $design,
            'schema' => ['sections' => ['cover', ['type' => 'countdown', 'variant' => $variant], 'event']],
            'default_configuration' => ['countdown' => $countdown],
            'sample_content' => ['event' => ['events' => [['title' => 'Akad', 'date' => '2026-10-30', 'start_time' => '08:00']]]],
        ]);
    }
}
