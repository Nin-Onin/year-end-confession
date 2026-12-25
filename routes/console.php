<?php

use App\Confessions\WrongCodes;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every visit clears out old counts of wrong codes. This does it on a day with no
// visits, once the live site's scheduler is on (SPEC.md, section 17).
Schedule::call(fn (WrongCodes $wrongCodes) => $wrongCodes->deleteOld())->everySixHours();
