<?php

namespace App\Services\Analytics;

use App\Enums\AnalyticsEvent;
use App\Models\Invitation;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * The numbers of the invitation analytics dashboard (rules.md section 54) for one period. Days are the invitation's
 * own days (its timezone). "Unique visitors" adds up each day's distinct visitors: the visitor hash changes every
 * day on purpose (AnalyticsTracker), so one guest coming back on three days counts three times.
 */
class InvitationAnalytics
{
    /** Periods offered, in days; "all" starts on the day the invitation was made. */
    public const PERIODS = ['7', '30', '90', 'all'];

    /**
     * @return array{
     *     from: CarbonImmutable, to: CarbonImmutable,
     *     totals: array<string, int>, visitors: int, rsvps: int, conversion: ?float,
     *     views_by_day: array<string, int>, rsvps_by_day: array<string, int>, devices: array<string, int>
     * }
     */
    public function summary(Invitation $invitation, string $period): array
    {
        $timezone = $invitation->timezone ?: config('app.timezone');
        $to = CarbonImmutable::now($timezone)->endOfDay();
        $from = $period === 'all'
            ? CarbonImmutable::parse($invitation->created_at)->setTimezone($timezone)->startOfDay()
            : $to->subDays((int) (in_array($period, self::PERIODS, true) ? $period : '30') - 1)->startOfDay();

        $events = fn () => $invitation->analyticsEvents()->whereBetween('created_at', [$from->utc(), $to->utc()]);
        $totals = collect(AnalyticsEvent::cases())->mapWithKeys(fn (AnalyticsEvent $event): array => [
            $event->value => $events()->where('event', $event)->count(),
        ])->all();

        $viewTimes = $events()->where('event', AnalyticsEvent::InvitationView)->pluck('created_at');
        $visitors = $events()->where('event', AnalyticsEvent::InvitationView)->whereNotNull('visitor')
            ->get(['visitor', 'created_at'])
            ->unique(fn ($row): string => $row->visitor.'|'.$row->created_at->setTimezone($timezone)->toDateString())
            ->count();
        $rsvpTimes = $invitation->rsvps()->whereBetween('created_at', [$from->utc(), $to->utc()])->pluck('created_at');

        return [
            'from' => $from,
            'to' => $to,
            'totals' => $totals,
            'visitors' => $visitors,
            'rsvps' => $rsvpTimes->count(),
            'conversion' => $visitors > 0 ? round($rsvpTimes->count() / $visitors * 100, 1) : null,
            'views_by_day' => $this->byDay($viewTimes, $from, $to, $timezone),
            'rsvps_by_day' => $this->byDay($rsvpTimes, $from, $to, $timezone),
            'devices' => collect(['mobile', 'tablet', 'desktop'])->mapWithKeys(fn (string $device): array => [
                $device => $events()->where('event', AnalyticsEvent::InvitationView)->where('device', $device)->count(),
            ])->all(),
        ];
    }

    /**
     * Every day of the period with its count, empty days included, oldest first.
     *
     * @param  Collection<int, mixed>  $times
     * @return array<string, int>
     */
    private function byDay(Collection $times, CarbonImmutable $from, CarbonImmutable $to, string $timezone): array
    {
        $counts = $times->countBy(fn ($time): string => CarbonImmutable::parse($time)->setTimezone($timezone)->toDateString());
        $days = [];

        foreach (CarbonPeriod::create($from->toDateString(), $to->toDateString()) as $day) {
            $days[$day->toDateString()] = $counts[$day->toDateString()] ?? 0;
        }

        return $days;
    }
}
