<?php

namespace Tests;

use App\Confessions\Confessions;
use App\Confessions\Sender;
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

    public function save(Sender $from, string $confession, string $submitKey): stdClass
    {
        return (object) ['id' => 1, 'preferred_name' => $from->name, 'confessed_at' => now()];
    }

    public function findSent(Sender $from, string $confession, string $submitKey): ?stdClass
    {
        return null;
    }

    public function sentBy(Sender $sender): Collection
    {
        return collect();
    }

    public function textOf(Sender $sender, int $id): ?string
    {
        return null;
    }

    public function lastNameOf(Sender $sender): ?string
    {
        return null;
    }
}
