<?php

namespace Tests;

use App\Confessions\Confessions;
use App\Confessions\MyName;
use App\Confessions\MyNames;
use Illuminate\Support\Collection;
use stdClass;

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

    public function save(MyName $from, string $confession, string $submitKey): stdClass
    {
        return (object) ['id' => 1, 'preferred_name' => $from->name, 'confessed_at' => now()];
    }

    public function findSent(string $confession, string $submitKey): ?stdClass
    {
        return null;
    }

    public function sentAs(MyNames $names): Collection
    {
        return collect();
    }

    public function textOf(MyNames $names, int $id): ?string
    {
        return null;
    }
}
