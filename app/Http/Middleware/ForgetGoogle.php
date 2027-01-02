<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Until 2 January 2027 people logged in with Google, and a cookie in their browser kept their
 * Google name and email for 30 days. The site doesn't want to know who they are anymore, so it
 * throws that cookie away unread.
 *
 * From February 2027 on nobody has one, and this can go.
 */
class ForgetGoogle
{
    private const COOKIE = 'sender';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->cookies->has(self::COOKIE)) {
            $response->headers->setCookie(cookie()->forget(self::COOKIE));
        }

        return $response;
    }
}
