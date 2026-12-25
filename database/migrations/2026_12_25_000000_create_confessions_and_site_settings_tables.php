<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The SQL comes from SPEC.md, section 10.
 *
 * There is no down() on purpose, so a rollback can't drop the confessions.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create table confessions (
              id             bigint generated always as identity primary key,
              anonymous_name text        not null check (char_length(anonymous_name) <= 40 and anonymous_name ~ '\S'),
              confession     text        not null check (char_length(confession) <= 5000 and confession ~ '\S'),
              confessed_at   timestamptz not null default now(),
              code_hash      text        not null check (code_hash ~ '^[0-9a-f]{64}$'),
              submit_key     uuid        not null unique
            );

            create index confessions_newest  on confessions (confessed_at desc, id desc);
            create index confessions_by_code on confessions (code_hash, confessed_at desc);

            create table site_settings (
              id      boolean primary key default true check (id), -- allows only one row
              is_open boolean not null default true
            );
            insert into site_settings default values;

            alter table confessions   enable row level security;
            alter table site_settings enable row level security;

            create or replace function block_change() returns trigger language plpgsql as $$
            begin
              raise exception 'Confessions cannot be edited or deleted';
            end;
            $$;

            create trigger confessions_are_final
            before update or delete or truncate on confessions
            for each statement execute function block_change();
            SQL);
    }
};
