<?php

namespace App\Confessions;

use Illuminate\Cache\FileStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Counts the failed logins to Onin's page on each network, so nobody can guess their way in
 * (SPEC.md, section 11). Right ones don't count, and sending is never counted.
 */
final class FailedLogins
{
    public const TOO_MANY = 'Too many failed logins. Wait '.self::MINUTES.' minutes and try again.';

    private const ALLOWED = 5;

    private const MINUTES = 15;

    public static function areTooMany(Request $request): bool
    {
        return self::limiter()->tooManyAttempts(self::key($request), self::ALLOWED);
    }

    public static function add(Request $request): void
    {
        self::limiter()->increment(self::key($request), self::MINUTES * 60);
    }

    /**
     * Deletes counts that have run out. A file cache does this only when the same
     * key is read again, and these keys change every day, so the scrambled IP
     * addresses would stay on disk. SPEC.md says they're gone within a day.
     */
    public static function deleteOld(): void
    {
        $counts = Cache::store(config('cache.limiter'));

        // Once an hour is enough, and keeps this from slowing down every page.
        if (! $counts->getStore() instanceof FileStore || ! $counts->add('cleaned', true, now()->addHour())) {
            return;
        }

        foreach (File::allFiles($counts->getStore()->getDirectory()) as $file) {
            // Every count here runs out in minutes, so an hour-old file is finished.
            if ($file->getMTime() <= now()->subHour()->getTimestamp()) {
                File::delete($file->getPathname());
            }
        }
    }

    /**
     * A scrambled form of the visitor's network. It can't be turned back into an
     * IP address without APP_KEY, and it's different every day.
     */
    private static function key(Request $request): string
    {
        $keyForToday = hash_hmac('sha256', 'failed logins on '.now()->toDateString(), config('app.key'));

        // One IPv6 connection owns billions of addresses that share their first
        // half, so count that half. An IPv4 address is counted whole.
        $network = IpUtils::anonymize($request->ip(), v4Bytes: 0, v6Bytes: 8);

        return hash_hmac('sha256', $network, $keyForToday);
    }

    private static function limiter(): RateLimiter
    {
        return app(RateLimiter::class);
    }
}
