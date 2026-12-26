<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The SQL comes from SPEC.md, section 10. It changes no confession. The ones from before the
 * Google login stay as they are, without an account.
 *
 * There is no down() on purpose, so a rollback can't drop the accounts.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            alter table confessions rename column anonymous_name to preferred_name;
            alter table confessions rename constraint confessions_anonymous_name_check to confessions_preferred_name_check;

            -- Nothing uses it anymore, but the confessions that have one keep it.
            alter table confessions alter column code_hash drop not null;

            alter table confessions
              add column google_id    text,
              add column google_name  text,
              add column google_email text;

            -- Every new confession says which Google account it came from. "Not valid" lets the
            -- ones from before the Google login stay as they are.
            alter table confessions add constraint confessions_have_a_sender
              check (google_id is not null and google_email is not null) not valid;

            drop index confessions_by_code;
            create index confessions_by_sender on confessions (google_id, confessed_at desc);
            SQL);
    }
};
