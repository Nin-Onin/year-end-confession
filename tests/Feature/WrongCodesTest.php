<?php

namespace Tests\Feature;

use Illuminate\Cache\RateLimiter;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 11: guessing codes is limited, and nothing else is.
 */
class WrongCodesTest extends TestCase
{
    use RefreshDatabase;

    private const WRONG = "That code doesn't open anything. Check it and try again.";

    private const TOO_MANY = 'Too many wrong codes. Wait 10 minutes and try again.';

    /**
     * Check 3.
     */
    public function test_after_ten_wrong_codes_in_ten_minutes_even_a_right_one_has_to_wait(): void
    {
        $sender = (new Visitor($this, '198.51.100.7'))->writeAs('Secret Admirer');
        $sender->send('Salamat, Onin.');
        $code = $sender->code();

        $guesser = new Visitor($this, '203.0.113.9');

        for ($i = 1; $i <= 9; $i++) {
            $guesser->post('/mine', ['code' => 'ABCDE-FGH'.random_int(22, 99)])
                ->assertUnprocessable()
                ->assertSeeText(self::WRONG)
                ->assertDontSee(['Salamat', 'Secret Admirer']);
        }

        // A right code doesn't count, and doesn't start the count again either.
        $guesser->post('/mine', ['code' => $code])->assertRedirect('/mine#top');
        $guesser->post('/mine', ['code' => 'not even a code'])->assertUnprocessable()->assertSeeText(self::WRONG);

        $fresh = new Visitor($this, '203.0.113.9');
        $fresh->post('/mine', ['code' => $code])->assertTooManyRequests()->assertSeeText(self::TOO_MANY)->assertDontSee('Salamat');
        $fresh->get('/mine')->assertSeeText('Nothing here yet.');

        // Sending has no limit, not even now.
        $guesser->writeAs('Seatmate')->send('Still sending')->assertExactJson(['saved' => true]);

        // Someone on another network isn't held up.
        (new Visitor($this, '203.0.113.10'))->post('/mine', ['code' => $code])->assertRedirect('/mine#top');

        $this->travel(10)->minutes();
        $fresh->post('/mine', ['code' => $code])->assertRedirect('/mine#top');
    }

    public function test_one_ipv6_connection_counts_as_one_network(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            (new Visitor($this, "2001:db8:1:2::{$i}"))->post('/mine', ['code' => 'WRONG'])->assertUnprocessable();
        }

        (new Visitor($this, '2001:db8:1:2:ffff::1'))->post('/mine', ['code' => 'WRONG'])->assertTooManyRequests();
        (new Visitor($this, '2001:db8:1:3::1'))->post('/mine', ['code' => 'WRONG'])->assertUnprocessable();
    }

    public function test_opening_an_empty_box_does_not_count(): void
    {
        $visitor = new Visitor($this);

        for ($i = 1; $i <= 11; $i++) {
            $visitor->post('/mine', ['code' => ' '])->assertUnprocessable()->assertSeeText(self::WRONG);
        }
    }

    /**
     * The privacy page: "it keeps a scrambled form of your IP address for up to a
     * day". Laravel's file cache would keep it for good.
     */
    public function test_only_a_wrong_guess_leaves_a_trace_and_it_is_scrambled_and_soon_deleted(): void
    {
        $folder = $this->countInFiles();

        $visitor = (new Visitor($this, '203.0.113.77'))->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');
        $visitor->post('/mine', ['code' => $visitor->code()])->assertRedirect('/mine#top');
        $note = $this->filesIn($folder);
        $this->assertCount(1, $note, 'Only the note of when old counts were last deleted');

        $visitor->post('/mine', ['code' => 'WRONG-CODE2']);
        $visitor->post('/admin/login', ['email' => 'guess@example.com', 'password' => 'a guess']);
        $traces = array_diff_key($this->filesIn($folder), $note);
        $this->assertCount(4, $traces, 'A count of each, and when it runs out');

        foreach ($traces as $name => $content) {
            foreach (['203.0.113', sha1('203.0.113.77'), md5('203.0.113.77'), 'WRONG', 'guess'] as $private) {
                $this->assertStringNotContainsString($private, $name.$content);
            }
        }

        // The next visit clears them out, whatever the page and whoever the visitor.
        $this->travel(61)->minutes();
        (new Visitor($this, '198.51.100.1'))->get('/privacy');
        $this->assertSame([], array_intersect_key($this->filesIn($folder), $traces));
    }

    public function test_the_scheduler_deletes_old_counts_when_nobody_visits(): void
    {
        $folder = $this->countInFiles();
        (new Visitor($this))->post('/mine', ['code' => 'WRONG']);
        $traces = $this->filesIn($folder);

        $this->travel(61)->minutes();
        $job = collect($this->app->make(Schedule::class)->events())->sole();
        $this->assertSame('0 */6 * * *', $job->expression);
        $job->run($this->app);

        $this->assertNotEmpty($traces);
        $this->assertSame([], array_intersect_key($this->filesIn($folder), $traces));
    }

    /**
     * Counts the way the real site does, in a folder of the test's own.
     */
    private function countInFiles(): string
    {
        $folder = storage_path('framework/testing/'.Str::uuid());
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($folder));

        config(['cache.limiter' => 'limits', 'cache.stores.limits.path' => $folder]);
        $this->app->forgetInstance(RateLimiter::class);

        return $folder;
    }

    /**
     * @return array<string, string>
     */
    private function filesIn(string $folder): array
    {
        clearstatcache();

        return collect(File::allFiles($folder))
            ->mapWithKeys(fn ($file): array => [$file->getRelativePathname() => $file->getContents()])
            ->all();
    }
}
