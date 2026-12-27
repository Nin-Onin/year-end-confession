<?php

namespace App\Http;

use Illuminate\Http\Request;

/**
 * The browser inside another app, such as Messenger or Instagram, which opens when someone
 * taps a link there. Google refuses its login in these, so the login has to open in the
 * phone's own browser (SPEC.md, section 4).
 */
final class InAppBrowser
{
    /** Facebook, Messenger and Instagram name themselves. */
    private const NAMES = '~FBAN|FBAV|FB_IAB|Instagram~';

    /**
     * Only looks at what the browser says about itself, and never saves it.
     */
    public static function isUsedFor(Request $request): bool
    {
        $browser = (string) $request->userAgent();
        // On an iPhone, every real browser says "Safari", Chrome and Firefox too.
        $isAppOnIphone = str_contains($browser, 'AppleWebKit/') && ! str_contains($browser, 'Safari/');
        // On Android, "wv" says it's a view inside an app.
        $isAppOnAndroid = str_contains($browser, '; wv)');

        return $isAppOnIphone || $isAppOnAndroid || preg_match(self::NAMES, $browser) === 1;
    }

    /**
     * A link that makes the app open this path of the site in Chrome, or in Safari on an
     * iPhone. Null in other apps, where a tap on it can end on an error page.
     */
    public static function linkOut(Request $request, string $path): ?string
    {
        $browser = (string) $request->userAgent();
        $scheme = $request->getScheme();
        $address = $request->getHttpHost().$path;

        return match (true) {
            preg_match(self::NAMES, $browser) !== 1 => null,
            // https://developer.chrome.com/docs/android/intents
            str_contains($browser, 'Android') => "intent://{$address}#Intent;scheme={$scheme};package=com.android.chrome;end",
            // Apple has nothing official for this. https://github.com/shalanah/inapp-debugger
            // keeps a list of what works on iPhones.
            str_contains($browser, 'Instagram') => 'instagram://extbrowser/?url='.rawurlencode("{$scheme}://{$address}"),
            default => "x-safari-{$scheme}://{$address}",
        };
    }
}
