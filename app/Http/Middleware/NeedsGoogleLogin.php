<?php

namespace App\Http\Middleware;

use App\Confessions\Sender;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends everyone who isn't logged in with Google to the login page, which says what Onin
 * will see.
 */
class NeedsGoogleLogin
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return Sender::from($request) === null ? redirect('/') : $next($request);
    }
}
