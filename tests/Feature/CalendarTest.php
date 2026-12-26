<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 8: the date on the calendar, and which days are red.
 */
class CalendarTest extends TestCase
{
    #[DataProvider('days')]
    public function test_the_sheet_shows_todays_date_in_manila(string $utcTime, string $month, int $day, bool $isRed): void
    {
        $this->instance(Confessions::class, new FakeConfessions);
        $this->travelTo(Carbon::parse($utcTime, 'UTC'));
        $visitor = new Visitor($this);
        $loginPage = $visitor->get('/');
        $visitor->logInWithGoogle('maria@gmail.com');

        foreach ([$loginPage, ...array_map($visitor->get(...), ['/', '/name', '/privacy', '/no-such-page'])] as $page) {
            $page->assertSee("<span class=\"month\">{$month}</span>", false)
                ->assertSee('<span class="'.($isRed ? 'day text-red' : 'day')."\">{$day}</span>", false);
        }

        // The page that is torn off in the how-to animation (section 9).
        $visitor->get('/')->assertSeeInOrder([
            '<span class="'.($isRed ? 'torn-day text-red' : 'torn-day')."\">{$day}</span>",
            '<span class="torn-month">'.substr($month, 0, 3).' '.substr($month, -4).'</span>',
        ], false);
    }

    /**
     * @return array<string, array{string, string, int, bool}>
     */
    public static function days(): array
    {
        return [
            'the last minute of the 24th' => ['2026-12-24 15:59', 'December 2026', 24, false],
            'Christmas, still the 24th in UTC' => ['2026-12-24 16:00', 'December 2026', 25, true],
            'a Saturday' => ['2026-12-26 04:00', 'December 2026', 26, false],
            'a Sunday' => ['2026-12-27 04:00', 'December 2026', 27, true],
            'a Monday' => ['2026-12-28 13:14', 'December 2026', 28, false],
            'a Tuesday' => ['2026-12-29 04:00', 'December 2026', 29, false],
            'Rizal Day' => ['2026-12-30 04:00', 'December 2026', 30, true],
            'the last day of the year' => ['2026-12-31 04:00', 'December 2026', 31, true],
            'New Year' => ['2026-12-31 16:00', 'January 2027', 1, true],
            'the day after New Year' => ['2027-01-02 04:00', 'January 2027', 2, false],
            'the 25th of another month' => ['2027-01-25 04:00', 'January 2027', 25, false],
        ];
    }
}
