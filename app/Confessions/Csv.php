<?php

namespace App\Confessions;

use stdClass;

/**
 * The file with every confession, for a spreadsheet (SPEC.md, section 6).
 */
final class Csv
{
    /** Tells Excel that the file is UTF-8, so ñ and emoji open correctly. */
    private const BOM = "\u{FEFF}";

    /** A spreadsheet runs a cell that starts with one of these as a formula. */
    private const STARTS_A_FORMULA = "=+-@\t";

    /**
     * @param  iterable<stdClass>  $confessions
     * @return iterable<string>
     */
    public static function lines(iterable $confessions): iterable
    {
        yield self::BOM.self::line('Preferred Name', 'Google Name', 'Google Email', 'Confession', 'Date Confessed');

        foreach ($confessions as $sent) {
            yield self::line(
                $sent->preferred_name,
                (string) $sent->google_name,
                (string) $sent->google_email,
                $sent->confession,
                // Sorts correctly as text. Without the comma, Excel makes it a date that
                // is too wide for its column, and shows "########".
                Manila::time($sent->confessed_at)->format('Y-m-d, H:i'),
            );
        }
    }

    private static function line(string ...$cells): string
    {
        return implode(',', array_map(self::cell(...), $cells))."\r\n";
    }

    /**
     * Every cell gets quotes. Where a spreadsheet splits cells at ";", one without
     * them could break in two, and the second half could be a formula.
     */
    private static function cell(string $text): string
    {
        if (strspn($text, self::STARTS_A_FORMULA) > 0) {
            $text = "'".$text;
        }

        return '"'.str_replace('"', '""', $text).'"';
    }
}
