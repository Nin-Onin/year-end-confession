<?php

namespace App\Confessions;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Dates as visitors see them, and the wording that changes with the date
 * (SPEC.md, section 4). Times are saved in UTC and shown in Manila time.
 */
final class Manila
{
    private const TIMEZONE = 'Asia/Manila';

    private const LAST_DAY = '2026-12-31';

    public static function time(DateTimeInterface|string $moment): CarbonImmutable
    {
        return CarbonImmutable::parse($moment)->setTimezone(self::TIMEZONE);
    }

    public static function welcomeHeading(): string
    {
        return self::isAfterNewYear()
            ? 'What do you want to say to ONIN?'
            : 'Before 2026 ends, what do you want to say to ONIN?';
    }

    public static function writeHeading(): string
    {
        return self::isAfterNewYear()
            ? 'What do you want to say to ONIN?'
            : 'What do you want to say to ONIN before 2026 ends?';
    }

    /**
     * Null from 1 January 2027, when the countdown disappears.
     */
    public static function countdown(): ?string
    {
        if (self::isAfterNewYear()) {
            return null;
        }

        $daysLeft = (int) self::today()->diffInDays(self::lastDay());

        return match ($daysLeft) {
            0 => 'Last day of 2026',
            1 => '1 day left in 2026',
            default => "{$daysLeft} days left in 2026",
        };
    }

    public static function today(): CarbonImmutable
    {
        return self::time(now())->startOfDay();
    }

    /**
     * Printed calendars show Sundays and holidays in red (SPEC.md, section 8).
     */
    public static function isRed(CarbonImmutable $day): bool
    {
        return $day->isSunday() || in_array($day->format('j M'), ['25 Dec', '30 Dec', '31 Dec', '1 Jan'], true);
    }

    private static function isAfterNewYear(): bool
    {
        return self::today()->isAfter(self::lastDay());
    }

    private static function lastDay(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::LAST_DAY, self::TIMEZONE);
    }
}
