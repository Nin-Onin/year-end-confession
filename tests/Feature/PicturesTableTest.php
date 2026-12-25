<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * SPEC.md, section 10: what the database itself guarantees about pictures.
 */
class PicturesTableTest extends TestCase
{
    use RefreshDatabase;

    private int $confession;

    protected function setUp(): void
    {
        parent::setUp();

        $this->confession = DB::table('confessions')->insertGetId([
            'anonymous_name' => 'Secret Admirer',
            'confession' => 'With a picture',
            'code_hash' => str_repeat('a', 64),
            'submit_key' => (string) Str::uuid(),
        ]);
        DB::table('pictures')->insert($this->picture());
    }

    #[DataProvider('changes')]
    public function test_a_picture_cannot_be_changed_or_deleted(string $sql): void
    {
        $this->expectExceptionMessage('Confessions cannot be edited or deleted');

        DB::statement($sql);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function changes(): array
    {
        return [
            'update' => ['update pictures set position = 2'],
            'delete' => ['delete from pictures'],
            'truncate' => ['truncate pictures'],
        ];
    }

    #[DataProvider('badPictures')]
    public function test_the_table_refuses(array $change): void
    {
        $this->expectException(QueryException::class);

        DB::table('pictures')->insert([...$this->picture(), 'position' => 2, ...$change]);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function badPictures(): array
    {
        return [
            'an empty file' => [['jpeg' => '\x']],
            'over 1 MB' => [['jpeg' => '\x'.str_repeat('00', 1_000_001)]],
            'a second picture in the same place' => [['position' => 1]],
            'a picture without a confession' => [['confession_id' => 0]],
        ];
    }

    /**
     * Onin would do this when something has to go at once, so the steps in the spec
     * must work the first time.
     */
    public function test_the_steps_in_the_spec_remove_a_confession_with_its_pictures(): void
    {
        $spec = str_replace("\r\n", "\n", file_get_contents(base_path('SPEC.md')));
        $steps = str($spec)->after('If Onin must remove one')->after("```sql\n")->before('```');
        $this->assertStringContainsString('delete from app.confessions where id = 123;', $steps);

        DB::unprepared($steps->replace('app.', 'app_test.')->replace('123', $this->confession));

        $this->assertSame([0, 0], [DB::table('confessions')->count(), DB::table('pictures')->count()]);
        // Everything is protected again afterwards.
        $this->assertSame(['O', 'O'], array_column(DB::select(
            "select tgenabled from pg_trigger where tgname in ('confessions_are_final', 'pictures_are_final') and tgrelid in ('confessions'::regclass, 'pictures'::regclass)",
        ), 'tgenabled'));
    }

    /**
     * @return array<string, mixed>
     */
    private function picture(): array
    {
        return ['confession_id' => $this->confession, 'position' => 1, 'width' => 1, 'height' => 1, 'jpeg' => '\xffd8'];
    }
}
