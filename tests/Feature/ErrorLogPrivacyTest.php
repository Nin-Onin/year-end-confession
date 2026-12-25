<?php

namespace Tests\Feature;

use App\Confessions\MyNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 5: never write names, confessions or codes to logs.
 */
class ErrorLogPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logFile = tempnam(sys_get_temp_dir(), 'log');

        config([
            'app.debug' => false,
            'logging.default' => 'single',
            'logging.channels.single.path' => $this->logFile,
        ]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        unlink($this->logFile);
    }

    public function test_a_failed_save_logs_the_error_code_and_nothing_private(): void
    {
        $codeHash = hash('sha256', 'a code made up for this test');

        // Too long, so Postgres refuses it and quotes the row in its message.
        Route::post('/_test/save', fn () => DB::transaction(fn () => DB::table('confessions')->insert([
            'anonymous_name' => 'Secret Admirer',
            'confession' => 'Salamat, Onin. '.str_repeat('x', 5000),
            'code_hash' => $codeHash,
            'submit_key' => (string) Str::uuid(),
        ])));

        $this->post('/_test/save')->assertServerError();

        $log = file_get_contents($this->logFile);
        $this->assertStringContainsString('SQLSTATE 23514', $log);
        $this->assertStringNotContainsString('Secret Admirer', $log);
        $this->assertStringNotContainsString('Salamat', $log);
        $this->assertStringNotContainsString($codeHash, $log);
    }

    public function test_a_failed_send_logs_nothing_private_either(): void
    {
        // The site accepts this text and the table refuses it, so saving fails.
        config(['confession.confession_max' => 6000]);
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');
        $names = decrypt($visitor->cookies[MyNames::COOKIE], false);

        DB::transaction(fn () => $visitor->send('Salamat, Onin. '.str_repeat('x', 5000))->assertServerError());

        $log = file_get_contents($this->logFile);
        $this->assertStringContainsString('SQLSTATE 23514', $log);
        $this->assertSame(1, preg_match('/"([A-Z2-9]{10})"/', $names, $code));

        foreach (['Secret', 'Salamat', 'xxxxx', $code[1], '203.0.113.1'] as $private) {
            $this->assertStringNotContainsString($private, $log);
        }
    }

    public function test_a_login_that_breaks_logs_no_email_or_password(): void
    {
        // Without this table, the login can't look up the email.
        DB::statement('alter table users rename to users_gone');

        DB::transaction(fn () => (new Visitor($this))
            ->post('/admin/login', ['email' => 'onin@example.com', 'password' => 'a made-up password'])
            ->assertServerError());

        $log = file_get_contents($this->logFile);
        $this->assertStringContainsString('SQLSTATE 42P01', $log);
        $this->assertStringNotContainsString('onin@example.com', $log);
        $this->assertStringNotContainsString('made-up', $log);
    }

    public function test_an_error_trace_leaves_out_the_values_passed_to_functions(): void
    {
        Route::post('/_test/open', fn () => $this->openWithCode('K7QM2-XTA9B'));

        $this->post('/_test/open')->assertServerError();

        $log = file_get_contents($this->logFile);
        $this->assertStringContainsString('openWithCode', $log);
        $this->assertStringNotContainsString('K7QM2-XTA9B', $log);
    }

    private function openWithCode(string $code): never
    {
        throw new RuntimeException('Something else went wrong.');
    }
}
