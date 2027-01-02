<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The SQL comes from SPEC.md, section 10. It changes no confession. The ones from before keep
 * what they have, and the site doesn't read their Google accounts anymore.
 *
 * There is no down() on purpose, so a rollback can't ask anyone for an account again.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            alter table confessions drop constraint confessions_have_a_sender;
            drop index confessions_by_sender;

            -- The database itself refuses to save who a new confession is from. "Not valid" lets the
            -- ones from the days of the Google login stay as they are.
            alter table confessions add constraint confessions_are_anonymous
              check (google_id is null and google_name is null and google_email is null) not valid;

            create index confessions_by_code on confessions (code_hash, confessed_at desc);
            SQL);
    }
};
