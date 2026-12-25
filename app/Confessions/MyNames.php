<?php

namespace App\Confessions;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The names this browser has used, with their codes, most recent first.
 *
 * They live in one encrypted cookie in the visitor's browser and nowhere else,
 * so nothing in the database links two names (SPEC.md, section 5).
 */
final class MyNames
{
    public const COOKIE = 'my_names';

    private const ROOM_FOR = 10;

    private const MINUTES = 180 * 24 * 60;

    /**
     * @param  list<MyName>  $names
     */
    private function __construct(private array $names) {}

    public static function from(Request $request): self
    {
        $saved = json_decode((string) $request->cookie(self::COOKIE), true);
        $names = [];

        foreach (is_array($saved) ? $saved : [] as [$name, $characters, $isOpened]) {
            if ($code = Code::read($characters)) {
                $names[] = new MyName($name, $code, (bool) $isOpened);
            }
        }

        return new self($names);
    }

    /**
     * @return list<Code>
     */
    public function codes(): array
    {
        return array_map(fn (MyName $mine): Code => $mine->code, $this->names);
    }

    /**
     * The name this browser is writing as, or null if it hasn't made one up yet.
     */
    public function current(): ?MyName
    {
        return $this->first(fn (MyName $mine): bool => ! $mine->isOpened);
    }

    public function named(string $name): ?MyName
    {
        return $this->first(fn (MyName $mine): bool => $mine->name === $name && ! $mine->isOpened);
    }

    public function withCodeHash(string $hash): ?MyName
    {
        return $this->first(fn (MyName $mine): bool => $mine->code->hash() === $hash);
    }

    /**
     * Writes as this name from now on. The same name keeps its code, and a new
     * name gets a new one.
     */
    public function writeAs(string $name): void
    {
        $this->putFirst($this->named($name) ?? new MyName($name, Code::make()));
    }

    /**
     * Adds confessions that were opened with a code.
     */
    public function open(string $name, Code $code): void
    {
        $this->putFirst($this->withCodeHash($code->hash()) ?? new MyName($name, $code, isOpened: true));
    }

    public function putFirst(MyName $mine): void
    {
        $others = array_filter($this->names, fn (MyName $other): bool => $other !== $mine);

        $this->names = array_slice([$mine, ...$others], 0, self::ROOM_FOR);
    }

    /**
     * Only a response that changes the names should set this. Two tabs that each
     * set it for no reason could overwrite a name the other has just added.
     */
    public function cookie(): Cookie
    {
        // Browsers drop a cookie over 4 KB without a word, and every code goes with
        // it. Written the usual way, "ñ" takes 6 bytes instead of 2 and an emoji 12
        // instead of 4, so ten long names wouldn't fit.
        $json = json_encode(
            array_map(fn (MyName $mine): array => [$mine->name, $mine->code->characters, (int) $mine->isOpened], $this->names),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS,
        );

        // "Secure" is left open, and the framework turns it on over https.
        return cookie(self::COOKIE, $json, self::MINUTES, httpOnly: true, sameSite: 'lax');
    }

    public static function forget(): Cookie
    {
        return cookie()->forget(self::COOKIE);
    }

    private function first(callable $matches): ?MyName
    {
        foreach ($this->names as $mine) {
            if ($matches($mine)) {
                return $mine;
            }
        }

        return null;
    }
}
