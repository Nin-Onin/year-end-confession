<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the headers from SPEC.md, section 11, with every page.
 */
class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Laravel puts this nonce on every tag that @vite writes. Any other inline
        // script needs nonce="{{ Vite::cspNonce() }}", or the browser won't run it.
        $nonce = Vite::useCspNonce();

        // Vite's dev server answers only on this computer. A phone on the same Wi-Fi would
        // get pages without any design, so it always gets the built files.
        if (! in_array($request->getHost(), ['localhost', '127.0.0.1'], true)) {
            Vite::useHotFile(storage_path('framework/no-dev-server'));
        }

        $response = $next($request);

        // When someone opens a picture, the browser shows it in a viewer of its own that
        // needs inline styles. A picture can't bring any styles itself.
        $isPicture = $response->headers->get('Content-Type') === 'image/jpeg';

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce, $isPicture));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('X-Robots-Tag', 'noindex');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce, bool $isPicture): string
    {
        $vite = $this->viteDevServer();
        $viteSocket = str_replace('http', 'ws', $vite);

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' {$vite}",
            $isPicture ? "style-src 'unsafe-inline'" : "style-src 'self' 'nonce-{$nonce}' {$vite}",
            // "blob:" is a picture that someone has just picked on the Write page.
            "img-src 'self' data: blob: {$vite}",
            "font-src 'self' {$vite}",
            "connect-src 'self' {$vite} {$viteSocket}",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];

        return implode('; ', array_map(trim(...), $directives));
    }

    /**
     * The address of Vite's dev server while it runs on localhost, or an empty
     * string. On a live site the policy never loosens.
     */
    private function viteDevServer(): string
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return '';
        }

        return trim(file_get_contents(Vite::hotFile()));
    }
}
