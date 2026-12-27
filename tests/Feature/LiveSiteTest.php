<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Cloud\Events;
use Illuminate\Foundation\Cloud\ExceptionReporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\FakeConfessions;
use Tests\FakeGoogle;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 17: what is different on the live site. Visitors reach the host's proxy, and
 * the proxy asks the site over plain http and says who the visitor is. The site runs on
 * Railway, and it's ready for Laravel Cloud too.
 *
 * FailedLoginsTest covers how failed logins are counted there.
 */
class LiveSiteTest extends TestCase
{
    private const HOME = 'https://say-it.example';

    private const PROXY = '10.0.0.5';

    /** What Laravel Cloud's proxy adds for a visitor on https. */
    private const LARAVEL_CLOUD = [
        'X-Forwarded-For' => '203.0.113.77',
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Port' => '443',
    ];

    /** What Railway's proxy adds. The second address is its own. */
    private const RAILWAY = [
        'X-Real-IP' => '203.0.113.77',
        'X-Forwarded-For' => '203.0.113.77, 198.51.100.9',
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'say-it.example',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->startOn('LARAVEL_CLOUD');
    }

    protected function tearDown(): void
    {
        unset($_SERVER['APP_ENV'], $_SERVER['LARAVEL_CLOUD'], $_SERVER['RAILWAY_ENVIRONMENT_ID'], $_SERVER['LARAVEL_CLOUD_EXCEPTIONS'], $_SERVER['APP_RUNNING_IN_CONSOLE']);
        Events::$socketFactory = null;

        parent::tearDown();
    }

    /**
     * Starts the site as it starts on the host that sets this variable.
     */
    private function startOn(string $variable): void
    {
        unset($_SERVER['LARAVEL_CLOUD'], $_SERVER['RAILWAY_ENVIRONMENT_ID']);
        $_SERVER[$variable] = '1';
        $this->refreshApplication();
        $this->withoutVite();
        config(['app.url' => self::HOME, 'app.debug' => false]);
        $this->instance(Confessions::class, new FakeConfessions);
    }

    #[TestWith(['RAILWAY_ENVIRONMENT_ID', self::RAILWAY])]
    #[TestWith(['LARAVEL_CLOUD', self::LARAVEL_CLOUD])]
    public function test_every_page_and_cookie_is_https_from_the_login_to_the_log_out(string $host, array $proxySays): void
    {
        $this->startOn($host);
        FakeGoogle::takeOver();
        $visitor = new Visitor($this, self::PROXY);
        $get = fn (string $path): TestResponse => $visitor->get("http://say-it.example{$path}", $proxySays);
        $post = fn (string $path, array $fields = []): TestResponse => $visitor->post("http://say-it.example{$path}", $fields, $proxySays);
        $visitor->cookies['theme'] = 'dark';

        // The link preview in a chat, and the address that Google sends people back to.
        $first = $get('/')->assertSee('content="'.self::HOME.'/logo/link-preview.png"', false);
        $login = $get('/login/google')->headers->get('Location');
        parse_str(parse_url($login, PHP_URL_QUERY), $asked);
        $this->assertSame(self::HOME.'/login/google/callback', $asked['redirect_uri']);

        $back = http_build_query(['code' => 'maria@gmail.com', 'state' => $asked['state']]);
        $answers = [
            $first,
            $get("/login/google/callback?{$back}")->assertRedirect(self::HOME),
            $post('/name', ['preferred_name' => 'Seatmate'])->assertRedirect(self::HOME.'/write'),
            $get('/write')->assertOk(),
            $post('/logout')->assertRedirect(self::HOME),
        ];

        $cookies = [];

        foreach ($answers as $answer) {
            $answer->assertHeader('Strict-Transport-Security', 'max-age=31536000');

            foreach ($answer->headers->getCookies() as $cookie) {
                $this->assertTrue($cookie->isSecure(), "The cookie {$cookie->getName()} isn't Secure.");
                $cookies[] = $cookie->getName();
            }
        }

        $this->assertContains('sender', $cookies);
        $this->assertContains('theme', $cookies);
    }

    /**
     * Railway's proxy passes on what a visitor writes here, and Laravel would put it into
     * every address on the page.
     */
    public function test_on_railway_a_visitor_cant_change_the_addresses_on_a_page(): void
    {
        $this->startOn('RAILWAY_ENVIRONMENT_ID');
        $madeUp = ['X-Forwarded-Port' => '81', 'X-Forwarded-Prefix' => '/evil', 'Forwarded' => 'host=evil.example;proto=http'];
        $get = fn (string $path): TestResponse => (new Visitor($this, self::PROXY))->get("http://say-it.example{$path}", self::RAILWAY + $madeUp);

        $get('/')->assertSee('content="'.self::HOME.'/logo/link-preview.png"', false);
        $get('/admin')->assertRedirect(self::HOME.'/admin/login');
    }

    /**
     * On this computer, over Wi-Fi or on another host, anyone could write what Railway's proxy
     * says.
     */
    public function test_anywhere_else_what_railways_proxy_says_counts_for_nothing(): void
    {
        $this->startOn('NO_HOST_AT_ALL');
        $this->beforeApplicationDestroyed(function (): void {
            unset($_SERVER['NO_HOST_AT_ALL']);
        });
        Route::get('/_test/who', fn (Request $request) => [$request->ip(), $request->isSecure()]);

        (new Visitor($this, '203.0.113.5'))->get('http://say-it.example/_test/who', self::RAILWAY)
            ->assertExactJson(['203.0.113.5', false]);
    }

    #[TestWith(['/', self::HOME.'/'])]
    #[TestWith(['/login/google?to=mine', self::HOME.'/login/google?to=mine'])]
    #[TestWith(['//example.com', self::HOME.'//example.com'])]
    public function test_someone_who_comes_over_http_goes_on_over_https(string $path, string $address): void
    {
        $answer = $this->call('GET', "http://say-it.example{$path}", server: ['HTTP_X_FORWARDED_PROTO' => 'http']);

        $answer->assertStatus(307)->assertHeader('Location', $address);
        $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'));
    }

    /**
     * Without a word from the proxy, a page has to open. It could go round in circles.
     */
    #[TestWith([self::HOME, []])]
    #[TestWith([self::HOME, ['HTTP_X_FORWARDED_PROTO' => 'https']])]
    #[TestWith(['http://localhost:8000', []])]
    #[TestWith(['http://localhost:8000', ['HTTP_X_FORWARDED_PROTO' => 'http']])]
    public function test_every_other_visit_opens_the_page(string $home, array $server): void
    {
        config(['app.url' => $home]);

        $this->call('GET', '/', server: $server)->assertOk();
    }

    /**
     * SPEC.md, section 5: no IP address, no browser and nothing that Google sends back in any
     * log or error report.
     */
    public function test_an_error_goes_to_the_sites_own_log_and_not_to_the_hosts_error_reports(): void
    {
        [$site, $host] = stream_socket_pair(PHP_OS_FAMILY === 'Windows' ? STREAM_PF_INET : STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        stream_set_blocking($host, false);
        Events::$socketFactory = fn (mixed ...$where) => $site;

        // The site starts the way it does there, with everything switched on.
        $_SERVER['LARAVEL_CLOUD_EXCEPTIONS'] = '{"capture_request_payload": true}';
        $_SERVER['APP_RUNNING_IN_CONSOLE'] = 'false';
        $this->refreshApplication();
        $this->withoutVite();

        $log = tempnam(sys_get_temp_dir(), 'log');
        $this->beforeApplicationDestroyed(fn () => unlink($log));
        config(['app.debug' => false, 'logging.default' => 'single', 'logging.channels.single.path' => $log]);
        Route::get('/_test/break', fn () => throw new RuntimeException('Something went wrong.'));

        $this->withServerVariables(['REMOTE_ADDR' => self::PROXY])
            ->get('/_test/break?code=a-code-from-google', self::LARAVEL_CLOUD + ['User-Agent' => 'SomePhone 15'])
            ->assertServerError();

        $logged = file_get_contents($log);
        $this->assertStringContainsString('Something went wrong.', $logged);
        $this->assertSame('', stream_get_contents($host));

        // What the host would get without that. It shows that the test looks in the right place.
        $this->app->make(ExceptionReporter::class)(new RuntimeException('Something went wrong.'));
        $report = stream_get_contents($host);

        foreach (['203.0.113.77', 'SomePhone 15', 'a-code-from-google'] as $private) {
            $this->assertStringContainsString($private, $report);
            $this->assertStringNotContainsString($private, $logged);
        }
    }

    /**
     * Supabase pauses a free database after a quiet week.
     */
    #[TestWith([true])]
    #[TestWith([false])]
    public function test_the_scheduler_reads_the_switch_every_six_hours_to_keep_the_database_awake(bool $isOpen): void
    {
        $this->mock(Confessions::class, fn (MockInterface $mock) => $mock->expects('isOpen')->andReturn($isOpen));
        Log::shouldReceive('info')->once()->with('The database is awake.');

        $task = collect($this->app->make(Schedule::class)->events())
            ->sole(fn (Event $task): bool => $task->description === 'Keep the database awake');
        $task->run($this->app);

        $this->assertSame('0 */6 * * *', $task->expression);
        $this->assertSame(0, $task->exitCode, 'It counts as failed.');
    }

    /**
     * They go for the tables themselves, and no trigger can stop that (SPEC.md, section 10).
     */
    #[TestWith(['production', 'migrate:fresh'])]
    #[TestWith(['production', 'db:wipe'])]
    #[TestWith(['production', 'migrate:refresh'])]
    #[TestWith(['production', 'migrate:reset'])]
    #[TestWith(['production', 'migrate:rollback'])]
    #[TestWith(['staging', 'migrate:fresh'])]
    public function test_the_commands_that_delete_tables_are_refused(string $environment, string $command): void
    {
        $_SERVER['APP_ENV'] = $environment;
        $this->refreshApplication();

        // If one did run, it would only find an empty database in memory.
        config([
            'database.default' => 'nowhere',
            'database.connections.nowhere' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);

        $this->artisan($command, ['--force' => true])->expectsOutputToContain('prohibited')->assertFailed();
    }
}
