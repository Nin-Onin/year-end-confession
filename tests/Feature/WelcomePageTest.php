<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4: Welcome, what a chat shows for the link, and the wording while new
 * confessions are turned off.
 */
class WelcomePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
    }

    public function test_the_link_opens_welcome_with_the_text_from_the_spec_in_order(): void
    {
        $this->travelTo(Carbon::parse('2027-01-02 21:14', 'Asia/Manila'));

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Say It to Onin</title>', false)
            ->assertSee('<a href="/name" class="button button-main', false)
            ->assertSeeTextInOrder([
                'Say what you never could.',
                "Maybe it's a thank-you that's long overdue. A question you were too shy to ask. A secret you've carried alone. Or a hurt you hid behind a smile. All I can see is the name you make up, your words and when you sent them.",
                'Say it Anonymously',
                'My confessions',
                // The how-to animation, section 9: the slip at each of its three steps.
                '1 Pick a name',
                'Your anonymous name', 'Friend', 'To', 'Onin', 'Date', '2 Jan 2027', 'Write your confession here',
                '2 Write it',
                'Your anonymous name', 'Friend', 'To', 'Onin', 'Date', '2 Jan 2027',
                'Write your confession here', 'Salamat, Onin. You helped me more than you know.',
                '3 Read it later',
                'Your anonymous name', 'Friend', 'To', 'Onin', 'Date', '2 Jan 2027',
                'Write your confession here', 'Salamat, Onin. You helped me more than you know.',
                'Your copy', 'My confessions',
                'How to use',
                'What Onin can see',
            ])
            ->assertDontSeeText(['Log in', 'Log out', 'Preferred', 'preferred']);
    }

    /**
     * Onin wanted all of this gone. A confession from that year keeps its date, and
     * ForgetGoogle.php may say what it forgets.
     */
    public function test_nothing_on_the_site_says_2026_or_google(): void
    {
        $this->travelTo(Carbon::parse('2027-01-02 09:00', 'Asia/Manila'));
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Hello')->assertOk();

        $words = [$visitor->send('Hello again')->getContent()];
        foreach (['/', '/name', '/write', '/sent', '/mine', '/privacy', '/admin/login', '/no-such-page'] as $page) {
            $words[$page] = $visitor->get($page)->getContent();
        }
        // The pages that are hard to get to, and everything that the script says.
        foreach (File::allFiles(resource_path()) as $file) {
            $words[$file->getRelativePathname()] = $file->getContents();
        }

        foreach ($words as $place => $text) {
            $this->assertDoesNotMatchRegularExpression('/2026|google|happy new year/i', $text, "In {$place}");
        }
    }

    /**
     * SPEC.md, section 12.
     */
    public function test_a_chat_can_show_a_preview_of_the_link(): void
    {
        $this->get('https://example.com/')->assertSeeInOrder([
            '<meta property="og:type" content="website">',
            '<meta property="og:url" content="https://example.com">',
            '<meta property="og:title" content="Say It to Onin">',
            '<meta property="og:description" content="Say what you never could.">',
            '<meta property="og:image" content="https://example.com/logo/link-preview.png">',
            '<meta property="og:image:width" content="1200">',
            '<meta property="og:image:height" content="630">',
            // The same words as on the page that opens.
            '<h1 class="first-heading">Say what you <em>never</em> could.</h1>',
        ], false);

        // Every page has the address of the first one, so no other ends up in a chat.
        $this->get('https://example.com/no-such-page')->assertSee('<meta property="og:url" content="https://example.com">', false);

        $picture = getimagesize(public_path('logo/link-preview.png'));
        $this->assertSame([1200, 630, 'image/png'], [$picture[0], $picture[1], $picture['mime']]);
    }

    public function test_a_message_replaces_the_button_while_switched_off(): void
    {
        // Someone who had just sent one.
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Hello')->assertJson(['saved' => true]);

        $this->instance(Confessions::class, new FakeConfessions(isOpen: false));

        // Only the button changes. The how-to animation stays.
        $visitor->get('/')
            ->assertSeeTextInOrder(['Say what you never could.', "Onin isn't taking new confessions right now.", 'My confessions', '1 Pick a name', '2 Write it', '3 Read it later'])
            ->assertDontSeeText('Say it Anonymously');

        $visitor->get('/mine')
            ->assertOk()
            ->assertSeeText("Onin isn't taking new confessions right now.")
            ->assertDontSeeText('Message to Onin');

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
