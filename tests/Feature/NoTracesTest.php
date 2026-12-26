<?php

namespace Tests\Feature;

use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\FakeGoogle;
use Tests\OldPicture;
use Tests\TestCase;
use Tests\Visitor;

/**
 * Check 21: someone uses every page. Then nothing the site keeps, in any table or file, says
 * who that was, except the confession itself.
 */
class NoTracesTest extends TestCase
{
    use RefreshDatabase;

    private const IP = '203.0.113.77';

    // Not the examples from the how-to animation, because those are in the site's own files.
    private const NAME = 'Somebody Else';

    private const EMAIL = 'some.person@gmail.com';

    private const TEXT = 'A text that only this test sends.';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        // A folder of the test's own, used the way the real site uses "storage".
        $this->folder = storage_path('framework/testing/'.Str::uuid());
        File::makeDirectory("{$this->folder}/views", recursive: true);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));

        config([
            'app.debug' => false,
            'cache.limiter' => 'limits',
            'cache.stores.limits.path' => "{$this->folder}/limits",
            'logging.default' => 'single',
            'logging.channels.single.path' => "{$this->folder}/laravel.log",
            'view.compiled' => "{$this->folder}/views",
        ]);
        $this->app->forgetInstance(RateLimiter::class);
    }

    public function test_no_table_or_file_says_who_someone_is(): void
    {
        Route::get('/_test/error', fn () => throw new RuntimeException('Something broke.'));

        $visitor = (new Visitor($this, self::IP))->logInWithGoogle(self::EMAIL)->writeAs(self::NAME);
        $visitor->send(self::TEXT)->assertExactJson(['saved' => true]);
        $picture = OldPicture::add(DB::table('confessions')->sole('id')->id);

        foreach (['/', '/privacy', '/name', '/write', '/sent', '/mine'] as $page) {
            $visitor->get($page)->assertOk();
        }

        $visitor->get('/_test/error')->assertServerError();
        $visitor->post('/logout')->assertRedirect('/');
        $visitor->get('/login/google/callback?error=access_denied')->assertRedirect('/');
        // Someone who logs in and sends nothing.
        $visitor->logInWithGoogle('another.person@gmail.com');
        $visitor->post('/admin/login', ['email' => 'guess@example.com', 'password' => 'a guess'])->assertUnprocessable();
        $visitor->logIn();
        $visitor->get($picture)->assertOk();
        $visitor->get('/admin')->assertOk()->assertSeeText(self::TEXT);
        $this->assertStringContainsString(self::TEXT, $visitor->get('/admin/csv')->assertOk()->streamedContent());
        $visitor->post('/admin/delete', ['confession' => 0])->assertRedirect('/admin?page=1');

        $kept = $this->tables() + $this->files();

        // It looked in the right places.
        $this->assertStringContainsString(self::TEXT, $kept['the table confessions']);
        $this->assertStringContainsString('Something broke.', $kept['the file laravel.log']);
        $this->assertCount(3, preg_grep('/^the file limits/', array_keys($kept)), 'A count, when it runs out, and when old ones were last deleted');

        foreach ($kept as $place => $content) {
            $private = [
                ...$this->formsOf(self::IP), Visitor::BROWSER, 'TestBrowser', 'SomePhone',
                'another.person', 'Another Person', FakeGoogle::account('another.person@gmail.com')['sub'],
            ];

            // Only a confession says who sent it.
            if ($place !== 'the table confessions') {
                $private = [...$private, self::TEXT, self::NAME, 'some.person', 'Some Person', FakeGoogle::account(self::EMAIL)['sub']];
            }

            foreach ($private as $words) {
                $this->assertStringNotContainsStringIgnoringCase($words, $content, "In {$place}");
            }
        }
    }

    /**
     * An IP address the way people read it, as a number, and scrambled without a key,
     * which anyone can undo by trying all four billion.
     *
     * @return list<string>
     */
    private function formsOf(string $ip): array
    {
        return [$ip, (string) ip2long($ip), bin2hex(inet_pton($ip)), md5($ip), sha1($ip), hash('sha256', $ip), base64_encode($ip)];
    }

    /**
     * @return array<string, string>
     */
    private function tables(): array
    {
        return collect(Schema::getTableListing('app_test', schemaQualified: false))
            ->mapWithKeys(fn (string $table): array => [
                "the table {$table}" => DB::table($table)->selectRaw("string_agg({$table}::text, ' ') as content")->value('content') ?? '',
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function files(): array
    {
        return collect(File::allFiles($this->folder))
            ->mapWithKeys(fn ($file): array => [
                'the file '.str_replace('\\', '/', $file->getRelativePathname()) => $file->getRelativePathname().' '.$file->getContents(),
            ])
            ->all();
    }
}
