<?php

use App\Http\Controllers\WriteController;
use App\Http\Middleware\ForgetGoogle;
use App\Http\Middleware\KeepSessionSmall;
use App\Http\Middleware\OnlyHttps;
use App\Http\Middleware\PreventForgery;
use App\Http\Middleware\RememberTheme;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustRailway;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

// Error traces are written to the log, so leave out the values that were passed
// to each function. One of them could be a name, a key or a confession.
ini_set('zend.exception_ignore_args', '1');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // These run before everything else, so error pages get the headers and the
        // right colors too.
        $middleware->prepend([SecurityHeaders::class, RememberTheme::class]);
        $middleware->append(OnlyHttps::class);
        $middleware->replace(TrustProxies::class, TrustRailway::class);

        $middleware->web(append: ForgetGoogle::class, replace: [
            StartSession::class => KeepSessionSmall::class,
            PreventRequestForgery::class => PreventForgery::class,
        ]);

        // Laravel removes the spaces and line breaks around every field. A confession
        // has to stay exactly as it was typed.
        $middleware->trimStrings(except: ['confession']);

        $middleware->redirectTo(guests: '/admin/login', users: '/admin');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every error goes to the site's own log, and "false" keeps it from anything else that
        // collects errors. Some hosts do that by themselves, such as Laravel Cloud, together with
        // the visitor's IP address and browser (SPEC.md, section 5).
        $exceptions->report(function (Throwable $e): bool {
            $cause = $e;

            while ($cause !== null && ! $cause instanceof PDOException) {
                $cause = $cause->getPrevious();
            }

            if ($cause === null) {
                Log::error($e->getMessage(), ['exception' => $e]);
            } else {
                // When Postgres refuses a row, its message quotes the whole row. So log the
                // error code of a failed query and nothing else.
                Log::error('A database query failed. SQLSTATE '.($cause->errorInfo[0] ?? $cause->getCode()));
            }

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
