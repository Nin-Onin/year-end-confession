<?php

namespace App\Confessions;

use Illuminate\Support\Str;

/**
 * One made-up name in the sender's own cookie, with the key that opens what was sent under it.
 */
final readonly class MyName
{
    private const KEY = '/^[A-Za-z0-9]{22}$/';

    private function __construct(
        public string $name,
        public string $key,
    ) {}

    /**
     * A name that this browser hasn't used yet. Its key is random, so it says nothing about
     * the person, the phone or their other names.
     */
    public static function new(string $name): self
    {
        return new self($name, Str::random(22));
    }

    /**
     * What a cookie has, or null if the site can't have written it.
     */
    public static function read(mixed $saved): ?self
    {
        [$name, $key] = is_array($saved) ? $saved + [null, null] : [null, null];

        return is_string($name) && is_string($key) && preg_match(self::KEY, $key) ? new self($name, $key) : null;
    }

    /**
     * The only form of the key that the database ever sees. It can't be turned back.
     */
    public function keyHash(): string
    {
        return hash_hmac('sha256', $this->key, config('app.key'));
    }
}
