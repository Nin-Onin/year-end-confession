<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    /**
     * An empty line in .env is easy to overlook. A session of 0 minutes would mean that
     * nobody sees their code, and "prefer" that confessions can travel without encryption.
     */
    #[TestWith(['SESSION_LIFETIME', 'session', 'lifetime', 1440])]
    #[TestWith(['DB_SSLMODE', 'database', 'connections.pgsql.sslmode', 'require'])]
    public function test_a_setting_that_is_empty_or_missing_is_safe(string $name, string $file, string $setting, mixed $expected): void
    {
        $before = $_SERVER[$name] ?? null;

        try {
            $_SERVER[$name] = '';
            $this->assertSame($expected, Arr::get(require config_path("{$file}.php"), $setting));
        } finally {
            $_SERVER[$name] = $before;
        }
    }
}
