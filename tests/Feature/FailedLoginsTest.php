<?php

namespace Tests\Feature;

use Illuminate\Cache\RateLimiter;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 11: how failed logins to Onin's page are counted. LoginTest covers how
 * many are allowed.
 */
class FailedLoginsTest extends TestCase
{
    use RefreshDatabase;

    private const WRONG = ['email' => 'guess@example.com', 'password' => 'a guess'];

    protected function setUp(): void
    {
        parent::setUp();

        // No waiting after a failed login.
        config(['auth.timebox_duration' => 0]);
    }

    public function test_one_ipv6_connection_counts_as_one_network(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            (new Visitor($this, "2001:db8:1:2::{$i}"))->post('/admin/login', self::WRONG)->assertUnprocessable();
        }

        (new Visitor($this, '2001:db8:1:2:ffff::1'))->post('/admin/login', self::WRONG)->assertTooManyRequests();
        (new Visitor($this, '2001:db8:1:3::1'))->post('/admin/login', self::WRONG)->assertUnprocessable();
    }

    /**
     * SPEC.md, section 17. On the live site, every request comes from Railway's proxy. If all
     * visitors shared one count, a stranger could keep Onin out.
     */
    public function test_on_railway_each_visitor_has_a_count_of_their_own(): void
    {
        config(['app.on_railway' => true]);
        $proxy = new Visitor($this, '100.64.0.3');
        $guess = fn (string $visitor, int $try) => $proxy->post('/admin/login', self::WRONG, [
            'X-Real-IP' => $visitor,
            // The proxy puts an address of its own at the end, and not always the same one.
            'X-Forwarded-For' => "{$visitor}, 198.51.100.{$try}",
            'X-Forwarded-Proto' => 'https',
            // It passes this one on as it is, so a visitor can write anything here.
            'Forwarded' => "for=192.0.2.{$try}",
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $guess('203.0.113.77', $i)->assertUnprocessable();
        }

        $guess('203.0.113.77', 6)->assertTooManyRequests();
        $guess('203.0.113.78', 6)->assertUnprocessable();
    }

    /**
     * Laravel Cloud's proxy adds the visitor's own address at the end of the list instead.
     */
    public function test_behind_the_proxy_of_laravel_cloud_each_visitor_has_a_count_of_their_own(): void
    {
        $_SERVER['LARAVEL_CLOUD'] = '1';
        $this->beforeApplicationDestroyed(function (): void {
            unset($_SERVER['LARAVEL_CLOUD']);
        });
        $proxy = new Visitor($this, '10.0.0.5');
        $guess = fn (string $addresses) => $proxy->post('/admin/login', self::WRONG, ['X-Forwarded-For' => $addresses]);

        for ($i = 1; $i <= 5; $i++) {
            // Someone who guesses can put made-up addresses in front, and that doesn't help.
            $guess("198.51.100.{$i}, 203.0.113.77")->assertUnprocessable();
        }

        $guess('198.51.100.6, 203.0.113.77')->assertTooManyRequests();
        $guess('203.0.113.78')->assertUnprocessable();
    }

    /**
     * Without a proxy, those addresses are only something that the visitor made up.
     */
    #[TestWith(['X-Forwarded-For'])]
    #[TestWith(['X-Real-IP'])]
    public function test_without_a_proxy_made_up_addresses_dont_count(string $header): void
    {
        $visitor = new Visitor($this, '203.0.113.77');

        for ($i = 1; $i <= 5; $i++) {
            $visitor->post('/admin/login', self::WRONG, [$header => "198.51.100.{$i}"])->assertUnprocessable();
        }

        $visitor->post('/admin/login', self::WRONG, [$header => '198.51.100.6'])->assertTooManyRequests();
    }

    /**
     * SPEC.md, section 11: "delete it within a day". Laravel's file cache would keep it for
     * good.
     */
    public function test_only_a_failed_login_leaves_a_trace_and_it_is_scrambled_and_soon_deleted(): void
    {
        $folder = $this->countInFiles();

        $visitor = (new Visitor($this, '203.0.113.77'))->writeAs('Secret Admirer');
        $visitor->send('Salamat, Onin.');
        $visitor->get('/mine')->assertSeeText('Salamat, Onin.');
        $visitor->post('/mine/hide');
        $note = $this->filesIn($folder);
        $this->assertCount(1, $note, 'Only the note of when old counts were last deleted');

        $visitor->post('/admin/login', self::WRONG);
        $traces = array_diff_key($this->filesIn($folder), $note);
        $this->assertCount(2, $traces, 'The count, and when it runs out');

        foreach ($traces as $name => $content) {
            foreach (['203.0.113', sha1('203.0.113.77'), md5('203.0.113.77'), 'guess'] as $private) {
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
        (new Visitor($this))->post('/admin/login', self::WRONG);
        $traces = $this->filesIn($folder);

        $this->travel(61)->minutes();
        $job = collect($this->app->make(Schedule::class)->events())
            ->sole(fn (Event $job): bool => $job->description === 'Delete old counts of failed logins');
        $this->assertSame('0 */6 * * *', $job->expression);
        $job->run($this->app);

        $this->assertNotEmpty($traces);
        $this->assertSame([], array_intersect_key($this->filesIn($folder), $traces));
    }

    /**
     * The host runs commands while it builds the site, maybe as another user, and the pages
     * couldn't change a file from them.
     */
    public function test_a_command_leaves_nothing_in_the_folder(): void
    {
        $folder = $this->countInFiles();
        File::ensureDirectoryExists($folder);

        $this->artisan('inspire')->run();
        $this->app->terminate();
        $this->assertSame([], $this->filesIn($folder));

        (new Visitor($this))->get('/privacy');
        $this->assertCount(1, $this->filesIn($folder));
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
