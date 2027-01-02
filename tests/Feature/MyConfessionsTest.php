<?php

namespace Tests\Feature;

use App\Confessions\MyNames;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, sections 4 and 5: a confession opens only in the browser that sent it, besides for
 * Onin.
 */
class MyConfessionsTest extends TestCase
{
    use RefreshDatabase;

    private const NOTHING = 'Nothing sent from this browser yet.';

    /**
     * Checks 2 and 4.
     */
    public function test_two_people_with_the_same_name_never_see_each_other(): void
    {
        $ana = (new Visitor($this))->writeAs('Secret Admirer');
        $ben = (new Visitor($this))->writeAs('Secret Admirer');
        $ana->send('From Ana')->assertOk();
        $ben->send('From Ben')->assertOk();

        $ana->get('/mine')->assertSeeText('From Ana')->assertDontSee('From Ben');
        $ben->get('/mine')->assertSeeText('From Ben')->assertDontSee('From Ana');

        // Someone new makes up the same name and sends nothing.
        (new Visitor($this))->writeAs('Secret Admirer')->get('/mine')
            ->assertSeeTextInOrder(['My confessions', self::NOTHING, 'Message to Onin'])
            ->assertDontSee(['From Ana', 'From Ben']);
        $this->assertSame(2, DB::table('confessions')->count());
    }

    /**
     * Check 3.
     */
    public function test_everything_from_one_browser_is_together_whatever_the_name(): void
    {
        $visitor = new Visitor($this);

        foreach (['Secret Admirer' => 'First', 'Seatmate' => 'Second', 'Ghost of Room 204' => 'Third'] as $name => $confession) {
            $visitor->writeAs($name)->send($confession);
        }
        // Back to a name from before.
        $visitor->writeAs('Secret Admirer')->send('Fourth');

        $visitor->get('/mine')
            ->assertSeeTextInOrder([
                'My confessions',
                'Secret Admirer', 'Fourth',
                'Ghost of Room 204', 'Third',
                'Seatmate', 'Second',
                'Secret Admirer', 'First',
                'Hide from this device',
            ])
            ->assertDontSeeText(self::NOTHING);

        // In any other browser there's nothing.
        (new Visitor($this))->get('/mine')->assertSeeText(self::NOTHING)->assertDontSee(['First', 'Secret Admirer']);
    }

    public function test_confessions_show_newest_first_with_their_names_in_manila_time(): void
    {
        $visitor = new Visitor($this);

        foreach (['Seatmate', 'Secret Admirer'] as $name) {
            $visitor->writeAs($name)->send("From {$name} today");
        }
        $keys = DB::table('confessions')->pluck('code_hash', 'preferred_name');

        foreach ([
            ['Seatmate', 'First', '2026-12-26 16:30:00+00'],
            ['Secret Admirer', 'Second', '2026-12-27 01:00:00+00'],
            ['Secret Admirer', 'Third', '2026-12-27 13:14:00+00'],
            ['Seatmate', 'Fourth', '2099-06-01 04:05:00+00'],
        ] as [$name, $confession, $time]) {
            DB::table('confessions')->insert([
                'preferred_name' => $name,
                'confession' => $confession,
                'confessed_at' => $time,
                'code_hash' => $keys[$name],
                'submit_key' => (string) Str::uuid(),
            ]);
        }

        $page = $visitor->get('/mine')->assertSeeTextInOrder([
            'My confessions',
            'Your anonymous name', 'Seatmate',
            '1 Jun 2099, 12:05 PM', 'Fourth',
            // The newest comes first, so an earlier name can come back.
            'Your anonymous name', 'Secret Admirer',
            'From Secret Admirer today',
            'Your anonymous name', 'Seatmate',
            'From Seatmate today',
            // Two in a row under one name are on one copy.
            'Your anonymous name', 'Secret Admirer',
            '27 Dec 2026, 9:14 PM', 'Third',
            '27 Dec 2026, 9:00 AM', 'Second',
            'Your anonymous name', 'Seatmate',
            // Still the 26th in UTC.
            '27 Dec 2026, 12:30 AM', 'First',
        ])->getContent();

        $this->assertSame(5, substr_count($page, '<p class="slip-label">Your anonymous name</p>'));
    }

    public function test_the_back_arrow_leads_to_the_first_page(): void
    {
        $visitor = (new Visitor($this))->writeAs('Seatmate');
        $pages = [$visitor->get('/mine')];
        $visitor->send('Hello');
        $pages[] = $visitor->get('/mine');

        foreach ($pages as $page) {
            $page->assertOk()->assertSee('<a href="/" class="button back" aria-label="Back">', false);
        }
    }

    /**
     * Check 13, for a shared phone. Onin still has everything.
     */
    public function test_hiding_takes_the_keys_out_of_the_browser_and_deletes_nothing(): void
    {
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');

        $visitor->get('/mine')->assertSeeTextInOrder([
            'Hide from this device',
            "They'll be gone from this browser for good. I'll still have them.",
            'Yes, hide them',
        ]);
        $visitor->post('/mine/hide')->assertRedirect('/mine');

        $this->assertArrayNotHasKey(MyNames::COOKIE, $visitor->cookies);
        $visitor->get('/mine')->assertSeeText(self::NOTHING)->assertDontSee(['Salamat', 'Secret Admirer']);
        $visitor->get('/sent')->assertRedirect('/');
        $visitor->get('/write')->assertRedirect('/name');
        $visitor->get('/name')->assertSee('value=""', false)->assertDontSee('Secret Admirer');

        // The same name again is a new one, with a new key.
        $visitor->writeAs('Secret Admirer')->get('/mine')->assertSeeText(self::NOTHING);
        $this->assertSame('Salamat, Onin.', DB::table('confessions')->value('confession'));
    }

    /**
     * Browsers drop a cookie over 4 KB without a word, and every key would go with it.
     */
    public function test_someone_with_many_long_names_keeps_the_newest_ones(): void
    {
        $visitor = new Visitor($this);

        for ($i = 10; $i < 40; $i++) {
            $visitor->writeAs(str_repeat('😀', 38).$i)->send("Number {$i}")->assertOk();
        }

        $this->assertLessThan(4000, strlen(MyNames::COOKIE.'='.$visitor->cookies[MyNames::COOKIE]));
        $visitor->get('/mine')->assertSeeTextInOrder(['Number 39', 'Number 38', 'Number 37', 'Number 36'])->assertDontSeeText('Number 10');
        $this->assertSame(30, DB::table('confessions')->count());
    }

    /**
     * Nobody can get at someone else's confessions with a cookie they wrote themselves, and a
     * broken one breaks nothing.
     */
    #[DataProvider('madeUpCookies')]
    public function test_a_made_up_cookie_opens_nothing(string $value, bool $isEncrypted = true): void
    {
        (new Visitor($this))->writeAs('Secret Admirer')->send('Salamat, Onin.');
        $encrypter = $this->app->make('encrypter');
        $visitor = new Visitor($this);
        $visitor->cookies[MyNames::COOKIE] = $isEncrypted
            ? $encrypter->encrypt(CookieValuePrefix::create(MyNames::COOKIE, $encrypter->getKey()).$value, false)
            : $value;

        $visitor->get('/mine')->assertOk()->assertSeeText(self::NOTHING)->assertDontSee('Salamat');
        $visitor->get('/write')->assertRedirect('/name');
        $visitor->writeAs('Seatmate')->get('/write')->assertSeeTextInOrder(['Your anonymous name', 'Seatmate']);
    }

    /**
     * @return array<string, array{0: string, 1?: bool}>
     */
    public static function madeUpCookies(): array
    {
        return [
            'not encrypted' => ['[["Secret Admirer","aaaaaaaaaaaaaaaaaaaaaa"]]', false],
            'no list' => ['"Secret Admirer"'],
            'broken' => ['[["Secret Admirer"'],
            'without a key' => ['[["Secret Admirer"]]'],
            'with a key of the wrong kind' => ['[["Secret Admirer","%"],["Secret Admirer",["a"]],[["a"],"aaaaaaaaaaaaaaaaaaaaaa"],5,null]'],
        ];
    }

    /**
     * Otherwise the Back button could show them again after hiding them.
     */
    public function test_browsers_are_told_not_to_keep_personal_pages(): void
    {
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');

        foreach (['/', '/name', '/write', '/sent', '/mine'] as $page) {
            $this->assertStringContainsString('no-store', $visitor->get($page)->assertOk()->headers->get('Cache-Control'));
        }
    }
}
