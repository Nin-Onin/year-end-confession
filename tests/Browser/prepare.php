<?php

/*
 * Gets the app_test schema ready for the browser tests. It adds missing tables and
 * deletes nothing. "npm run test:browser" runs it.
 */

use App\Confessions\Confessions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\AppTestSchema;

putenv('DB_SCHEMA=app_test');
$_ENV['DB_SCHEMA'] = $_SERVER['DB_SCHEMA'] = 'app_test';

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

AppTestSchema::check($app);

Artisan::call('migrate', ['--force' => true]);

$schema = DB::scalar('select current_schema()');
$isOpen = app(Confessions::class)->isOpen();

echo "Browser tests will use the schema {$schema}.", PHP_EOL;

exit($schema === AppTestSchema::NAME && $isOpen ? 0 : 1);
