<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * The month of the event as a grid of weeks, for the countdown's "calendar" layout
 * (invitation.partials.countdown-calendar). Built from the event date in the invitation's timezone.
 */
final class EventCalendar
{
    public const WEEK_STARTS = ['sunday', 'monday'];

    public const DAY_NAMES = ['id', 'en'];

    public const MARKS = ['heart', 'circle', 'square'];

    public const FRAMES = ['dashed', 'solid', 'none'];

    /** Short weekday names from Sunday, per language. */
    private const SHORT_NAMES = [
        'id' => ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
        'en' => ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
    ];

    /**
     * @return array{month: string, weekdays: array<int, array{short: string, full: string, sunday: bool}>, weeks: array<int, array<int, array{day: int, sunday: bool, event: bool, label: string}|null>>}
     */
    public static function month(CarbonImmutable $event, string $weekStart = 'sunday', string $language = 'id'): array
    {
        $weekStart = in_array($weekStart, self::WEEK_STARTS, true) ? $weekStart : 'sunday';
        $language = in_array($language, self::DAY_NAMES, true) ? $language : 'id';
        $first = $event->startOfMonth()->locale($language);
        $offset = $weekStart === 'monday' ? 1 : 0;

        $weekdays = [];
        for ($i = 0; $i < 7; $i++) {
            $dayOfWeek = ($i + $offset) % 7;
            $weekdays[] = [
                'short' => self::SHORT_NAMES[$language][$dayOfWeek],
                'full' => $first->startOfWeek($dayOfWeek)->translatedFormat('l'),
                'sunday' => $dayOfWeek === 0,
            ];
        }

        // Empty cells before day 1, then the days, padded to whole weeks.
        $cells = array_fill(0, ($first->dayOfWeek - $offset + 7) % 7, null);

        for ($day = 1; $day <= $first->daysInMonth; $day++) {
            $date = $first->setDay($day);
            $cells[] = [
                'day' => $day,
                'sunday' => $date->dayOfWeek === 0,
                'event' => $day === $event->day,
                'label' => $date->translatedFormat('l, j F Y'),
            ];
        }

        $cells = array_pad($cells, (int) ceil(count($cells) / 7) * 7, null);

        return [
            'month' => $first->translatedFormat('F Y'),
            'weekdays' => $weekdays,
            'weeks' => array_chunk($cells, 7),
        ];
    }
}
