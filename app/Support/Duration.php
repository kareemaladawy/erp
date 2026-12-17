<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Time utilities: every TTL, lock time and rate-limit window in the app is
 * expressed through these helpers rather than as an inline number of
 * seconds (e.g. Duration::hours(24) instead of 86400).
 */
final class Duration
{
    public const int SECONDS_PER_MINUTE = 60;

    public const int MINUTES_PER_HOUR = 60;

    public const int HOURS_PER_DAY = 24;

    public const int MILLISECONDS_PER_SECOND = 1000;

    public static function seconds(int $seconds): int
    {
        return $seconds;
    }

    public static function minutes(int $minutes): int
    {
        return $minutes * self::SECONDS_PER_MINUTE;
    }

    public static function hours(int $hours): int
    {
        return self::minutes($hours * self::MINUTES_PER_HOUR);
    }

    public static function days(int $days): int
    {
        return self::hours($days * self::HOURS_PER_DAY);
    }

    /**
     * Milliseconds elapsed since a start time taken with hrtime(true).
     */
    public static function elapsedMilliseconds(int $startNanoseconds): float
    {
        $nanosecondsPerMillisecond = 1_000_000;

        return round((hrtime(true) - $startNanoseconds) / $nanosecondsPerMillisecond, 2);
    }
}
