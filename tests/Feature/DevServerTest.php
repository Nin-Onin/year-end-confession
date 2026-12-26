<?php

namespace Tests\Feature;

use Illuminate\Foundation\Console\ServeCommand;
use Tests\TestCase;

class DevServerTest extends TestCase
{
    /**
     * Without them, PHP on Windows can't make a CSV file of more than 2 MB.
     */
    public function test_the_local_server_knows_where_temporary_files_go(): void
    {
        $this->assertContains('TEMP', ServeCommand::$passthroughVariables);
        $this->assertContains('TMP', ServeCommand::$passthroughVariables);
    }
}
