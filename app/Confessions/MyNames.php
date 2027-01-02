<?php

namespace App\Confessions;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The names that this browser has made up, most recent first, each with a key of its own.
 *
 * They live in one encrypted cookie in the sender's browser and nowhere else. So nothing in the
 * database says who someone is, or that two names came from the same phone (SPEC.md, section 5).
 */
final class MyNames
{
    public const COOKIE = 'my_names';

    private const MINUTES = 180 * 24 * 60;

    /**
     * In bytes, for about 25 usual names or 5 of the longest. Encrypted, they take up twice as
     * much. Browsers drop a cookie over 4 KB without a word, and every key would go with it.
     */
    private const ROOM = 1000;

    /**
     * @param  list<MyName>  $names
     */
    private function __construct(private array $names) {}

    public static function from(Request $request): self
    {
        $cookie = $request->cookie(self::COOKIE);
        $saved = is_string($cookie) ? json_decode($cookie, true) : null;

        return new self(array_values(array_filter(array_map(MyName::read(...), is_array($saved) ? $saved : []))));
    }

    /**
     * The name this browser is writing as, or null if it hasn't made one up yet.
     */
    public function current(): ?MyName
    {
        return $this->names[0] ?? null;
    }

    /**
     * Writes as this name from now on. The same name keeps its key, and a new one gets its own.
     */
    public function writeAs(string $name): MyName
    {
        $isTheSame = fn (MyName $mine): bool => $mine->name === $name;
        $mine = array_find($this->names, $isTheSame) ?? MyName::new($name);

        $this->names = [$mine, ...array_filter($this->names, fn (MyName $other): bool => $other !== $mine)];

        return $mine;
    }

    /**
     * @return list<string>
     */
    public function keyHashes(): array
    {
        return array_map(fn (MyName $mine): string => $mine->keyHash(), $this->names);
    }

    /**
     * Only a response that changes the names should set this. Two tabs that each set it for no
     * reason could overwrite a name that the other has just added.
     */
    public function cookie(): Cookie
    {
        $names = array_map(fn (MyName $mine): array => [$mine->name, $mine->key], $this->names);

        // The oldest names make room for new ones.
        while (strlen($json = $this->json($names)) > self::ROOM) {
            array_pop($names);
        }

        // "Secure" is left open, and the framework turns it on over https.
        return cookie(self::COOKIE, $json, self::MINUTES, httpOnly: true, sameSite: 'lax');
    }

    public static function forget(): Cookie
    {
        return cookie()->forget(self::COOKIE);
    }

    /**
     * Written the usual way, "ñ" takes 6 bytes instead of 2 and an emoji 12 instead of 4.
     *
     * @param  list<array{string, string}>  $names
     */
    private function json(array $names): string
    {
        return json_encode(
            $names,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS,
        );
    }
}
