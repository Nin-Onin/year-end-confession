<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The SQL comes from SPEC.md, section 10.
 *
 * There is no down() on purpose, so a rollback can't drop the pictures.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create table pictures (
              id            uuid     primary key default gen_random_uuid(),
              confession_id bigint   not null references confessions (id) on delete cascade,
              position      smallint not null check (position > 0),
              width         smallint not null check (width > 0),
              height        smallint not null check (height > 0),
              jpeg          bytea    not null check (octet_length(jpeg) between 1 and 1000000),
              unique (confession_id, position)
            );

            alter table pictures alter column jpeg set storage external; -- a JPEG is already compressed
            alter table pictures enable row level security;

            create trigger pictures_are_final
            before update or delete or truncate on pictures
            for each statement execute function block_change();
            SQL);
    }
};
