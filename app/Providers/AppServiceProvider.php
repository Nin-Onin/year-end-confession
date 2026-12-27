<?php

namespace App\Providers;

use App\Confessions\FailedLogins;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The site has no queued jobs, so "composer run dev" doesn't need a worker.
        DevCommands::except('queue');

        // On Windows, these say where temporary files go. "php artisan serve" leaves them
        // out, and then "Download CSV" fails once the file is bigger than 2 MB.
        array_push(ServeCommand::$passthroughVariables, 'TEMP', 'TMP');

        // Commands such as "migrate:fresh" delete every table, and the trigger on "confessions"
        // can't stop that. So they run only on Onin's computer and in the tests.
        DB::prohibitDestructiveCommands(! $this->app->environment('local', 'testing'));

        // After a page is sent, delete the counts of failed logins that have run out. If
        // that fails, it's logged, and the page that was just sent stays as it is. A command
        // has no route. The host may run it as someone whose files the pages can't change.
        $this->app->terminating(function (): void {
            if (request()->route() !== null) {
                rescue(FailedLogins::deleteOld(...));
            }
        });
    }
}
