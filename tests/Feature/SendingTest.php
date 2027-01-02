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
                ->assertSee('<p class="slip-text" dir="auto">'.e(self::HOSTILE).'</p>', false);
        }
    }

    /**
     * SPEC.md, section 9. The browser tests cover how the page's script shows it.
     */
    public function test_a_note_slides_back_and_the_next_confession_gets_the_next_one(): void
    {
        foreach (['First', 'Second'] as $text) {
            $quote = $this->assertSent($this->visitor->send($text));

            $this->assertSame(Quotes::for(DB::table('confessions')->max('id')), $quote);
        }

        $this->assertEqualsCanonicalizing(Quotes::ALL, array_map(Quotes::for(...), range(101, 100 + count(Quotes::ALL))));
    }

    /**
     * Check 32. When someone opens the page again, the white copy has reached Onin long ago.
     */
    public function test_the_white_copy_slides_into_the_envelope_only_right_after_sending(): void
    {
        foreach (['First', 'Second'] as $text) {
            $this->visitor->send($text);

            $this->visitor->get('/sent')->assertSee('class="white-copy"', false);
            $this->visitor->get('/sent')->assertSeeText($text)->assertDontSee('class="white-copy"', false);
        }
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
        $this->visitor->get('/sent')->assertSeeText('As Secret Admirer,')->assertDontSeeText('Seatmate');
    }

    /**
     * Check 9. The table's own limits are in ConfessionsTableTest.
     */
    public function test_5000_characters_are_saved_and_5001_are_refused(): void
    {
        // 1,000 lines of "ñ😀ab" and a line break, which a form makes two characters.
        $longest = str_repeat("ñ😀ab\r\n", 1000);

        $this->visitor->send($longest.'x')->assertUnprocessable()->assertExactJson([
            'refused' => "That's over 5,000 characters. Shorten it a little and send again.",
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
                'refused' => 'Write something first.',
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

        $this->visitor->get('/sent')->assertSeeTextInOrder(['As Secret Admirer,', 'From the first tab']);
        $this->visitor->get('/mine')->assertSeeTextInOrder(['Secret Admirer', 'From the first tab', 'Seatmate', 'From the second tab']);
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

        $this->visitor->get('/sent')->assertSeeTextInOrder(['As Secret Admirer,', 'From an old page']);
        $this->visitor->get('/mine')->assertSeeText('From an old page');
    }

    public function test_the_sent_page_shows_the_text_from_the_spec_in_order(): void
    {
        // Postgres sets the time, so check against its clock.
        $this->assertSent($this->visitor->send('Hello'));
        $time = Carbon::parse(DB::table('confessions')->value('confessed_at'))->setTimezone('Asia/Manila');
        $slip = ['Your anonymous name', 'Secret Admirer', 'To', 'Onin', 'Date', $time->format('j M Y'), 'Write your confession here', 'Hello'];

        $this->visitor->get('/sent')
            ->assertSee('<title>Sent to ONIN | Say It to Onin</title>', false)
            ->assertSeeTextInOrder([
                'Sent to ONIN.',
                'As Secret Admirer, '.$time->format('j M Y, g:i A').'.',
                "That might not have been easy to write. Whether your words make me smile or make me think, I'm grateful you chose to share them. To read it later, just open My confessions in this browser.",
                // The white copy, on its way into the envelope, and then the pink one.
                ...$slip, ...$slip,
                'Your copy', 'My confessions',
                'Write another',
                'My confessions',
            ]);
    }

    /**
     * The sender picks another name and goes back to the Sent page.
     */
    public function test_the_sent_page_keeps_the_name_after_a_name_change(): void
    {
        $this->visitor->send('Hello');
        $this->visitor->writeAs('Seatmate');

        $this->visitor->get('/sent')->assertSeeText('As Secret Admirer,')->assertDontSeeText('Seatmate');
    }

    public function test_there_is_no_sent_page_before_anything_is_sent(): void
    {
        $this->visitor->get('/sent')->assertRedirect('/');
    }

    /**
     * Check 12.
     */
    public function test_while_switched_off_nothing_new_is_saved_and_my_confessions_still_works(): void
    {
        $off = "Onin isn't taking new confessions right now.";
        $sent = ['submit_key' => (string) Str::uuid()];
        $quote = $this->assertSent($this->visitor->send('Before the switch', $sent));

        DB::table('site_settings')->update(['is_open' => false]);

        $this->visitor->send('After the switch')->assertForbidden()->assertExactJson(['refused' => $off, 'isOpen' => false]);

        // As an ordinary form post, the text comes back, so the sender can copy it.
        $this->visitor->post('/write', $this->visitor->writeForm('After the switch'))
            ->assertForbidden()
            ->assertSeeText($off)
            ->assertDontSeeText('Yes, send it')
            ->assertSee("\nAfter the switch</textarea>", false);

        // This one did get through before the switch, so don't say it didn't.
        $this->assertSame($quote, $this->assertSent($this->visitor->send('Before the switch', $sent)));

        $this->assertSaved(['Before the switch']);
        $this->visitor->get('/mine')->assertOk()->assertSeeText('Before the switch');

        DB::table('site_settings')->update(['is_open' => true]);
        $this->assertSent($this->visitor->send('Switched on again'));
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
