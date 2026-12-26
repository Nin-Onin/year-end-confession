<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Proves that Postgres itself enforces SPEC.md, section 10, whatever the app does.
 */
class ConfessionsTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_update_is_refused(): void
    {
        $this->insert(['confession' => 'What I wrote.']);

        $this->assertRefused(
            'Confessions cannot be edited or deleted',
            fn () => DB::table('confessions')->update(['confession' => 'Something else.']),
        );

        $this->assertSaved(['What I wrote.']);
    }

    public function test_a_delete_is_refused(): void
    {
        $this->insert(['confession' => 'What I wrote.']);

        $this->assertRefused(
            'Confessions cannot be edited or deleted',
            fn () => DB::table('confessions')->delete(),
        );

        $this->assertSaved(['What I wrote.']);
    }

    public function test_a_truncate_is_refused(): void
    {
        $this->insert(['confession' => 'What I wrote.']);

        $this->assertRefused(
            'Confessions cannot be edited or deleted',
            fn () => DB::table('confessions')->truncate(),
        );

        $this->assertSaved(['What I wrote.']);
    }

    /**
     * Confessions::delete() says this first. AdminPageTest covers the button that uses it.
     */
    public function test_a_delete_that_was_meant_is_let_through_and_still_nothing_else(): void
    {
        $this->insert(['confession' => 'Stays.']);
        $this->insert(['confession' => 'Goes.']);

        DB::statement("set local confession.delete = 'allowed'");
        DB::table('confessions')->where('confession', 'Goes.')->delete();

        foreach ([
            fn () => DB::table('confessions')->update(['confession' => 'Something else.']),
            fn () => DB::table('confessions')->truncate(),
        ] as $change) {
            $this->assertRefused('Confessions cannot be edited or deleted', $change);
        }
        $this->assertSaved(['Stays.']);
    }

    public function test_after_a_delete_the_table_is_protected_again(): void
    {
        // A second connection, because this test's own one stays in a single transaction.
        config(['database.connections.second' => config('database.connections.pgsql')]);

        DB::usingConnection('second', function (): void {
            $this->app->make(Confessions::class)->delete(0);

            $this->assertRefused(
                'Confessions cannot be edited or deleted',
                fn () => DB::table('confessions')->where('id', 0)->delete(),
            );
        });
    }

    public function test_a_repeated_submit_key_saves_nothing_new(): void
    {
        $key = (string) Str::uuid();
        $this->insert(['confession' => 'Sent once.', 'submit_key' => $key]);

        // The way the spec says to insert: "on conflict (submit_key) do nothing".
        $saved = DB::table('confessions')->insertOrIgnoreReturning(
            $this->row(['confession' => 'Sent twice.', 'submit_key' => $key]),
            ['id'],
            'submit_key',
        );
        $this->assertCount(0, $saved);

        // Even a plain insert can't get past it.
        $this->assertRefused(
            'confessions_submit_key_key',
            fn () => $this->insert(['confession' => 'Sent twice.', 'submit_key' => $key]),
        );

        $this->assertSaved(['Sent once.']);
    }

    /**
     * Confessions from before the Google login have no account. No new one gets in without it.
     */
    public function test_a_confession_without_a_google_account_is_refused(): void
    {
        foreach (['google_id', 'google_email'] as $missing) {
            $this->assertRefused('confessions_have_a_sender', fn () => $this->insert([$missing => null]));
        }

        // Some accounts have no name.
        $this->insert(['google_name' => null, 'confession' => 'From an account without a name.']);
        $this->assertSaved(['From an account without a name.']);
    }

    #[DataProvider('textsOf5000Characters')]
    public function test_5000_characters_are_accepted(string $text): void
    {
        $this->insert(['confession' => $text]);

        $this->assertSaved([$text]);
    }

    #[DataProvider('textsOf5000Characters')]
    public function test_5001_characters_are_refused(string $text): void
    {
        $this->assertRefused(
            'confessions_confession_check',
            fn () => $this->insert(['confession' => $text.'x']),
        );

        $this->assertSaved([]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function textsOf5000Characters(): array
    {
        return [
            'plain letters' => [str_repeat('a', 5000)],
            'ñ, 2 bytes each' => [str_repeat('ñ', 5000)],
            'emoji, 4 bytes each' => [str_repeat('😀', 5000)],
            'line breaks' => [str_repeat("line\n", 1000)],
        ];
    }

    /**
     * @param  array<string, ?string>  $values
     */
    private function insert(array $values): void
    {
        DB::table('confessions')->insert($this->row($values));
    }

    /**
     * @param  array<string, ?string>  $values
     * @return array<string, ?string>
     */
    private function row(array $values): array
    {
        return $values + [
            'preferred_name' => 'Secret Admirer',
            'confession' => 'Salamat, Onin. You helped me more than you know.',
            'google_id' => '110169484474386276334',
            'google_name' => 'Maria Santos',
            'google_email' => 'maria@gmail.com',
            'submit_key' => (string) Str::uuid(),
        ];
    }

    private function assertRefused(string $reason, Closure $query): void
    {
        try {
            // Inside the test's own transaction this makes a savepoint, so the
            // table can still be read after Postgres refuses the query.
            DB::transaction($query);
        } catch (QueryException $e) {
            $this->assertStringContainsString($reason, $e->getMessage());

            return;
        }

        $this->fail('Postgres accepted a query it should refuse.');
    }

    /**
     * @param  list<string>  $confessions
     */
    private function assertSaved(array $confessions): void
    {
        $this->assertSame($confessions, DB::table('confessions')->orderBy('id')->pluck('confession')->all());
    }
}
