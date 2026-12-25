<?php

namespace App\Confessions;

/**
 * The private code that opens one name's confessions (SPEC.md, section 5).
 */
final class Code
{
    /** Capital letters and digits, without the look-alikes 0, O, 1, I and L. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const LENGTH = 10;

    /**
     * @param  string  $characters  The ten characters, without the dash.
     */
    private function __construct(public readonly string $characters) {}

    public static function make(): self
    {
        $characters = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $characters .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return new self($characters);
    }

    /**
     * Reads a typed code. Lowercase letters and a missing dash are fine. Returns
     * null when it can't be a code at all.
     */
    public static function read(string $typed): ?self
    {
        $characters = preg_replace('/[^A-Z0-9]/', '', strtoupper($typed));

        return strlen($characters) === self::LENGTH && strspn($characters, self::ALPHABET) === self::LENGTH
            ? new self($characters)
            : null;
    }

    /**
     * The only form of a code that the database ever sees.
     */
    public function hash(): string
    {
        return hash_hmac('sha256', $this->characters, config('app.key'));
    }

    public function __toString(): string
    {
        return substr($this->characters, 0, 5).'-'.substr($this->characters, 5);
    }
}
