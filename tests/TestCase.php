<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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

        AppTestSchema::check($app);

        return $app;
    }
}
