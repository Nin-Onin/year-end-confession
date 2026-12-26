<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The SQL comes from SPEC.md, section 10. It changes no confession, only the function
 * that both tables ask before every change.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create or replace function block_change() returns trigger language plpgsql as $$
            begin
              -- Only the Delete button on /admin says this, for one confession at a time.
              if tg_op = 'DELETE' and current_setting('confession.delete', true) = 'allowed' then
                return null;
              end if;

              raise exception 'Confessions cannot be edited or deleted';
            end;
            $$;
            SQL);
    }
};
