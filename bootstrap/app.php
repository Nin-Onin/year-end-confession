<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// Error traces are written to the log, so leave out the values that were passed
// to each function. One of them could be a name, a confession or a code.
ini_set('zend.exception_ignore_args', '1');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Runs before everything else, so error pages get the headers too.
        $middleware->prepend(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // When Postgres refuses a row, its message quotes the whole row. Log the
        // error code of a failed query and nothing else.
        $exceptions->report(function (QueryException $e): bool {
            Log::error('A database query failed. SQLSTATE '.($e->errorInfo[0] ?? $e->getCode()));

            return false;
        });
    })->create();
