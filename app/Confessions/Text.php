<?php

namespace App\Confessions;

use Illuminate\Support\Str;

/**
 * Turns what someone typed into text that is ready to count and save.
 */
final class Text
{
    /**
     * A name: one line, with no spaces around it.
     */
    public static function name(mixed $typed): string
    {
        return Str::trim(preg_replace('/\p{Cc}+/u', ' ', self::readable($typed)));
    }

    /**
     * A confession, exactly as typed. A form sends each line break as two
     * characters, so make it one before counting (SPEC.md, section 10).
     */
    public static function confession(mixed $typed): string
    {
        return str_replace(["\r\n", "\r"], "\n", self::readable($typed));
    }

    /**
     * Only spaces, line breaks or characters nobody can see. Postgres counts some
     * control characters as spaces, so they count as blank here too.
     */
    public static function isBlank(string $text): bool
    {
        return self::name($text) === '';
    }

    /**
     * Characters, not bytes, the same way Postgres counts them.
     */
    public static function length(string $text): int
    {
        return mb_strlen($text, 'UTF-8');
    }

    /**
     * Postgres refuses broken UTF-8 and null characters. No browser sends them,
     * but anyone can post to the site directly.
     */
    private static function readable(mixed $typed): string
    {
        return is_string($typed) ? str_replace("\0", '', mb_scrub($typed, 'UTF-8')) : '';
    }
}
