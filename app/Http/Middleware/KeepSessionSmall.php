<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Str;

/**
 * Laravel's session, which lives in a cookie here. Laravel also keeps the last address in it, with
 * everything after the "?", such as Google's code or the number that Facebook adds to a link. Many
 * servers refuse headers over 4 KB, and a long address would take up what's left of that.
 */
class KeepSessionSmall extends StartSession
{
    protected function storeCurrentUrl(Request $request, $session): void
    {
        parent::storeCurrentUrl($request, $session);

        if ($session->previousUrl() !== null) {
            $session->setPreviousUrl(Str::before($session->previousUrl(), '?'));
        }
    }
}
