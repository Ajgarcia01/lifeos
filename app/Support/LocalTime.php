<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Conversions between the user's wall-clock time and UTC storage.
 */
class LocalTime
{
    /**
     * Convert a local date (Y-m-d) and optional time (H:i) to a UTC instant.
     */
    public static function toUtc(string $date, ?string $time, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse($date.' '.($time ?? '00:00'), $timezone)->utc();
    }

    /**
     * Represent a stored UTC instant in the user's timezone.
     */
    public static function fromUtc(CarbonInterface $instant, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::instance($instant)->setTimezone($timezone);
    }
}
