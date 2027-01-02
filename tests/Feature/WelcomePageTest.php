<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4: the first page, what a chat shows for the link, and the words while the
 * door is shut.
 */
class WelcomePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
    }

    public function test_the_link_opens_the_door_with_the_text_from_the_spec_in_order(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Say It to Onin</title>', false)
            ->assertSeeTextInOrder([
                'My confessions',
                'Lights off',
                'Knock, knock.',
                "That message you keep typing and deleting? Slip it under my door. I taped over the peephole. I'll read every word and have no idea it's you.",
                "Who's there?",
                'Make one up. Your real name can wait outside.',
                "That's me. Sort of.",
                'My confessions',
                'One fake name. One true thing.',
                'Make up a name.', 'Silly is good. Mysterious is better. Want me to guess? Use our callsign.',
                'Say the thing.', 'The thank you, the sorry, the crush, the "that hurt".',
                'Slip it under.', 'I read it, probably twice. A little note for your 2027 slides back.',
                'It can be this small.',
                "It was me. I ate your baon in third year. I'm sorry. It was really good.",
                'Definitely Not Your Seatmate',
                'I made that one up. Yours stays between us.',
                'Your turn.',
                'What can Onin see?',
                'Mind your step, not your words.',
            ])
            ->assertSee(' placeholder="Definitely Not Me"', false);
    }

    /**
     * Onin wanted both gone. A confession from that year keeps its date, and ForgetGoogle.php may
     * say what it forgets.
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
            $this->assertDoesNotMatchRegularExpression('/2026|google/i', $text, "In {$place}");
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
            '<meta property="og:description" content="Make up a name and tell me anything. I\'ll read every word and have no idea it\'s you.">',
            '<meta property="og:image" content="https://example.com/logo/link-preview.png">',
            '<meta property="og:image:width" content="1200">',
            '<meta property="og:image:height" content="630">',
        ], false);

        // Every page has the address of the first one, so no other ends up in a chat.
        $this->get('https://example.com/no-such-page')->assertSee('<meta property="og:url" content="https://example.com">', false);

        $picture = getimagesize(public_path('logo/link-preview.png'));
        $this->assertSame([1200, 630, 'image/png'], [$picture[0], $picture[1], $picture['mime']]);
    }

    public function test_words_replace_the_button_while_the_door_is_shut(): void
    {
        $shut = "The door is shut for now. I'm not taking new confessions.";
        // Someone who had just sent one.
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Hello')->assertJson(['saved' => true]);

        $this->instance(Confessions::class, new FakeConfessions(isOpen: false));

        // Also when the page comes back with an error.
        foreach ([$visitor->get('/'), $visitor->get('/name'), $visitor->post('/name')] as $page) {
            $page->assertSeeTextInOrder(['Knock, knock.', $shut, 'My confessions', 'One fake name.'])
                ->assertDontSeeText(["Who's there?", "That's me.", 'Your turn.'])
                ->assertDontSee('<form', false)
                // No light under the door.
                ->assertSee('<div class="light is-off"', false);
        }

        $visitor->get('/mine')->assertOk()->assertSeeText($shut)->assertDontSeeText('Knock on my door');

        $visitor->get('/write')
            ->assertSeeText($shut)
            ->assertDontSeeText('Slip it under the door')
            // The box stays, so someone who reloads halfway can still copy their text.
            ->assertSee('<textarea', false);

        $visitor->get('/sent')
            ->assertSeeTextInOrder(['You said it.', $shut, 'My confessions'])
            ->assertDontSeeText('Knock again');
    }
}
