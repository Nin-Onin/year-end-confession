<?php

namespace Tests;

use Illuminate\Contracts\Foundation\Application;
use RuntimeException;

/**
 * Stops a test before it can touch a real confession.
 */
final class AppTestSchema
{
    public const NAME = 'app_test';

    public static function check(Application $app): void
    {
        $connection = $app['config']->get('database.default');

        if ($app['config']->get("database.connections.{$connection}.search_path") !== self::NAME) {
            throw new RuntimeException(
                'Tests may only run in the app_test schema. Run "php artisan config:clear", then check DB_SCHEMA in phpunit.xml and playwright.config.js.'
            );
        }
    }
}
