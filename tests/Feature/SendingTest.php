<?php

namespace Tests\Feature;

use App\Confessions\Code;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $this->visitor = (new Visitor($this))->writeAs('Secret Admirer');
    }

    public function test_it_saves_the_name_the_text_and_only_the_hash_of_the_code(): void
    {
        $this->visitor->send('Salamat, Onin.')->assertExactJson(['saved' => true]);

        $row = (array) DB::table('confessions')->sole();
        $code = $this->visitor->code();

        $this->assertSame('Secret Admirer', $row['anonymous_name']);
        $this->assertSame('Salamat, Onin.', $row['confession']);
        $this->assertSame(hash_hmac('sha256', str_replace('-', '', $code), config('app.key')), $row['code_hash']);
        $this->assertSame(
            ['id', 'anonymous_name', 'confession', 'confessed_at', 'code_hash', 'submit_key'],
            array_keys($row),
        );
        $this->assertStringNotContainsString(str_replace('-', '', $code), json_encode($row));
    }

    /**
     * Check 8, for the sender. AdminPageTest covers what Onin sees.
     */
    public function test_text_is_kept_and_shown_exactly_as_typed(): void
    {
        // A form sends every line break as two characters.
        $this->visitor->send(str_replace("\n", "\r\n", self::HOSTILE));

        $this->assertSame(self::HOSTILE, DB::table('confessions')->value('confession'));

        $page = $this->visitor->get('/mine')->assertDontSee('<script>alert(1)</script>', false)->getContent();
        $this->assertStringContainsString('<p class="whitespace-pre-wrap" dir="auto">'.e(self::HOSTILE).'</p>', $page);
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
        $code = $this->visitor->code();

        // Two copies would show Onin that both names are one person.
        $this->visitor->writeAs('Seatmate')->send('Hello', $key)->assertExactJson(['saved' => true]);

        $this->assertSaved(['Hello']);
        $this->visitor->get('/sent')->assertSeeText('As Secret Admirer,')->assertSeeText($code);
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
            DB::table('confessions')->orderBy('id')->pluck('anonymous_name', 'confession')->all(),
        );
    }

    public function test_the_sent_page_shows_the_name_the_manila_time_and_the_code(): void
    {
        // Postgres sets the time, so check against its clock.
        $this->visitor->send('Hello');
        $time = Carbon::parse(DB::table('confessions')->value('confessed_at'))->setTimezone('Asia/Manila');

        $this->visitor->get('/sent')
            ->assertSeeTextInOrder([
                'Sent to ONIN.',
                'As Secret Admirer, '.$time->format('j M Y, g:i A').'.',
                'Your code:',
                $this->visitor->code(),
                'What is this code for?',
                'It opens your confessions on another phone or browser. Go to My confessions, type the code and tap Open.',
                'Save it now and keep it private. Nobody can recover it.',
                'Write another',
                'My confessions',
            ]);
    }

    /**
     * The sender picks another name and goes back to the Sent page to copy the code.
     */
    public function test_the_sent_page_keeps_the_name_and_the_code_after_a_name_change(): void
    {
        $this->visitor->send('Hello');
        $code = $this->visitor->code();
        $this->visitor->writeAs('Seatmate');

        $this->visitor->get('/sent')->assertSeeText('As Secret Admirer,')->assertDontSeeText('Seatmate');
        $this->assertSame($code, $this->visitor->code());
    }

    public function test_there_is_no_sent_page_before_anything_is_sent(): void
    {
        $this->visitor->get('/sent')->assertRedirect('/');
    }

    /**
     * SPEC.md, section 11.
     */
    public function test_a_bot_that_fills_in_the_hidden_field_is_told_it_worked(): void
    {
        $this->visitor->send('Buy now', ['subject' => 'Buy now'])->assertExactJson(['saved' => true]);
        $this->visitor->post('/write', $this->visitor->writeForm('Buy now', ['subject' => 'x']))->assertRedirect('/sent');
        $this->visitor->get('/sent')->assertSeeText('Sent to ONIN.');

        $this->assertSaved([]);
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
     * The cookie is gone but the page is still open. Saving first would put the
     * confession under a code that nobody ever sees.
     */
    public function test_without_its_cookie_a_page_gets_a_new_code_before_anything_is_saved(): void
    {
        $this->visitor->cookies = [];
        $form = ['submit_key' => (string) Str::uuid()];

        $this->visitor->send('Hello', $form)->assertConflict()->assertJson(['again' => true]);
        $this->assertSaved([]);

        $this->visitor->send('Hello', $form)->assertExactJson(['saved' => true]);
        $this->assertSaved(['Hello']);
        $this->assertSame(
            Code::read($this->visitor->code())->hash(),
            DB::table('confessions')->value('code_hash'),
        );
    }

    /**
     * @param  list<string>  $confessions
     */
    private function assertSaved(array $confessions): void
    {
        $this->assertSame($confessions, DB::table('confessions')->orderBy('id')->pluck('confession')->all());
    }
}
