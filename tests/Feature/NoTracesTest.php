<?php

namespace Tests\Feature;

use App\Confessions\MyNames;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\OldPicture;
use Tests\TestCase;
use Tests\Visitor;

/**
 * Check 21: someone uses every page. Then nothing the site keeps, in any table or file, says
 * who that was. AnonymousTest looks at the confession itself.
 */
class NoTracesTest extends TestCase
{
    use RefreshDatabase;

    private const IP = '203.0.113.77';

    private const NAME = 'Somebody Else';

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

        $visitor = (new Visitor($this, self::IP))->writeAs(self::NAME);
        $visitor->send(self::TEXT)->assertJson(['saved' => true]);
        // The key that opens it. Anyone who found it could say whose it is.
        $key = $this->keyIn($visitor->cookies[MyNames::COOKIE]);
        $picture = OldPicture::add(DB::table('confessions')->sole('id')->id);

        foreach (['/', '/privacy', '/name', '/write', '/sent', '/mine'] as $page) {
            $visitor->get($page)->assertOk();
        }

        $visitor->get('/_test/error')->assertServerError();
        $visitor->post('/mine/hide')->assertRedirect('/mine');
        // Someone who makes up a name and sends nothing.
        $visitor->writeAs('Another Person');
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
            $private = [...$this->formsOf(self::IP), ...$this->formsOf($key), Visitor::BROWSER, 'TestBrowser', 'SomePhone', 'Another Person'];

            // The made-up name and the words are in the one place where Onin reads them.
            if ($place !== 'the table confessions') {
                $private = [...$private, self::TEXT, self::NAME];
            }

            foreach ($private as $words) {
                $this->assertStringNotContainsStringIgnoringCase($words, $content, "In {$place}");
            }
        }
    }

    /**
     * An IP address or a key as it is, as a number, and scrambled without APP_KEY. Anyone can undo
     * that for an IP address, by trying all four billion.
     *
     * @return list<string>
     */
    private function formsOf(string $secret): array
    {
        $asNumber = filter_var($secret, FILTER_VALIDATE_IP) ? [(string) ip2long($secret), bin2hex(inet_pton($secret))] : [];

        return [$secret, ...$asNumber, md5($secret), sha1($secret), hash('sha256', $secret), base64_encode($secret)];
    }

    private function keyIn(string $cookie): string
    {
        $names = json_decode(CookieValuePrefix::remove($this->app->make('encrypter')->decrypt($cookie, false)), true);

        $this->assertSame(self::NAME, $names[0][0]);

        return $names[0][1];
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
