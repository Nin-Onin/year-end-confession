<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * SPEC.md, section 17: the two files that only Railway uses. Nothing on this computer runs them,
 * so a mistake in them would show on the live site first.
 */
class RailwayFilesTest extends TestCase
{
    /**
     * SPEC.md, section 5. At "INFO" and "DEBUG", the web server writes down visits with the IP
     * address, the browser and the address of the page. Its errors have them too.
     */
    public function test_the_web_server_never_writes_down_who_visits(): void
    {
        $settings = $this->withoutComments('Caddyfile');

        $this->assertSame(1, preg_match_all('/^\s*log\b/m', $settings), 'Only the one log at the top');
        $this->assertMatchesRegularExpression('/^\s*level ERROR$/m', $settings);
        $this->assertMatchesRegularExpression('/^\s*request delete$/m', $settings);
    }

    /**
     * Each page needs a connection to the database, and Supabase starts with 15.
     */
    public function test_fewer_pages_are_made_at_once_than_the_database_allows(): void
    {
        $this->assertSame(1, preg_match('/^\s*num_threads (\d+)$/m', $this->withoutComments('Caddyfile'), $pages));
        $this->assertLessThan(15, (int) $pages[1]);
    }

    /**
     * Linux can't start a file with the line ends of Windows.
     */
    public function test_the_start_file_has_the_line_ends_of_linux(): void
    {
        $file = file_get_contents(base_path('start-container.sh'));

        $this->assertStringStartsWith("#!/bin/bash\n", $file);
        $this->assertStringNotContainsString("\r", $file);
    }

    private function withoutComments(string $file): string
    {
        return preg_replace('/#.*$/m', '', file_get_contents(base_path($file)));
    }
}
