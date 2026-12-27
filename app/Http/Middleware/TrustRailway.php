<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On Railway, every request comes from the host's proxy over plain http. This takes https and
 * the visitor's own address from what the proxy says (SPEC.md, section 17). Anywhere else, a
 * visitor could have made these headers up, so they count for nothing.
 */
class TrustRailway extends TrustProxies
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.on_railway')) {
            $this->proxies = '*';

            // Only these two. The proxy passes on a port or a path that a visitor made up.
            $this->headers = Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO;

            // Railway promises the visitor's address only here. Its list of addresses can
            // have any length, and Laravel would take the last one, which is the proxy's.
            $request->headers->set('X-Forwarded-For', $request->headers->get('X-Real-IP', ''));
        }

        return parent::handle($request, $next);
    }
}
