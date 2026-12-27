<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 8: the slip that isn't sent yet shows today's date.
 */
class SlipDateTest extends TestCase
{
    #[DataProvider('days')]
    public function test_every_page_shows_todays_date_in_manila(string $utcTime, string $date): void
    {
        $this->instance(Confessions::class, new FakeConfessions);
        $this->travelTo(Carbon::parse($utcTime, 'UTC'));
        $visitor = new Visitor($this);
        $loginPage = $visitor->get('/');
        $visitor->logInWithGoogle('maria@gmail.com')->writeAs('Seatmate');

        $boxes = ['Your preferred name', 'To', 'Onin', 'Date', $date];

        foreach ([$loginPage, $visitor->get('/mine')] as $page) {
            $page->assertSeeTextInOrder([...$boxes, 'Confession']);
        }

        // The animation on Welcome shows the slip as it is on Write.
        foreach ([$visitor->get('/'), $visitor->get('/write')] as $page) {
            $page->assertSeeTextInOrder([...$boxes, 'Write your confession here']);
        }

        // The box for the confession comes after this page.
        $visitor->get('/name')->assertSeeTextInOrder($boxes);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function days(): array
    {
        return [
            'the last minute of the 24th' => ['2026-12-24 15:59', '24 Dec 2026'],
            'Christmas, still the 24th in UTC' => ['2026-12-24 16:00', '25 Dec 2026'],
            'the last day of the year' => ['2026-12-31 04:00', '31 Dec 2026'],
            'New Year, still 2026 in UTC' => ['2026-12-31 16:00', '1 Jan 2027'],
            'the day after New Year' => ['2027-01-02 04:00', '2 Jan 2027'],
        ];
    }
}
