<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * Laravel's check against forged requests (SPEC.md, section 11), without its extra cookie. Only
 * sites built with other tools need that one, and many servers refuse headers over 4 KB.
 */
class PreventForgery extends PreventRequestForgery
{
    protected $addHttpCookie = false;
}
