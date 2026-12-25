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
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Pdo\Pgsql;
use Tests\AppTestSchema;

$root = dirname(__DIR__, 2);
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($path !== '/' && is_file($root.'/public'.$path)) {
    return false; // PHP's server sends the file itself.
}

// Each test acts as a network of its own, so wrong codes in one can't lock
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

// A folder of its own, so these tests can't lock Onin out of his own site for
// typing wrong codes, and so their log can be searched.
$storage = $root.'/storage/framework/testing/browser-'.$_SERVER['SERVER_PORT'];
foreach (['logs', 'framework/views', 'framework/cache'] as $folder) {
    is_dir("$storage/$folder") || mkdir("$storage/$folder", recursive: true);
}
$app->useStoragePath($storage);

$app->booted(function () use ($app, $storage): void {
    AppTestSchema::check($app);

    // Use the built files, even while "composer run dev" is running.
    Vite::useHotFile($storage.'/no-dev-server');

    if ($now = $_SERVER['HTTP_X_TEST_CLOCK'] ?? null) {
        Carbon::setTestNow(Carbon::parse($now, 'Asia/Manila'));
    }

    // Only to make the tests faster: keep one connection open between requests, and
    // send each query in one trip instead of two.
    config(['database.connections.pgsql.options' => [
        PDO::ATTR_PERSISTENT => true,
        Pgsql::ATTR_DISABLE_PREPARES => true,
    ]]);

    if (isset($_SERVER['HTTP_X_TEST_DATABASE_DOWN'])) {
        config(['database.connections.pgsql.sslmode' => 'broken, so connecting fails at once']);
    }

    // The real switch is one row that every test would share, so tests/Feature
    // covers that row and this covers what visitors see.
    if (isset($_SERVER['HTTP_X_TEST_SWITCHED_OFF'])) {
        $app->bind(Confessions::class, fn () => new class extends Confessions
        {
            public function isOpen(): bool
            {
                return false;
            }
        });
    }

    Route::get('/_test/ready', fn () => DB::table('site_settings')->count() === 1 ? 'ready' : abort(500));

    // The saved rows whose confession contains this text.
    Route::post('/_test/rows', fn (Request $request) => DB::select(
        'select * from confessions where strpos(confession, ?) > 0 order by id',
        [$request->json('containing')],
    ));
});

// The site does its work, and then its answer never arrives.
if (isset($_SERVER['HTTP_X_TEST_ANSWER_GETS_LOST'])) {
    ob_start(fn (): string => '');
}

$app->handleRequest(Request::capture());
