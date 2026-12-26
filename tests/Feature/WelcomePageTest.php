<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use App\Confessions\Sender;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4, and check 31: the login page, Welcome, and the wording that changes with
 * the date.
 */
class WelcomePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
    }

    public function test_the_link_opens_the_login_page_with_the_text_from_the_spec(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 21:14', 'Asia/Manila'));

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Log in | Say It to Onin</title>', false)
            ->assertSeeTextInOrder([
                'Log in to message Onin',
                'Here you can tell Onin something honest: a thank-you, a question, a secret, even something that hurt.',
                'When you send a message, Onin sees your Google name and email, and may contact you about it.',
                'Continue with Google',
                // The slip, still empty.
                'From', 'To', 'Onin', 'Date', '28 Dec 2026', 'Confession',
                'Your copy', 'My confessions',
                'What Onin can see',
            ])
            // Welcome comes after it, and the calendar is gone.
            ->assertDontSeeText(['Before 2026 ends', 'Message to Onin', 'Pick a name', 'Log out', 'days left', 'December']);
    }

    public function test_after_the_login_welcome_shows_the_text_from_the_spec_in_order(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 21:14', 'Asia/Manila'));

        (new Visitor($this))->logInWithGoogle('maria@gmail.com')->get('/')
            ->assertOk()
            ->assertSee('<title>Say It to Onin</title>', false)
            ->assertSee('<a href="/name" class="button button-main', false)
            ->assertSeeTextInOrder([
                'Before 2026 ends, say what you never said.',
                'A thank-you, a question, a secret, even something that hurt. You pick the name Onin calls you. Onin also sees your Google name and email, and may contact you about your message.',
                'Message to Onin',
                '3 days left in 2026',
                'My confessions',
                'Logged in as maria@gmail.com',
                'Log out',
                // The how-to animation, section 9: the slip at each of its three steps.
                '1 Pick a name',
                'From', 'Friend', 'To', 'Onin', 'Date', '28 Dec 2026', 'Confession',
                '2 Write it',
                'From', 'Friend', 'To', 'Onin', 'Date', '28 Dec 2026',
                'Confession', 'Salamat, Onin. You helped me more than you know.',
                '3 Read it later',
                'From', 'Friend', 'To', 'Onin', 'Date', '28 Dec 2026',
                'Confession', 'Salamat, Onin. You helped me more than you know.',
                'Your copy', 'My confessions',
                'How to use',
                'What you can send',
                'Thought', 'Question', 'Opinion', 'Admiration', 'Displeasure', 'Criticism',
                'What Onin sees',
                'Preferred Name', 'Friend',
                'Google account', 'Maria', 'maria@gmail.com',
                'Confession', 'Your message',
                'Date Confessed', '28 Dec 2026, 9:14 PM',
                'Never asked for',
                'Phone number', 'Location', 'Contacts', 'Files',
                'What Onin can see',
            ]);
    }

    /**
     * What it says about someone's Google account is what Onin really gets: not every account
     * has a name, and a name can be anything.
     */
    public function test_it_shows_the_visitors_own_google_account(): void
    {
        $page = function (?string $googleName) {
            $cookie = Sender::loggedIn('1234567890', $googleName, 'maria@gmail.com')->cookie();

            return $this->withCookie($cookie->getName(), $cookie->getValue())->get('/')->assertOk();
        };

        $page('<b>Ma. Clara</b> O\'Hara 😀')->assertSeeTextInOrder(["<b>Ma. Clara</b> O'Hara 😀", 'maria@gmail.com', 'Your message']);
        $page(null)->assertSeeTextInOrder(['Google account', 'maria@gmail.com', 'Your message']);
        $this->assertStringNotContainsString('<bdi class="block">', $page(null)->content());
    }

    #[DataProvider('countdowns')]
    public function test_it_counts_down_by_manila_date(string $manilaTime, string $countdown): void
    {
        $visitor = (new Visitor($this))->logInWithGoogle('maria@gmail.com');
        $this->travelTo(Carbon::parse($manilaTime, 'Asia/Manila'));

        $visitor->get('/')->assertSeeText($countdown);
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
        $visitor->get('/')->assertSeeText('Before 2026 ends, say what you never said.')->assertSeeText('Last day of 2026');
        $visitor->get('/write')->assertSeeText('What do you want to say to ONIN before 2026 ends?');

        $this->travelTo(Carbon::parse('2026-12-31 16:00:00', 'UTC'));
        $visitor->get('/')->assertSeeText('What do you want to say to ONIN?')->assertDontSeeText('2026');
        $visitor->get('/write')->assertSeeText('What do you want to say to ONIN?')->assertDontSeeText('2026');
        $this->get('/')->assertSeeText('Log in to message Onin')->assertDontSeeText('2026');
    }

    /**
     * SPEC.md, section 12.
     */
    public function test_a_chat_can_show_a_preview_of_the_link(): void
    {
        foreach ([
            '2026-12-28 21:14' => 'Before 2026 ends, say what you never said.',
            '2027-01-02 09:00' => 'What do you want to say to ONIN?',
        ] as $manilaTime => $heading) {
            $this->travelTo(Carbon::parse($manilaTime, 'Asia/Manila'));

            $this->get('https://example.com/')->assertSeeInOrder([
                '<meta property="og:type" content="website">',
                '<meta property="og:url" content="https://example.com">',
                '<meta property="og:title" content="Say It to Onin">',
                '<meta property="og:description" content="'.$heading.'">',
                '<meta property="og:image" content="https://example.com/logo/link-preview.png">',
                '<meta property="og:image:width" content="1200">',
                '<meta property="og:image:height" content="630">',
            ], false);
        }

        // Every page has the address of the first one, so no other ends up in a chat.
        $this->get('https://example.com/no-such-page')->assertSee('<meta property="og:url" content="https://example.com">', false);

        $picture = getimagesize(public_path('logo/link-preview.png'));
        $this->assertSame([1200, 630, 'image/png'], [$picture[0], $picture[1], $picture['mime']]);
    }

    public function test_a_message_replaces_the_button_while_switched_off(): void
    {
        // Someone who had just sent one.
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Hello')->assertExactJson(['saved' => true]);

        $this->instance(Confessions::class, new FakeConfessions(isOpen: false));

        // People can still log in to read.
        $this->get('/')
            ->assertOk()
            ->assertSeeTextInOrder(['Log in to read what you sent', "Onin isn't taking new confessions right now.", 'Continue with Google'])
            ->assertDontSeeText(['Log in to message Onin', 'Here you can tell Onin', 'When you send a message']);

        // Only the button changes. The how-to animation stays, and so does the way to log out.
        $visitor->get('/')->assertSeeTextInOrder(['1 Pick a name', '2 Write it', '3 Read it later']);

        foreach (['/', '/mine'] as $page) {
            $visitor->get($page)
                ->assertOk()
                ->assertSeeText(["Onin isn't taking new confessions right now.", 'Log out'])
                ->assertDontSeeText('Message to Onin');
        }

        // Also when the page comes back with an error.
        foreach ([$visitor->get('/name'), $visitor->post('/name')->assertSeeText('Type a name first.')] as $page) {
            $page->assertSeeText("Onin isn't taking new confessions right now.")->assertDontSeeText('Continue');
        }

        $visitor->get('/write')
            ->assertSeeText("Onin isn't taking new confessions right now.")
            ->assertDontSeeText('Send to ONIN')
            // The box stays, so someone who reloads halfway can still copy their text.
            ->assertSee('<textarea', false);

        $visitor->get('/sent')
            ->assertSeeTextInOrder(['Sent to ONIN.', "Onin isn't taking new confessions right now.", 'My confessions'])
            ->assertDontSeeText('Write another');
    }
}
