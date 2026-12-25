<?php

namespace App\Confessions;

use Illuminate\Cache\FileStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Counts the wrong codes and failed logins on each network, so nobody can guess
 * their way in (SPEC.md, section 11). Right ones don't count, and sending is never
 * counted.
 */
enum WrongGuesses: string
{
    case Codes = 'wrong codes';
    case Logins = 'failed logins';

    public function areTooMany(Request $request): bool
    {
        return $this->limiter()->tooManyAttempts($this->key($request), $this->allowed());
    }

    public function add(Request $request): void
    {
        $this->limiter()->increment($this->key($request), $this->minutes() * 60);
    }

    /**
     * What to say when there were too many.
     */
    public function message(): string
    {
        return "Too many {$this->value}. Wait {$this->minutes()} minutes and try again.";
    }

    /**
     * Deletes counts that have run out. A file cache does this only when the same
     * key is read again, and these keys change every day, so the scrambled IP
     * addresses would stay on disk. The privacy page says they're gone in a day.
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

    private function allowed(): int
    {
        return match ($this) {
            self::Codes => 10,
            self::Logins => 5,
        };
    }

    private function minutes(): int
    {
        return match ($this) {
            self::Codes => 10,
            self::Logins => 15,
        };
    }

    /**
     * A scrambled form of the visitor's network. It can't be turned back into an
     * IP address without APP_KEY, and it's different every day.
     */
    private function key(Request $request): string
    {
        $keyForToday = hash_hmac('sha256', $this->value.' on '.now()->toDateString(), config('app.key'));

        // One IPv6 connection owns billions of addresses that share their first
        // half, so count that half. An IPv4 address is counted whole.
        $network = IpUtils::anonymize($request->ip(), v4Bytes: 0, v6Bytes: 8);

        return hash_hmac('sha256', $network, $keyForToday);
    }

    private function limiter(): RateLimiter
    {
        return app(RateLimiter::class);
    }
}
