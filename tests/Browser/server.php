<?php

/*
 * The site, for browser tests only. It does what public/index.php does, plus what
 * a test can't do from outside: change the clock, break the database, or look at
 * what was saved. Playwright starts it with "php -S". See playwright.config.js.
 *
 * Don't start it with "php artisan serve". That drops DB_SCHEMA, so the tests
 * would write to the real confessions.
 */

use App\Confessions\Confessions;
use App\Confessions\Sender;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Pdo\Pgsql;
use Tests\AppTestSchema;
use Tests\FakeGoogle;
use Tests\OldPicture;

$root = dirname(__DIR__, 2);
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($path !== '/' && is_file($root.'/public'.$path)) {
    return false; // PHP's server sends the file itself.
}

// Each test acts as a network of its own, so failed logins in one can't lock
// another out.
if (isset($_SERVER['HTTP_X_TEST_NETWORK'])) {
    $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_TEST_NETWORK'];
}

// iPhones before iOS 16.4 don't send this header, so Laravel checks the token.
if (isset($_SERVER['HTTP_X_TEST_OLD_PHONE'])) {
    unset($_SERVER['HTTP_SEC_FETCH_SITE']);
}

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';

// A folder of its own, so these tests can't lock Onin out of his own site with
// failed logins, and so their log can be searched.
$storage = $root.'/storage/framework/testing/browser-'.$_SERVER['SERVER_PORT'];
foreach (['logs', 'framework/views', 'framework/cache'] as $folder) {
    is_dir("$storage/$folder") || mkdir("$storage/$folder", recursive: true);
}
$app->useStoragePath($storage);

$app->booted(function () use ($app, $storage): void {
    AppTestSchema::check($app);

    // Use the built files, even while "composer run dev" is running.
    Vite::useHotFile($storage.'/no-dev-server');

    // Errors look the way visitors see them.
    config(['app.debug' => false]);

    if ($now = $_SERVER['HTTP_X_TEST_CLOCK'] ?? null) {
        Carbon::setTestNow(Carbon::parse($now, 'Asia/Manila'));
    }

    // Only to make the tests faster: keep one connection open between requests, and
    // send each query in one trip instead of two.
    config(['database.connections.pgsql.options' => config('database.connections.pgsql.options') + [
        PDO::ATTR_PERSISTENT => true,
        Pgsql::ATTR_DISABLE_PREPARES => true,
    ]]);

    if (isset($_SERVER['HTTP_X_TEST_DATABASE_DOWN'])) {
        config(['database.connections.pgsql.sslmode' => 'broken, so connecting fails at once']);
    }

    // Nobody here talks to Google.
    config([
        'app.url' => 'http://'.$_SERVER['HTTP_HOST'],
        'services.google.client_id' => 'the-id-of-the-tests',
        'services.google.client_secret' => 'the-secret-of-the-tests',
    ]);
    FakeGoogle::takeOver();

    // All tests share one switch and one table. So a test can ask for a switch of its own,
    // and for Onin to see only its confessions. tests/Feature covers the real switch and
    // the whole table.
    $app->bind(Confessions::class, fn () => new class($storage) extends Confessions
    {
        public function __construct(private readonly string $storage) {}

        public function isOpen(): bool
        {
            return match (true) {
                isset($_SERVER['HTTP_X_TEST_SWITCHED_OFF']) => false,
                isset($_SERVER['HTTP_X_TEST_OWN_SWITCH']) => ! is_file($this->switchedOff()),
                default => parent::isOpen(),
            };
        }

        public function setOpen(bool $isOpen): void
        {
            $isOpen ? @unlink($this->switchedOff()) : touch($this->switchedOff());
        }

        protected function newestFirst(): Builder
        {
            $words = $_SERVER['HTTP_X_TEST_ONLY'] ?? null;

            return $words === null
                ? parent::newestFirst()
                : parent::newestFirst()->whereRaw('strpos(preferred_name || confession, ?) > 0', [$words]);
        }

        private function switchedOff(): string
        {
            return $this->storage.'/switched-off-'.sha1($_SERVER['HTTP_X_TEST_OWN_SWITCH']);
        }
    });

    Route::get('/_test/ready', fn () => DB::table('site_settings')->count() === 1 ? 'ready' : abort(500));

    // Visitors shouldn't see this one, because the site opens an expired page again.
    Route::get('/_test/expired', fn () => response()->view('errors.419', status: 419));

    // Plays Google's login page. FakeGoogle takes the email as the code.
    Route::get(FakeGoogle::LOGIN_PAGE, fn (Request $request) => <<<HTML
        <!DOCTYPE html>
        <meta name="viewport" content="width=device-width">
        <title>Google's login page</title>
        <form action="/login/google/callback">
            <input type="hidden" name="state" value="{$request->str('state')->pipe(e(...))}">
            <label>Email or phone <input name="code"></label>
            <button>Next</button>
        </form>
        <a href="/login/google/callback?error=access_denied">Cancel</a>
        HTML);

    // Logs in without that page, to save time. google-login.spec.js goes the whole way.
    Route::get('/_test/log-in', function (Request $request) {
        $account = FakeGoogle::account($request->query('email'));

        return response('')->withCookie(Sender::loggedIn($account['sub'], $account['name'], $account['email'])->cookie());
    })->middleware('web');

    // An account for one test, so logging out in one can't log out another.
    Route::post('/_test/account', fn () => User::factory()->create(['email' => Str::uuid().'@example.com'])->email);

    // Saves these confessions as they are, with any name, Google account and time.
    Route::post('/_test/save', fn (Request $request) => DB::table('confessions')->insert(array_map(
        fn (array $row): array => $row + [
            'google_id' => '1',
            'google_name' => 'Maria Santos',
            'google_email' => 'maria.santos@gmail.com',
            'submit_key' => (string) Str::uuid(),
        ],
        $request->json()->all(),
    )));

    // Saves one from before the Google login. The table refuses that, so take its rule away
    // for a moment.
    Route::post('/_test/save-old', fn (Request $request) => DB::transaction(function () use ($request): void {
        DB::statement('alter table confessions drop constraint confessions_have_a_sender');
        DB::table('confessions')->insert($request->json()->all() + ['submit_key' => (string) Str::uuid()]);
        DB::statement('alter table confessions add constraint confessions_have_a_sender
            check (google_id is not null and google_email is not null) not valid');
    }));

    // The saved rows whose confession contains this text.
    $rows = fn (Request $request): array => DB::select(
        'select * from confessions where strpos(confession, ?) > 0 order by id',
        [$request->json('containing')],
    );
    Route::post('/_test/rows', $rows);

    // Adds pictures of these sizes to the confession that contains this text.
    Route::post('/_test/pictures', function (Request $request) use ($rows): void {
        [$confession] = $rows($request);

        foreach ($request->json('sizes') as [$width, $height]) {
            OldPicture::add($confession->id, $width, $height);
        }
    });
});

// The site does its work, and then its answer never arrives.
if (isset($_SERVER['HTTP_X_TEST_ANSWER_GETS_LOST'])) {
    ob_start(fn (): string => '');
}

$app->handleRequest(Request::capture());
