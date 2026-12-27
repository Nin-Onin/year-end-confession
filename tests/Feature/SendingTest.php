<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\FakeGoogle;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, sections 4, 5 and 10: saving a confession. NothingIsLostTest covers
 * what happens when it can't be saved.
 */
class SendingTest extends TestCase
{
    use RefreshDatabase;

    private const HOSTILE = "\n\n  <script>alert(1)</script> & \"quotes\" 😀 ñ\n\n\n\n\n\n\n\n\n\nafter ten line breaks  \n\n";

    private Visitor $visitor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->visitor = (new Visitor($this))->logInWithGoogle('maria.santos@gmail.com')->writeAs('Secret Admirer');
    }

    public function test_it_saves_the_name_the_text_and_the_google_account(): void
    {
        $this->visitor->send('Salamat, Onin.')->assertExactJson(['saved' => true]);

        $this->assertSame([
            'preferred_name' => 'Secret Admirer',
            'confession' => 'Salamat, Onin.',
            // Only confessions from before the Google login have a code.
            'code_hash' => null,
            'google_id' => FakeGoogle::account('maria.santos@gmail.com')['sub'],
            'google_name' => 'Maria Santos',
            'google_email' => 'maria.santos@gmail.com',
        ], Arr::except((array) DB::table('confessions')->sole(), ['id', 'confessed_at', 'submit_key']));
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
     * SPEC.md, section 9. After that, the envelope is closed from the start.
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

        // The first answer got lost, so the same text is sent again.
        $this->visitor->send('First', $key)->assertExactJson(['saved' => true]);
        $this->visitor->send('First', $key)->assertExactJson(['saved' => true]);
        $this->assertSaved(['First']);

        // An old page sends its key again with new text, and that answer gets lost too.
        $this->visitor->send('Second', $key)->assertExactJson(['saved' => true]);
        $this->visitor->send('Second', $key)->assertExactJson(['saved' => true]);
        $this->assertSaved(['First', 'Second']);

        // The same words again, on purpose, come with a key of their own.
        $this->visitor->send('First')->assertExactJson(['saved' => true]);
        $this->assertSaved(['First', 'Second', 'First']);
    }

    public function test_a_retry_under_another_name_shows_the_name_it_was_saved_under(): void
    {
        $key = ['submit_key' => (string) Str::uuid()];
        $this->visitor->send('Hello', $key);

        $this->visitor->writeAs('Seatmate')->send('Hello', $key)->assertExactJson(['saved' => true]);

        $this->assertSaved(['Hello']);
        $this->visitor->get('/sent')->assertSeeText('As Secret Admirer,');
    }

    /**
     * An old page is still open when the next person on this phone logs in. Both of them get
     * their own confession, even with the same words.
     */
    public function test_a_retry_from_another_account_is_a_confession_of_its_own(): void
    {
        $key = ['submit_key' => (string) Str::uuid()];
        $this->visitor->send('Hello', $key)->assertExactJson(['saved' => true]);

        $this->visitor->logInWithGoogle('ana@gmail.com')->writeAs('Seatmate')->send('Hello', $key)->assertExactJson(['saved' => true]);

        $this->assertSame(
            ['maria.santos@gmail.com', 'ana@gmail.com'],
            DB::table('confessions')->orderBy('id')->pluck('google_email')->all(),
        );
        $this->visitor->get('/sent')->assertSeeText('As Seatmate,');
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
            'isLoggedIn' => true,
        ]);
        $this->assertSaved([]);

        $this->visitor->send($longest)->assertExactJson(['saved' => true]);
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
                'isLoggedIn' => true,
            ]);
        }

        $this->visitor->send('0')->assertExactJson(['saved' => true]);
        $this->assertSaved(['0']);
    }

    public function test_text_that_postgres_cannot_hold_is_cleaned_instead_of_failing(): void
    {
        $this->visitor->send("broken \xFF and null \0 here")->assertExactJson(['saved' => true]);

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

        $this->visitor->get('/sent')->assertSeeText('As Secret Admirer,');
        $this->assertSame(
            ['From the second tab' => 'Seatmate', 'From the first tab' => 'Secret Admirer'],
            DB::table('confessions')->orderBy('id')->pluck('preferred_name', 'confession')->all(),
        );
    }

    public function test_the_sent_page_shows_the_name_the_manila_time_and_how_to_read_it_later(): void
    {
        // Postgres sets the time, so check against its clock.
        $this->visitor->send('Hello');
        $time = Carbon::parse(DB::table('confessions')->value('confessed_at'))->setTimezone('Asia/Manila');

        $this->visitor->get('/sent')
            ->assertSeeTextInOrder([
                'Sent to ONIN.',
                'As Secret Admirer, '.$time->format('j M Y, g:i A').'.',
                'To read it later, log in with the same Google account and open My confessions.',
                'Your preferred name', 'Secret Admirer', 'To', 'Onin', 'Date', $time->format('j M Y'),
                'Confession', 'Hello',
                'Your copy', 'My confessions',
                'Write another',
                'My confessions',
            ])
            ->assertDontSeeText(['contact you', 'maria.santos@gmail.com']);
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
        $sent = ['submit_key' => (string) Str::uuid()];
        $this->visitor->send('Before the switch', $sent);

        DB::table('site_settings')->update(['is_open' => false]);

        $this->visitor->send('After the switch')->assertForbidden()->assertExactJson([
            'refused' => "Onin isn't taking new confessions right now.",
            'isOpen' => false,
            'isLoggedIn' => true,
        ]);

        // As an ordinary form post, the text comes back, so the sender can copy it.
        $this->visitor->post('/write', $this->visitor->writeForm('After the switch'))
            ->assertForbidden()
            ->assertSeeText("Onin isn't taking new confessions right now.")
            ->assertDontSeeText('Yes, send it')
            ->assertSee("\nAfter the switch</textarea>", false);

        // This one did get through before the switch, so don't say it didn't.
        $this->visitor->send('Before the switch', $sent)->assertExactJson(['saved' => true]);

        $this->assertSaved(['Before the switch']);
        $this->visitor->get('/mine')->assertOk()->assertSeeText('Before the switch');

        DB::table('site_settings')->update(['is_open' => true]);
        $this->visitor->send('Switched on again')->assertExactJson(['saved' => true]);
    }

    /**
     * Check 29. The page is still open, but the login is over, or it's another person's now.
     */
    public function test_a_page_sends_only_for_the_account_it_shows(): void
    {
        $loggedOut = [
            'refused' => "You're logged out. Your message is still here. Log in again, then send it.",
            'isOpen' => true,
            'isLoggedIn' => false,
        ];
        $page = $this->visitor->writeForm('From Maria');

        $this->visitor->post('/logout');
        $this->visitor->send('', $page)->assertUnauthorized()->assertExactJson($loggedOut);
        // Someone without a login who leaves the account out, or makes one up.
        $this->visitor->send('', ['account' => null] + $page)->assertUnauthorized();
        $this->visitor->send('', ['account' => ''] + $page)->assertUnauthorized();

        $this->visitor->logInWithGoogle('ana@gmail.com')->writeAs('Seatmate');
        $this->visitor->send('', $page)->assertUnauthorized()->assertExactJson($loggedOut);
        $this->visitor->send('', ['account' => ['ana@gmail.com']] + $page)->assertUnauthorized();
        $this->assertSaved([]);

        // Maria logs in again in another tab. The first page works again, name and all.
        $this->visitor->logInWithGoogle('maria.santos@gmail.com');
        $this->visitor->send('', $page)->assertExactJson(['saved' => true]);
        $this->assertSaved(['From Maria']);
        $this->visitor->get('/sent')->assertSeeText('As Secret Admirer,');
    }

    /**
     * @param  list<string>  $confessions
     */
    private function assertSaved(array $confessions): void
    {
        $this->assertSame($confessions, DB::table('confessions')->orderBy('id')->pluck('confession')->all());
    }
}
