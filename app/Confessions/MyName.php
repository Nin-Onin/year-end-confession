<?php

namespace App\Confessions;

/**
 * One anonymous name in the visitor's cookie, with its code.
 */
final readonly class MyName
{
    /**
     * @param  bool  $isOpened  True when the code came from "Have a code?". It
     *                          then opens confessions, and nothing is ever sent
     *                          with it. Otherwise a friend who opened their code
     *                          on this phone could read what its owner writes
     *                          under the same name.
     */
    public function __construct(
        public string $name,
        public Code $code,
        public bool $isOpened = false,
    ) {}
}
