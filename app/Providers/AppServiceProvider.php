<?php

namespace App\Providers;

use App\Confessions\WrongCodes;
use Illuminate\Foundation\DevCommands;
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

        // After a page is sent, delete the counts of wrong codes that have run out. If
        // that fails, it's logged, and the page that was just sent stays as it is.
        $this->app->terminating(function (WrongCodes $wrongCodes): void {
            rescue(fn () => $wrongCodes->deleteOld());
        });
    }
}
