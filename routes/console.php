<?php

use App\Confessions\Confessions;
use App\Confessions\FailedLogins;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// A host with a scheduler for Laravel runs these, such as Laravel Cloud. Railway has none. There,
// a timer in the database opens the site just as often, and that does both (SPEC.md, section 17).

// Supabase pauses a free database after a quiet week, and every read keeps it awake. The
// line in the log is how Onin can tell that this runs.
Schedule::call(function (): void {
    app(Confessions::class)->isOpen();
    Log::info('The database is awake.');
})
    ->name('Keep the database awake')
    ->everySixHours();

// Every visit clears out old counts of failed logins. This does it on a day with no visits.
Schedule::call(FailedLogins::deleteOld(...))
    ->name('Delete old counts of failed logins')
    ->everySixHours();
