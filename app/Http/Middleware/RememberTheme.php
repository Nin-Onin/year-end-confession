<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends every page, error pages too, in the visitor's own choice of light or dark, so
 * the wrong colors never flash (SPEC.md, section 8).
 *
 * resources/js/theme.js puts the choice in a cookie. This runs before Laravel looks for
 * encrypted cookies, because a script can't make one.
 */
class RememberTheme
{
    private const COOKIE = 'theme';

    private const MINUTES = 365 * 24 * 60;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $theme = $request->cookie(self::COOKIE);
        $theme = in_array($theme, ['light', 'dark'], true) ? $theme : null;

        View::share('theme', $theme);

        $response = $next($request);

        if (! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        // Without this, Back could show the browser's own copy from before the last choice.
        $response->setVary('Cookie', replace: false);

        // Safari forgets a script's cookie after seven days, so the server sets it again.
        // Only pages do that. A picture can arrive late and bring back an older choice.
        if ($theme !== null) {
            $response->headers->setCookie(cookie(
                self::COOKIE,
                $theme,
                self::MINUTES,
                secure: $request->isSecure(),
                httpOnly: false,
                sameSite: 'lax',
            ));
        }

        return $response;
    }
}
