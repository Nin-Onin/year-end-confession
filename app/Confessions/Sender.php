<?php

namespace App\Confessions;

use Error;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Someone who is logged in with Google, and the name they picked for Onin to call them.
 *
 * All of it lives in one encrypted cookie in their own browser. The site saves nothing about
 * them until they send a confession (SPEC.md, section 5).
 */
final readonly class Sender
{
    public const COOKIE = 'sender';

    private const DAYS = 30;

    /** The longest Google name that is kept. */
    private const GOOGLE_NAME_MAX = 100;

    /**
     * @param  string  $id  The ID number of the Google account. Unlike the email, it never changes.
     * @param  ?string  $name  The preferred name, or null until they pick one.
     * @param  int  $until  When the login ends, in seconds since 1970.
     */
    private function __construct(
        public string $id,
        public ?string $googleName,
        public string $email,
        public ?string $name,
        private int $until,
    ) {}

    public static function loggedIn(string $id, ?string $googleName, string $email): self
    {
        $googleName = mb_substr(Text::name($googleName), 0, self::GOOGLE_NAME_MAX);

        return new self(
            $id,
            // Some accounts have no name.
            $googleName === '' ? null : $googleName,
            $email,
            null,
            now()->addDays(self::DAYS)->getTimestamp(),
        );
    }

    /**
     * The one who is logged in on this browser, or null.
     */
    public static function from(Request $request): ?self
    {
        $cookie = $request->cookie(self::COOKIE);
        $saved = is_string($cookie) ? json_decode($cookie, true) : null;

        if (! is_array($saved)) {
            return null;
        }

        try {
            $sender = new self(...$saved);
        } catch (Error) {
            // Another version of the site made this cookie, and its parts don't fit anymore.
            return null;
        }

        // The browser throws the cookie away by then, but a copy of it could be used again.
        return $sender->until > now()->getTimestamp() ? $sender : null;
    }

    public function called(string $name): self
    {
        return new self($this->id, $this->googleName, $this->email, $name, $this->until);
    }

    public function cookie(): Cookie
    {
        // Browsers drop a cookie over 4 KB without a word. Written the usual way, "ñ" takes 6
        // bytes instead of 2 and an emoji 12 instead of 4.
        $json = json_encode(
            [$this->id, $this->googleName, $this->email, $this->name, $this->until],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS,
        );
        $minutes = intdiv($this->until - now()->getTimestamp(), 60);

        // "Secure" is left open, and the framework turns it on over https.
        return cookie(self::COOKIE, $json, $minutes, httpOnly: true, sameSite: 'lax');
    }

    public static function forget(): Cookie
    {
        return cookie()->forget(self::COOKIE);
    }
}
