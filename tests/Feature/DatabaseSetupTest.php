<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tests_run_in_their_own_schema(): void
    {
        $this->assertSame('app_test', DB::scalar('select current_schema()'));
    }

    /**
     * Laravel's own sessions table would save every visitor's IP address.
     */
    public function test_there_is_no_sessions_password_reset_cache_or_jobs_table(): void
    {
        $this->assertEqualsCanonicalizing(
            ['confessions', 'migrations', 'pictures', 'site_settings', 'users'],
            Schema::getTableListing('app_test', schemaQualified: false),
        );
    }

    public function test_row_level_security_is_on_with_no_policies(): void
    {
        $protected = DB::table('pg_tables')
            ->where('schemaname', 'app_test')
            ->where('rowsecurity', true)
            ->pluck('tablename')
            ->all();

        $this->assertEqualsCanonicalizing(['confessions', 'pictures', 'site_settings', 'users'], $protected);
        $this->assertSame(0, DB::table('pg_policies')->where('schemaname', 'app_test')->count());
    }
}
