<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens the live site only over https (SPEC.md, section 15, check 25).
 */
class OnlyHttps
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $home = rtrim(config('app.url'), '/');

        // The host's proxy says how the visitor came in. If it doesn't, leave the page alone,
        // or it could go round in circles. On localhost and over Wi-Fi there's no proxy, and
        // APP_URL isn't https.
        if ($request->header('X-Forwarded-Proto') === 'http' && str_starts_with($home, 'https://')) {
            // Without "no-store", a copy of this could go to someone who is on https already.
            return redirect($home.$request->getRequestUri(), 307, ['Cache-Control' => 'no-store']);
        }

        return $next($request);
    }
}
