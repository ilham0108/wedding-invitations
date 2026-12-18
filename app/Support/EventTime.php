<?php

namespace App\Support;

use DateTimeInterface;

/**
 * Times as guests read them: "08.00" in Indonesian, "08:00" otherwise, and Indonesia's zones by their own names
 * (WIB, WITA, WIT) instead of "Asia/Jakarta". Other zones keep their identifier.
 */
final class EventTime
{
    private const ZONES = ['Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'];

    public static function zone(string $timezone): string
    {
        return self::ZONES[$timezone] ?? $timezone;
    }

    /**
     * "08.00" from "08:00" or a date, in the app's language.
     */
    public static function clock(DateTimeInterface|string $time): string
    {
        $time = $time instanceof DateTimeInterface ? $time->format('H:i') : $time;

        return app()->getLocale() === 'id' ? str_replace(':', '.', $time) : $time;
    }
}
