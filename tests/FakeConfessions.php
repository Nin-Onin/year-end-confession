<?php

namespace Tests;

use App\Confessions\Code;
use App\Confessions\Confessions;
use Illuminate\Support\Collection;

/**
 * Stands in for the database in tests that aren't about it.
 */
final class FakeConfessions extends Confessions
{
    public function __construct(private readonly bool $isOpen = true) {}

    public function isOpen(): bool
    {
        return $this->isOpen;
    }

    public function nameFor(Code $code): ?string
    {
        return null;
    }

    public function sentWith(array $codes): Collection
    {
        return collect();
    }
}
