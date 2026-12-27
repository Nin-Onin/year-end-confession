<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use App\Confessions\Sender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\FakeGoogle;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, sections 4 and 5: only the sender can read a confession, besides Onin.
 */
class MyConfessionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Checks 2 and 4.
     */
    public function test_two_people_with_the_same_name_never_see_each_other(): void
    {
        $ana = (new Visitor($this))->logInWithGoogle('ana@gmail.com')->writeAs('Secret Admirer');
        $ben = (new Visitor($this))->logInWithGoogle('ben@gmail.com')->writeAs('Secret Admirer');
        $ana->send('From Ana')->assertExactJson(['saved' => true]);
        $ben->send('From Ben')->assertExactJson(['saved' => true]);

        $ana->get('/mine')->assertSeeText('From Ana')->assertDontSee(['From Ben', 'ben@gmail.com']);
        $ben->get('/mine')->assertSeeText('From Ben')->assertDontSee(['From Ana', 'ana@gmail.com']);

        // Someone new types the same name and sends nothing.
        (new Visitor($this))->writeAs('Secret Admirer')->get('/mine')
            ->assertSeeTextInOrder(['Nothing sent with this account yet.', 'Message to Onin'])
            ->assertDontSee(['From Ana', 'From Ben']);
    }

    /**
     * Check 3.
     */
    public function test_the_same_account_opens_the_same_confessions_in_another_browser(): void
    {
        (new Visitor($this))->logInWithGoogle('maria@gmail.com')->writeAs('Secret Admirer')->send('Salamat, Onin.');

        $fresh = new Visitor($this);
        $fresh->get('/mine')
            ->assertSeeTextInOrder(['Log in to read what you sent.', 'Continue with Google'])
            ->assertDontSee(['Salamat', 'Secret Admirer']);
        $fresh->logInWithGoogle('maria@gmail.com')->get('/mine')->assertSeeText(['Secret Admirer', 'Salamat, Onin.']);

        // The name from last time is filled in, so nobody has to remember it.
        $fresh->get('/name')->assertSee('value="Secret Admirer"', false);
        (new Visitor($this))->logInWithGoogle('ana@gmail.com')->get('/name')->assertSee('value=""', false);
    }

    /**
     * SPEC.md, section 5: an email address can change or move to another person. The ID
     * number of the account can't.
     */
    public function test_the_id_number_of_the_account_counts_and_not_the_email(): void
    {
        $maria = FakeGoogle::account('maria@gmail.com')['sub'];
        $this->save('From Maria, before a new email', $maria, 'maria.santos@gmail.com');
        $this->save('From the one who had this email before', '7', 'maria@gmail.com');

        (new Visitor($this))->logInWithGoogle('maria@gmail.com')->get('/mine')
            ->assertSeeText('From Maria, before a new email')
            ->assertDontSeeText('From the one who had this email before');
    }

    public function test_confessions_show_newest_first_with_their_names_in_manila_time(): void
    {
        $visitor = (new Visitor($this))->logInWithGoogle('maria@gmail.com');
        $id = FakeGoogle::account('maria@gmail.com')['sub'];

        foreach ([
            ['Seatmate', 'First', '2026-12-26 16:30:00+00'],
            ['Secret Admirer', 'Second', '2026-12-27 01:00:00+00'],
            ['Secret Admirer', 'Third', '2026-12-27 13:14:00+00'],
            ['Seatmate', 'Fourth', '2027-06-01 04:05:00+00'],
        ] as [$name, $confession, $time]) {
            $this->save($confession, $id, 'maria@gmail.com', $name, $time);
        }

        $page = $visitor->get('/mine')->assertSeeTextInOrder([
            'My confessions',
            'Your preferred name', 'Seatmate',
            '1 Jun 2027, 12:05 PM', 'Fourth',
            // Two in a row under one name are on one copy.
            'Your preferred name', 'Secret Admirer',
            '27 Dec 2026, 9:14 PM', 'Third',
            '27 Dec 2026, 9:00 AM', 'Second',
            // The newest comes first, so an earlier name can come back.
            'Your preferred name', 'Seatmate',
            // Still the 26th in UTC.
            '27 Dec 2026, 12:30 AM', 'First',
        ])->getContent();

        $this->assertSame(3, substr_count($page, '<p class="slip-label">Your preferred name</p>'));
    }

    /**
     * Before the login too, and before the first message.
     */
    public function test_the_back_arrow_leads_to_the_first_page_and_log_out_is_only_there(): void
    {
        $visitor = new Visitor($this);
        $pages = [$visitor->get('/mine')];
        $visitor->logInWithGoogle('maria@gmail.com')->writeAs('Seatmate');
        $pages[] = $visitor->get('/mine');
        $visitor->send('Hello');
        $pages[] = $visitor->get('/mine');

        foreach ($pages as $page) {
            $page->assertOk()
                ->assertSee('<a href="/" class="button back" aria-label="Back">', false)
                ->assertDontSeeText(['Logged in as', 'maria@gmail.com', 'Log out']);
        }
    }

    /**
     * The Sent page looks up the text it shows.
     */
    public function test_the_text_of_a_confession_opens_only_for_its_sender(): void
    {
        (new Visitor($this))->logInWithGoogle('maria@gmail.com')->writeAs('Seatmate')->send('Salamat, Onin.');
        $id = DB::table('confessions')->value('id');

        foreach (['maria@gmail.com' => 'Salamat, Onin.', 'ana@gmail.com' => null] as $email => $text) {
            $account = FakeGoogle::account($email);
            $sender = Sender::loggedIn($account['sub'], $account['name'], $account['email']);

            $this->assertSame($text, app(Confessions::class)->textOf($sender, $id));
        }
    }

    /**
     * Check 13. GoogleLoginTest covers the other pages.
     */
    public function test_logging_out_hides_everything_and_the_same_account_brings_it_back(): void
    {
        $visitor = (new Visitor($this))->logInWithGoogle('maria@gmail.com')->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');

        $visitor->post('/logout')->assertRedirect('/');
        $visitor->get('/mine')
            ->assertSeeText('Log in to read what you sent.')
            ->assertDontSee(['Salamat', 'maria@gmail.com', 'Secret Admirer', 'Log out']);
        $this->assertSame(1, DB::table('confessions')->count());

        $visitor->logInWithGoogle('maria@gmail.com')->get('/mine')->assertSeeText(['Secret Admirer', 'Salamat, Onin.']);
    }

    /**
     * Otherwise the Back button could show them again after logging out.
     */
    public function test_browsers_are_told_not_to_keep_personal_pages(): void
    {
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');

        foreach (['/', '/name', '/write', '/sent', '/mine'] as $page) {
            $this->assertStringContainsString('no-store', $visitor->get($page)->assertOk()->headers->get('Cache-Control'));
        }
    }

    private function save(string $confession, string $id, string $email, string $name = 'Seatmate', string $time = 'now()'): void
    {
        DB::table('confessions')->insert([
            'preferred_name' => $name,
            'confession' => $confession,
            'confessed_at' => $time,
            'google_id' => $id,
            'google_email' => $email,
            'submit_key' => (string) Str::uuid(),
        ]);
    }
}
