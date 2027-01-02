<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 5: nobody can tell who sent something, not even Onin. NoTracesTest looks for
 * everything else the site could keep.
 */
class AnonymousTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Check 1.
     */
    public function test_a_confession_is_a_made_up_name_the_words_and_a_time(): void
    {
        $visitor = new Visitor($this);
        $visitor->writeAs('Secret Admirer')->send('Salamat, Onin.', [
            // Nothing else gets in, whatever a page sends.
            'google_id' => '7', 'google_name' => 'Maria', 'google_email' => 'maria@example.com', 'ip' => '203.0.113.1',
        ]);

        $row = (array) DB::table('confessions')->sole();
        $this->assertSame(
            ['preferred_name' => 'Secret Admirer', 'confession' => 'Salamat, Onin.'],
            array_intersect_key($row, ['preferred_name' => 1, 'confession' => 1]),
        );
        // A scrambled key that only the sender's own browser has, and one that keeps a retry from
        // being saved twice. The last three are from the days of the Google login, and empty now.
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $row['code_hash']);
        $this->assertTrue(Str::isUuid($row['submit_key']));
        $this->assertSame([null, null, null], [$row['google_id'], $row['google_name'], $row['google_email']]);
        $this->assertEqualsCanonicalizing([
            'id', 'preferred_name', 'confession', 'confessed_at', 'code_hash', 'submit_key',
            'google_id', 'google_name', 'google_email',
        ], array_keys($row));
    }

    /**
     * Someone who sends one as "Secret Admirer" and one as "Seatmate" is two people to Onin.
     */
    public function test_nothing_says_that_two_names_are_from_the_same_browser(): void
    {
        $visitor = new Visitor($this);

        // The same words too, from a page that is still open.
        $key = ['submit_key' => (string) Str::uuid()];
        $visitor->writeAs('Secret Admirer')->send('First', $key);
        $visitor->writeAs('Seatmate')->send('Second', $key);
        $visitor->writeAs('secret admirer')->send('Third');

        [$first, $second, $third] = DB::table('confessions')->orderBy('id')->get(['code_hash', 'submit_key'])->map(fn (object $row): array => (array) $row)->all();

        $this->assertSame([], array_intersect($first, $second));
        $this->assertSame([], array_intersect($first, $third));
        $this->assertSame([], array_intersect($second, $third));
    }

    /**
     * People who logged in with Google before 2 January 2027 still have a cookie with their Google
     * name and email for a while.
     */
    public function test_the_cookie_of_the_google_login_is_thrown_away_unread(): void
    {
        foreach (['/', '/privacy', '/mine', '/admin/login'] as $page) {
            $visitor = new Visitor($this);
            $visitor->cookies['sender'] = 'anything';

            $visitor->get($page)->assertOk();

            $this->assertArrayNotHasKey('sender', $visitor->cookies);
        }

        $this->assertSame([], array_filter(
            (new Visitor($this))->get('/')->headers->getCookies(),
            fn ($cookie): bool => $cookie->getName() === 'sender',
        ));
    }

    /**
     * Confessions from those days keep what they have until Onin decides, and nobody sees it.
     */
    public function test_a_google_account_from_before_is_never_shown(): void
    {
        // The table refuses a new one like this.
        DB::statement('alter table confessions drop constraint confessions_are_anonymous');
        $id = DB::table('confessions')->insertGetId([
            'preferred_name' => 'Secret Admirer',
            'confession' => 'From before',
            'confessed_at' => '2026-12-28 13:14:00+00',
            'google_id' => '110169484474386276334',
            'google_name' => 'Maria Santos',
            'google_email' => 'maria.santos@example.com',
            'submit_key' => (string) Str::uuid(),
        ]);
        $onin = (new Visitor($this))->logIn();

        foreach ([$onin->get('/admin')->getContent(), $onin->get('/admin/csv')->streamedContent()] as $shown) {
            $this->assertStringContainsString('From before', $shown);

            foreach (['110169484474386276334', 'Maria', 'maria.santos'] as $private) {
                $this->assertStringNotContainsString($private, $shown);
            }
        }

        // It can still be deleted.
        $onin->post('/admin/delete', ['confession' => $id])->assertRedirect('/admin?page=1');
        $this->assertSame(0, DB::table('confessions')->count());
    }
}
