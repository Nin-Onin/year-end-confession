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
            ? 'Before 2026 ends, say what you never could.'
            : 'Before 2026 ends, say what you never could.';
    }

    public static function writeHeading(): string
    {
        return self::isAfterNewYear()
            ? 'Before 2026 ends, what do you need me to know?'
            : 'Before 2026 ends, what do you need me to know?';
    }

    public static function today(): CarbonImmutable
    {
        return self::time(now())->startOfDay();
    }

    private static function isAfterNewYear(): bool
    {
        return self::today()->isAfter(CarbonImmutable::parse(self::LAST_DAY, self::TIMEZONE));
    }
}
