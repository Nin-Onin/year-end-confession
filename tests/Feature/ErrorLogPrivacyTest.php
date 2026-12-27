<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PDOException;
use RuntimeException;
use Tests\FakeGoogle;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 5: never write names, Google accounts or confessions to logs.
 * GoogleLoginTest covers a login that fails at Google.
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
        // Too long, so Postgres refuses it and quotes the row in its message.
        Route::post('/_test/save', fn () => DB::transaction(fn () => DB::table('confessions')->insert([
            'preferred_name' => 'Secret Admirer',
            'confession' => 'Salamat, Onin. '.str_repeat('x', 5000),
            'google_id' => '110169484474386276334',
            'google_name' => 'Maria Santos',
            'google_email' => 'maria@gmail.com',
            'submit_key' => (string) Str::uuid(),
        ])));

        $this->post('/_test/save')->assertServerError();

        $this->assertLogged('SQLSTATE 23514', ['Secret', 'Salamat', 'xxxxx', '110169484474386276334', 'Maria', 'maria']);
    }

    public function test_a_failed_send_logs_nothing_private_either(): void
    {
        // The site accepts this text and the table refuses it, so saving fails.
        config(['confession.confession_max' => 6000]);
        $visitor = (new Visitor($this))->logInWithGoogle('maria.santos@gmail.com')->writeAs('Secret Admirer');

        DB::transaction(fn () => $visitor->send('Salamat, Onin. '.str_repeat('x', 5000))->assertServerError());

        $id = FakeGoogle::account('maria.santos@gmail.com')['sub'];
        $this->assertLogged('SQLSTATE 23514', ['Secret', 'Salamat', 'xxxxx', $id, 'Maria', 'maria', '203.0.113.1']);
    }

    public function test_a_login_that_breaks_logs_no_email_or_password(): void
    {
        // Without this table, the login can't look up the email.
        DB::statement('alter table users rename to users_gone');

        DB::transaction(fn () => (new Visitor($this))
            ->post('/admin/login', ['email' => 'onin@example.com', 'password' => 'a made-up password'])
            ->assertServerError());

        $this->assertLogged('SQLSTATE 42P01', ['onin@example.com', 'made-up']);
    }

    /**
     * Laravel puts the database's error inside another one, for example when a page breaks.
     */
    public function test_a_failed_query_inside_another_error_logs_nothing_private_either(): void
    {
        $refused = new PDOException('Failing row contains (Maria Santos, Salamat).');
        $refused->errorInfo = ['23514'];
        Route::get('/_test/page', fn () => throw new RuntimeException("The page broke: {$refused->getMessage()}", previous: $refused));

        $this->get('/_test/page')->assertServerError();

        $this->assertLogged('SQLSTATE 23514', ['Maria', 'Salamat', 'The page broke']);
    }

    public function test_an_error_trace_leaves_out_the_values_passed_to_functions(): void
    {
        Route::get('/_test/break', fn () => $this->breakFor('maria@gmail.com'));

        $this->get('/_test/break')->assertServerError();

        $this->assertLogged('breakFor', ['maria@gmail.com']);
    }

    private function breakFor(string $email): never
    {
        throw new RuntimeException('Something else went wrong.');
    }

    /**
     * @param  list<string>  $private
     */
    private function assertLogged(string $expected, array $private): void
    {
        $log = file_get_contents($this->logFile);
        $this->assertStringContainsString($expected, $log);

        foreach ($private as $words) {
            $this->assertStringNotContainsString($words, $log);
        }
    }
}
