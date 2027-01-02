<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Str;

/**
 * Laravel's session, which lives in a cookie here. Laravel also keeps the last address in it, with
 * everything after the "?", such as the number that Facebook adds to a link to recognize who tapped
 * it. The site doesn't want that. A long address would also take up too much of the 4 KB that many
 * servers allow for headers.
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
