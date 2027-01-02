<?php

namespace Tests\Feature;

use App\Confessions\Quotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, sections 4 and 10: saving a confession. NothingIsLostTest covers what happens when it
 * can't be saved, and AnonymousTest what is saved with it.
 */
class SendingTest extends TestCase
{
    use RefreshDatabase;

    private const HOSTILE = "\n\n  <script>alert(1)</script> & \"quotes\" 😀 ñ\n\n\n\n\n\n\n\n\n\nafter ten line breaks  \n\n";

    private Visitor $visitor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->visitor = (new Visitor($this))->writeAs('Secret Admirer');
    }

    /**
     * Check 8, for the sender. AdminPageTest covers what Onin sees.
     */
    public function test_text_is_kept_and_shown_exactly_as_typed(): void
    {
        // A form sends every line break as two characters.
        $this->visitor->send(str_replace("\n", "\r\n", self::HOSTILE));

        $this->assertSame(self::HOSTILE, DB::table('confessions')->value('confession'));

        foreach (['/sent', '/mine'] as $page) {
            $this->visitor->get($page)
                ->assertDontSee('<script>alert(1)</script>', false)
                ->assertSee('<p class="writing" dir="auto">'.e(self::HOSTILE).'</p>', false);
        }
    }

    /**
     * SPEC.md, section 9. The script shows it first, and then it's on Sent.
     */
    public function test_a_note_slides_back_and_the_next_confession_gets_the_next_one(): void
    {
        foreach (['First', 'Second'] as $text) {
            $quote = $this->assertSent($this->visitor->send($text));

            $this->assertSame(Quotes::for(DB::table('confessions')->max('id')), $quote);
            // Also when someone opens the page again.
            foreach ([1, 2] as $time) {
                $this->visitor->get('/sent')->assertSeeTextInOrder(['This slid back for you:', $quote]);
            }
        }

        $this->assertEqualsCanonicalizing(Quotes::ALL, array_map(Quotes::for(...), range(101, 100 + count(Quotes::ALL))));
    }

    public function test_a_retry_is_saved_once_and_other_text_is_always_saved(): void
    {
        $key = ['submit_key' => (string) Str::uuid()];

        // The first answer got lost, so the same text is sent again. It gets the same note too.
        $quote = $this->assertSent($this->visitor->send('First', $key));
        $this->assertSame($quote, $this->assertSent($this->visitor->send('First', $key)));
        $this->assertSaved(['First']);

        // An old page sends its key again with new text, and that answer gets lost too.
        $this->assertSent($this->visitor->send('Second', $key));
        $this->assertSent($this->visitor->send('Second', $key));
        $this->assertSaved(['First', 'Second']);

        // The same words again, on purpose, come with a key of their own.
        $this->assertSent($this->visitor->send('First'));
        $this->assertSaved(['First', 'Second', 'First']);
    }

    public function test_a_retry_under_another_name_shows_the_name_it_was_saved_under(): void
    {
        $key = ['submit_key' => (string) Str::uuid()];
        $this->visitor->send('Hello', $key);

        $this->assertSent($this->visitor->writeAs('Seatmate')->send('Hello', $key));

        $this->assertSaved(['Hello']);
        $this->visitor->get('/sent')->assertSeeTextInOrder(['Hello', 'Secret Admirer'])->assertDontSeeText('Seatmate');
    }

    /**
     * Check 9. The table's own limits are in ConfessionsTableTest.
     */
    public function test_5000_characters_are_saved_and_5001_are_refused(): void
    {
        // 1,000 lines of "ñ😀ab" and a line break, which a form makes two characters.
        $longest = str_repeat("ñ😀ab\r\n", 1000);

        $this->visitor->send($longest.'x')->assertUnprocessable()->assertExactJson([
            'refused' => "That's over 5,000 characters, too thick to fit under a door. Split it into two.",
            'isOpen' => true,
        ]);
        $this->assertSaved([]);

        $this->assertSent($this->visitor->send($longest));
        $this->assertSaved([str_replace("\r\n", "\n", $longest)]);
    }

    public function test_blank_text_is_refused_and_a_zero_is_not_blank(): void
    {
        // Everything Postgres calls a space has to count as blank here, or the
        // database would refuse it and the sender would be told to check their
        // connection.
        $spaces = DB::scalar(<<<'SQL'
            select string_agg(chr(n), '') from generate_series(1, 65533) n
            where n not between 55296 and 57343 and chr(n) ~ '\s'
            SQL);
        $this->assertStringContainsString(' ', $spaces);

        foreach (['', " \r\n\t ", $spaces, "\u{200B}\u{2800}", ['not text']] as $blank) {
            $this->visitor->send('', ['confession' => $blank])->assertUnprocessable()->assertExactJson([
                'refused' => "The page is still blank. Even 'hi' counts.",
                'isOpen' => true,
            ]);
        }

        $this->assertSent($this->visitor->send('0'));
        $this->assertSaved(['0']);
    }

    public function test_text_that_postgres_cannot_hold_is_cleaned_instead_of_failing(): void
    {
        $this->assertSent($this->visitor->send("broken \xFF and null \0 here"));

        $this->assertSaved(['broken ? and null  here']);
    }

    /**
     * Two tabs share one cookie. What a page says it's writing as is what counts.
     */
    public function test_a_page_sends_under_the_name_it_shows(): void
    {
        $firstTab = $this->visitor->writeForm('From the first tab');
        $this->visitor->writeAs('Seatmate')->send('From the second tab');

        $this->visitor->post('/write', $firstTab)->assertRedirect('/sent');

        $this->visitor->get('/sent')->assertSeeTextInOrder(['From the first tab', 'Secret Admirer']);
        $this->visitor->get('/mine')->assertSeeTextInOrder(['From the first tab', 'Secret Admirer', 'From the second tab', 'Seatmate']);
        $this->assertSame(
            ['From the second tab' => 'Seatmate', 'From the first tab' => 'Secret Admirer'],
            DB::table('confessions')->orderBy('id')->pluck('preferred_name', 'confession')->all(),
        );
    }

    /**
     * Some phones and apps throw cookies away while a page is still open. The name in the page
     * makes up for that, so sending works, and so does reading it afterwards.
     */
    public function test_a_page_still_sends_after_the_browser_has_lost_its_cookies(): void
    {
        $page = $this->visitor->writeForm('From an old page');
        $this->visitor->cookies = [];

        $this->visitor->post('/write', $page)->assertRedirect('/sent');

        $this->visitor->get('/sent')->assertSeeTextInOrder(['From an old page', 'Secret Admirer']);
        $this->visitor->get('/mine')->assertSeeText('From an old page');
    }

    public function test_the_sent_page_shows_the_text_from_the_spec_in_order(): void
    {
        // Postgres sets the time, so check against its clock.
        $quote = $this->assertSent($this->visitor->send('Hello'));
        $time = Carbon::parse(DB::table('confessions')->value('confessed_at'))->setTimezone('Asia/Manila');

        $this->visitor->get('/sent')
            ->assertSee('<title>You said it | Say It to Onin</title>', false)
            ->assertSeeTextInOrder([
                'You said it.',
                "That might not have been easy. It's under my door now, and a little less heavy on your side.",
                'This slid back for you:',
                $quote,
                'Screenshot it for the days you doubt it.',
                'Knock again',
                'My confessions',
                'What happens next',
                'I find it on my floor.',
                'I read it. Probably twice.',
                'I wonder who you are. Forever.',
                "I can't write back, because I won't know where to send it.",
                'What you said',
                'Hello',
                'Secret Admirer',
                $time->format('j M Y, g:i A'),
            ])
            // Someone stands behind the door.
            ->assertSee('<div class="light has-feet"', false);
    }

    /**
     * The sender picks another name and goes back to the Sent page.
     */
    public function test_the_sent_page_keeps_the_name_after_a_name_change(): void
    {
        $this->visitor->send('Hello');
        $this->visitor->writeAs('Seatmate');

        $this->visitor->get('/sent')->assertSeeText(['Hello', 'Secret Admirer'])->assertDontSeeText('Seatmate');
    }

    public function test_there_is_no_sent_page_before_anything_is_sent(): void
    {
        $this->visitor->get('/sent')->assertRedirect('/');
    }

    /**
     * Check 12.
     */
    public function test_while_the_door_is_shut_nothing_new_is_saved_and_my_confessions_still_works(): void
    {
        $shut = "The door is shut for now. I'm not taking new confessions.";
        $sent = ['submit_key' => (string) Str::uuid()];
        $quote = $this->assertSent($this->visitor->send('Before it was shut', $sent));

        DB::table('site_settings')->update(['is_open' => false]);

        $this->visitor->send('After it was shut')->assertForbidden()->assertExactJson(['refused' => $shut, 'isOpen' => false]);

        // As an ordinary form post, the text comes back, so the sender can copy it.
        $this->visitor->post('/write', $this->visitor->writeForm('After it was shut'))
            ->assertForbidden()
            ->assertSeeText($shut)
            ->assertDontSeeText('Let it go')
            ->assertSee("\nAfter it was shut</textarea>", false);

        // This one did get through before that, so don't say it didn't.
        $this->assertSame($quote, $this->assertSent($this->visitor->send('Before it was shut', $sent)));

        $this->assertSaved(['Before it was shut']);
        $this->visitor->get('/mine')->assertOk()->assertSeeText('Before it was shut');

        DB::table('site_settings')->update(['is_open' => true]);
        $this->assertSent($this->visitor->send('Open again'));
    }

    /**
     * Returns the note that slides back.
     */
    private function assertSent(TestResponse $answer): string
    {
        $quote = $answer->assertOk()->json('quote');

        $answer->assertExactJson(['saved' => true, 'quote' => $quote]);
        $this->assertContains($quote, Quotes::ALL);

        return $quote;
    }

    /**
     * @param  list<string>  $confessions
     */
    private function assertSaved(array $confessions): void
    {
        $this->assertSame($confessions, DB::table('confessions')->orderBy('id')->pluck('confession')->all());
    }
}
