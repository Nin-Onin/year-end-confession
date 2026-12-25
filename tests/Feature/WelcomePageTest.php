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
                // The how-to animation, section 9.
                '1 Pick a name',
                'Your anonymous name',
                'Secret Admirer',
                'Continue',
                '2 Write it',
                'Salamat, Onin. You helped me more than you know.',
                'Send to ONIN',
                '3 Read it later',
                'My confessions',
                'Secret Admirer',
                'Salamat, Onin. You helped me more than you know.',
                'Pause',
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

    /**
     * SPEC.md, section 12.
     */
    public function test_a_chat_can_show_a_preview_of_the_link(): void
    {
        foreach ([
            '2026-12-28 21:14' => 'Before 2026 ends, what do you want to say to ONIN?',
            '2027-01-02 09:00' => 'What do you want to say to ONIN?',
        ] as $manilaTime => $question) {
            $this->travelTo(Carbon::parse($manilaTime, 'Asia/Manila'));

            $this->get('https://example.com/')->assertSeeInOrder([
                '<meta property="og:type" content="website">',
                '<meta property="og:url" content="https://example.com">',
                '<meta property="og:title" content="Year End Confession to ONIN">',
                '<meta property="og:description" content="'.$question.'">',
                '<meta property="og:image" content="https://example.com/link-preview.png">',
                '<meta property="og:image:width" content="1200">',
                '<meta property="og:image:height" content="630">',
            ], false);
        }

        // Every page leads to Welcome, so no other address ends up in a chat.
        $this->get('https://example.com/no-such-page')->assertSee('<meta property="og:url" content="https://example.com">', false);

        $picture = getimagesize(public_path('link-preview.png'));
        $this->assertSame([1200, 630, 'image/png'], [$picture[0], $picture[1], $picture['mime']]);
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

        // Also when the page comes back with an error.
        foreach ([$this->get('/name'), $this->post('/name')->assertSeeText('Type a name first.')] as $page) {
            $page->assertSeeText("Onin isn't taking new confessions right now.")->assertDontSeeText('Continue');
        }

        // Only the button changes. The how-to animation stays.
        $this->get('/')->assertSeeTextInOrder(['1 Pick a name', '2 Write it', '3 Read it later']);

        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->get('/write')
            ->assertSeeText("Onin isn't taking new confessions right now.")
            ->assertDontSeeText('Send to ONIN')
            // The box stays, so someone who reloads halfway can still copy their text.
            ->assertSee('<textarea', false);

        // Someone who had just sent one. A filled-in "subject" gets here without a database.
        $visitor->send('Hello', ['subject' => 'x']);
        $visitor->get('/sent')
            ->assertSeeTextInOrder(['Your code:', "Onin isn't taking new confessions right now.", 'My confessions'])
            ->assertDontSeeText('Write another');
    }
}
