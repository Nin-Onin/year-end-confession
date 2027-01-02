<?php

namespace App\Confessions;

/**
 * What slides back under the door after a confession (SPEC.md, section 9). Nobody picks one for a
 * sender, so each of them has to be kind to anyone, whatever that person has just written.
 */
final class Quotes
{
    public const ALL = [
        'You just did the scary part. 2027 should be nervous.',
        'If you could say that, you can ask for the raise, the date and the dream.',
        'Every mango tree was once a seed somebody threw away. Grow anyway.',
        'Hard to grab 2027 with your hands full. You just freed one.',
        'You were braver than your excuses today. Do that again tomorrow.',
        'If you were waiting for a sign, this one came under the door.',
        '2027 saved you a seat. It would be weird without you.',
        "Start before you're ready. Ready is always late.",
        "2027 didn't come with instructions. Neither did you, and look how far you got.",
        'Doors open for people who knock. Keep knocking this year.',
        'Start this week. December you already wants to brag about it.',
        "New year, same you, one secret lighter. That's the upgrade.",
    ];

    /**
     * The same confession always gets the same one, so the page after sending can show it again.
     * The next confession gets the next one.
     */
    public static function for(int $confession): string
    {
        return self::ALL[$confession % count(self::ALL)];
    }
}
