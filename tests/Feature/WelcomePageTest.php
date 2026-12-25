<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4: Welcome, and the wording that changes with the date.
 */
class WelcomePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
    }

    public function test_it_shows_the_text_from_the_spec_in_order(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 21:14', 'Asia/Manila'));

        $this->get('/')
            ->assertOk()
            ->assertSeeTextInOrder([
                'Before 2026 ends, what do you want to say to ONIN?',
                'A thought, a question, an opinion, admiration, displeasure, criticism. Say it honestly. Onin sees only the name you make up, your message and the time you sent it.',
                'Message as Anonymous',
                'My confessions',
                '3 days left in 2026',
                'What Onin can see',
            ]);
    }

    #[DataProvider('countdowns')]
    public function test_it_counts_down_by_manila_date(string $manilaTime, string $countdown): void
    {
        $this->travelTo(Carbon::parse($manilaTime, 'Asia/Manila'));

        $this->get('/')->assertSeeText($countdown);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function countdowns(): array
    {
        return [
            'today' => ['2026-12-25 12:00', '6 days left in 2026'],
            'just after midnight in Manila, still the 27th in UTC' => ['2026-12-28 00:01', '3 days left in 2026'],
            'the 29th' => ['2026-12-29 23:59', '2 days left in 2026'],
            'the 30th' => ['2026-12-30 00:00', '1 day left in 2026'],
            'the last minute of the year' => ['2026-12-31 23:59', 'Last day of 2026'],
        ];
    }

    public function test_the_wording_changes_at_midnight_in_manila(): void
    {
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');

        // 2027 starts in Manila at 16:00 UTC on 31 December.
        $this->travelTo(Carbon::parse('2026-12-31 15:59:59', 'UTC'));
        $visitor->get('/')->assertSeeText('Before 2026 ends, what do you want to say to ONIN?')->assertSeeText('Last day of 2026');
        $visitor->get('/write')->assertSeeText('What do you want to say to ONIN before 2026 ends?');

        $this->travelTo(Carbon::parse('2026-12-31 16:00:00', 'UTC'));
        $visitor->get('/')->assertSeeText('What do you want to say to ONIN?')->assertDontSeeText('2026');
        $visitor->get('/write')->assertSeeText('What do you want to say to ONIN?')->assertDontSeeText('2026');
    }

    public function test_a_message_replaces_the_button_while_switched_off(): void
    {
        $this->instance(Confessions::class, new FakeConfessions(isOpen: false));

        foreach (['/', '/mine'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSeeText("Onin isn't taking new confessions right now.")
                ->assertDontSeeText('Message as Anonymous');
        }

        $this->get('/name')
            ->assertSeeText("Onin isn't taking new confessions right now.")
            ->assertDontSeeText('Continue');

        (new Visitor($this))->writeAs('Secret Admirer')->get('/write')
            ->assertSeeText("Onin isn't taking new confessions right now.")
            ->assertDontSeeText('Send to ONIN')
            // The box stays, so someone who reloads halfway can still copy their text.
            ->assertSee('<textarea', false);
    }
}
