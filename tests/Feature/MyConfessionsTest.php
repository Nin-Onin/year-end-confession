<?php

namespace Tests\Feature;

use App\Confessions\Code;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, sections 4 and 5: only the sender can read a confession.
 */
class MyConfessionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Checks 2 and 4.
     */
    public function test_two_people_with_the_same_name_never_see_each_other(): void
    {
        $ana = (new Visitor($this))->writeAs('Secret Admirer');
        $ben = (new Visitor($this))->writeAs('Secret Admirer');

        $ana->send('From Ana');
        $anasCode = $ana->code();
        $ben->send('From Ben');
        $bensCode = $ben->code();

        $this->assertNotSame($anasCode, $bensCode);
        $ana->get('/mine')->assertSeeText(['From Ana', $anasCode])->assertDontSee(['From Ben', $bensCode]);
        $ben->get('/mine')->assertSeeText(['From Ben', $bensCode])->assertDontSee(['From Ana', $anasCode]);

        // Someone new types the same name and sends nothing.
        (new Visitor($this))->writeAs('Secret Admirer')->get('/mine')
            ->assertSeeText('Nothing here yet.')
            ->assertDontSee(['From Ana', 'From Ben']);
    }

    /**
     * Check 3.
     */
    public function test_a_code_opens_the_same_confessions_in_another_browser(): void
    {
        $sender = (new Visitor($this))->writeAs('Secret Admirer');
        $sender->send('Salamat, Onin.');
        $code = $sender->code();

        // Typed in lowercase, without the dash and with spaces around it.
        $fresh = new Visitor($this);
        $fresh->post('/mine', ['code' => ' '.strtolower(str_replace('-', '', $code)).' '])->assertRedirect('/mine#top');

        $fresh->get('/mine')->assertSeeText(['Secret Admirer', $code, 'Salamat, Onin.']);
    }

    /**
     * A friend opens their code on your phone and forgets to hide it. Then you use
     * the same name.
     */
    public function test_a_code_that_was_opened_is_only_for_reading(): void
    {
        $friend = (new Visitor($this))->writeAs('Secret Admirer');
        $friend->send('From the friend');

        $owner = new Visitor($this);
        $owner->post('/mine', ['code' => $friend->code()]);

        // The friend's name isn't offered to the phone's owner.
        $owner->get('/name')->assertSee('value=""', false);
        $owner->get('/write')->assertRedirect('/name');

        $owner->writeAs('Secret Admirer')->send('From the owner');

        $this->assertNotSame($friend->code(), $owner->code());
        $friend->get('/mine')->assertSeeText('From the friend')->assertDontSee('From the owner');
        $owner->get('/mine')->assertSeeText(['From the friend', 'From the owner']);
    }

    public function test_confessions_are_grouped_by_name_newest_first_in_manila_time(): void
    {
        $visitor = (new Visitor($this))->writeAs('Seatmate');
        $visitor->send('Seatmate, now');
        $seatmate = $visitor->code();
        $visitor->writeAs('Secret Admirer')->send('Admirer, now');
        $admirer = $visitor->code();
        $visitor->writeAs('Never sent anything');

        foreach ([
            [$seatmate, 'Seatmate', 'Seatmate, first', '2026-12-26 16:30:00+00'],
            [$admirer, 'Secret Admirer', 'Admirer, first', '2026-12-27 01:00:00+00'],
            [$admirer, 'Secret Admirer', 'Admirer, later', '2027-06-01 04:05:00+00'],
        ] as [$code, $name, $confession, $time]) {
            DB::table('confessions')->insert([
                'anonymous_name' => $name,
                'confession' => $confession,
                'confessed_at' => $time,
                'code_hash' => Code::read($code)->hash(),
                'submit_key' => (string) Str::uuid(),
            ]);
        }

        $visitor->get('/mine')
            ->assertSeeTextInOrder([
                "Each name has its own code. Use it to open that name's confessions on another phone or browser.",
                'Secret Admirer', $admirer,
                '1', 'Jun 2027', 'Admirer, later', '12:05 PM',
                '27', 'Dec 2026', 'Admirer, first', '9:00 AM',
                'Seatmate', $seatmate,
                // Still the 26th in UTC.
                '27', 'Dec 2026', 'Seatmate, first', '12:30 AM',
                'Have a code?',
                'You get a code after you send a confession. Type it here to read what you sent.',
            ])
            ->assertDontSeeText('Never sent anything')
            // A Tuesday, and then a Sunday.
            ->assertSeeInOrder(['<span class="torn-day">1</span>', '<span class="torn-day text-red">27</span>'], false);
    }

    /**
     * Check 13.
     */
    public function test_hiding_empties_the_list_and_the_code_brings_it_back(): void
    {
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');
        $code = $visitor->code();

        $visitor->get('/mine')->assertSeeText([
            'Hide from this device',
            'Copy your code first. Onin still has your confessions, and your code still opens them.',
            'Cancel',
        ]);
        $visitor->post('/mine/hide')->assertRedirect('/mine');

        $visitor->get('/mine')
            ->assertSeeText('Nothing here yet.')
            ->assertSeeText('Message as Anonymous')
            ->assertDontSee(['Salamat', $code, 'Secret Admirer', 'Hide from this device']);
        $visitor->get('/sent')->assertRedirect('/');
        $visitor->get('/name')->assertDontSee('Secret Admirer');
        $this->assertSame(1, DB::table('confessions')->count());

        $visitor->post('/mine', ['code' => $code]);
        $visitor->get('/mine')->assertSeeText(['Secret Admirer', 'Salamat, Onin.']);
    }

    /**
     * Otherwise the Back button could show them again after hiding.
     */
    public function test_browsers_are_told_not_to_keep_personal_pages(): void
    {
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');

        foreach (['/name', '/write', '/sent', '/mine'] as $page) {
            $this->assertStringContainsString('no-store', $visitor->get($page)->assertOk()->headers->get('Cache-Control'));
        }

        $wrongCode = $visitor->post('/mine', ['code' => 'WRONG'])->assertUnprocessable();
        $this->assertStringContainsString('no-store', $wrongCode->headers->get('Cache-Control'));
    }
}
