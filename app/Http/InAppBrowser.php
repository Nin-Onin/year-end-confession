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
    /** Facebook, Messenger and Instagram name themselves. On Android, "wv" says it's a view inside an app. */
    private const NAMES = '~FBAN|FBAV|FB_IAB|Instagram|; wv\)~';

    /**
     * Only looks at what the browser says about itself, and never saves it.
     */
    public static function isUsedFor(Request $request): bool
    {
        $browser = (string) $request->userAgent();

        // On an iPhone, every real browser says "Safari", Chrome and Firefox too.
        $isAppOnIphone = str_contains($browser, 'AppleWebKit/') && ! str_contains($browser, 'Safari/');

        return $isAppOnIphone || preg_match(self::NAMES, $browser) === 1;
    }
}
