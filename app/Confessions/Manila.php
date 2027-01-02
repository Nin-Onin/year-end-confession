<?php

namespace App\Confessions;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Dates as visitors see them. Times are saved in UTC and shown in Manila time
 * (SPEC.md, section 4).
 */
final class Manila
{
    private const TIMEZONE = 'Asia/Manila';

    public static function time(DateTimeInterface|string $moment): CarbonImmutable
    {
        return CarbonImmutable::parse($moment)->setTimezone(self::TIMEZONE);
    }

    public static function today(): CarbonImmutable
    {
        return self::time(now())->startOfDay();
    }
}
