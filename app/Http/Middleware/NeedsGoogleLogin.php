<?php

namespace App\Http\Middleware;

use App\Confessions\Sender;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends everyone who isn't logged in with Google to Welcome, which says what Onin will see
 * and has the button to log in.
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
