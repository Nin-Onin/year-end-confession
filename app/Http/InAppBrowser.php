<?php

namespace App\Http;

use Illuminate\Http\Request;

/**
 * The browser inside another app, such as Messenger or Instagram, which opens when someone
 * taps a link there. Google refuses its login in these, so the page has to say how to go on
 * (SPEC.md, section 4).
 */
final class InAppBrowser
{
    /** Facebook, Messenger and Instagram name themselves. */
    private const NAMES = 'FBAN|FBAV|FB_IAB|Instagram';

    /**
     * Only looks at what the browser says about itself, and never saves it.
     */
    public static function isUsedFor(Request $request): bool
    {
        $browser = (string) $request->userAgent();

        // On an iPhone, every real browser says "Safari", Chrome and Firefox too.
        $isAppOnIphone = str_contains($browser, 'AppleWebKit/') && ! str_contains($browser, 'Safari/');

        // On Android, "wv" says it's a view inside an app.
        return $isAppOnIphone || preg_match('~'.self::NAMES.'|; wv\)~', $browser) === 1;
    }

    /**
     * The address that opens this page in Chrome, in the form that Android understands
     * (https://developer.chrome.com/docs/android/intents). Null on an iPhone, which has
     * nothing like it, and in other apps, where a tap on it can end on an error page.
     */
    public static function linkToChrome(Request $request): ?string
    {
        if (preg_match('~Android.*('.self::NAMES.')~', (string) $request->userAgent()) !== 1) {
            return null;
        }

        return "intent://{$request->getHttpHost()}{$request->getPathInfo()}#Intent;scheme={$request->getScheme()};package=com.android.chrome;end";
    }
}
