<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The tests shouldn't need a front-end build.
        $this->withoutVite();
    }

    /**
     * RefreshDatabase drops every table in the schema it's pointed at. Stop here
     * if that isn't app_test, before it can touch a real confession.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $schema = $app['config']->get("database.connections.{$connection}.search_path");

        if ($schema !== 'app_test') {
            throw new RuntimeException(
                'Tests may only run in the app_test schema. Run "php artisan config:clear", then check DB_SCHEMA in phpunit.xml.'
            );
        }

        return $app;
    }
}
