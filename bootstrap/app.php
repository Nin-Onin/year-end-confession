<?php

use App\Http\Controllers\WriteController;
use App\Http\Middleware\RememberTheme;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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
        // These run before everything else, so error pages get the headers and the
        // right colors too.
        $middleware->prepend([SecurityHeaders::class, RememberTheme::class]);

        // Laravel removes the spaces and line breaks around every field. A confession
        // has to stay exactly as it was typed.
        $middleware->trimStrings(except: ['confession']);

        $middleware->redirectTo(guests: '/admin/login', users: '/admin');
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

        $exceptions->render(function (Throwable $e, Request $request) {
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            // Whatever goes wrong while sending, the text goes back to the sender.
            if ($request->isMethod('post') && $request->is('write') && $request->hasSession()) {
                return WriteController::notSent($request, $status);
            }

            // On phones older than iOS 16.4, a page left open for a day has expired. Open
            // it again, or they'd get stuck on a page that only says "Page Expired".
            if ($status === 419) {
                return back(fallback: '/');
            }
        });
    })->create();
