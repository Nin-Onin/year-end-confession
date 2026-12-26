<?php

namespace App\Confessions;

use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Ramsey\Uuid\Uuid;
use stdClass;

/**
 * Everything the site does with confessions in the database.
 *
 * For visitors, confessions are looked up by code, never by name, because two
 * people can use the same name (SPEC.md, section 5). page(), all(), anyPicture()
 * and delete() work on everyone's, so they are only for Onin.
 */
class Confessions
{
    /** Shown in place of the main button while Onin has the site switched off. */
    public const CLOSED = "Onin isn't taking new confessions right now.";

    private const PER_PAGE = 25;

    /**
     * Whether Onin is taking new confessions (SPEC.md, section 6).
     */
    public function isOpen(): bool
    {
        return (bool) DB::table('site_settings')->value('is_open');
    }

    /**
     * Turns "Accept new confessions" on or off, from the next request on.
     */
    public function setOpen(bool $isOpen): void
    {
        DB::table('site_settings')->update(['is_open' => $isOpen]);
    }

    /**
     * Saves a confession and returns its code_hash and confessed_at. Sending the
     * same text with the same key again saves nothing new and returns the row from
     * the first time. That row can be under another name, if the sender changed it
     * before trying again.
     */
    public function save(MyName $from, string $confession, string $submitKey): stdClass
    {
        $saved = DB::table('confessions')->insertOrIgnoreReturning(
            [
                'anonymous_name' => $from->name,
                'confession' => $confession,
                'code_hash' => $from->code->hash(),
                'submit_key' => $this->keyForText($submitKey, $confession),
            ],
            ['code_hash', 'confessed_at'],
            'submit_key',
        );

        return $saved->first() ?? $this->findSent($confession, $submitKey);
    }

    /**
     * The row from an earlier try at sending this text, if that try got through.
     */
    public function findSent(string $confession, string $submitKey): ?stdClass
    {
        return DB::table('confessions')
            ->where('submit_key', $this->keyForText($submitKey, $confession))
            ->first(['code_hash', 'confessed_at']);
    }

    /**
     * Deletes one confession for good, with its pictures.
     */
    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            // Without this, the database refuses (SPEC.md, section 10). It ends together
            // with the transaction.
            DB::statement("set local confession.delete = 'allowed'");
            DB::table('confessions')->where('id', $id)->delete();
        });
    }

    /**
     * The name a code belongs to, or null when the code doesn't open anything.
     */
    public function nameFor(Code $code): ?string
    {
        return DB::table('confessions')->where('code_hash', $code->hash())->value('anonymous_name');
    }

    /**
     * What was sent with these codes, newest first, grouped by the code's hash. Each
     * one has a list of its pictures, with an id, a width and a height. Nobody can
     * add pictures anymore, but the ones that were sent before that still show.
     *
     * @param  list<Code>  $codes
     * @return Collection<string, Collection<int, stdClass>>
     */
    public function sentWith(array $codes): Collection
    {
        if ($codes === []) {
            return collect();
        }

        return $this->withPictures($this->newestFirst())
            ->addSelect('code_hash')
            ->whereIn('code_hash', $this->hashes($codes))
            ->get()
            ->map($this->readPictures(...))
            ->groupBy('code_hash');
    }

    /**
     * One page of Onin's table, with each confession's id and pictures.
     *
     * @return LengthAwarePaginator<int, stdClass>
     */
    public function page(): LengthAwarePaginator
    {
        return $this->withPictures($this->newestFirst())
            ->addSelect('id')
            ->paginate(self::PER_PAGE)
            ->through($this->readPictures(...));
    }

    /**
     * Every confession, newest first, without the pictures.
     *
     * @return LazyCollection<int, stdClass>
     */
    public function all(): LazyCollection
    {
        return $this->newestFirst()->cursor();
    }

    /**
     * A picture's file, but only if one of these codes opens it.
     *
     * @param  list<Code>  $codes
     */
    public function picture(string $id, array $codes): ?string
    {
        return $codes === [] ? null : $this->fileOf(DB::table('pictures')
            ->join('confessions', 'confessions.id', '=', 'pictures.confession_id')
            ->where('pictures.id', $id)
            ->whereIn('code_hash', $this->hashes($codes)));
    }

    /**
     * Any picture's file.
     */
    public function anyPicture(string $id): ?string
    {
        return $this->fileOf(DB::table('pictures')->where('id', $id));
    }

    protected function newestFirst(): Builder
    {
        return DB::table('confessions')
            ->select(['anonymous_name', 'confession', 'confessed_at'])
            ->orderByDesc('confessed_at')
            ->orderByDesc('id');
    }

    private function withPictures(Builder $confessions): Builder
    {
        return $confessions->selectSub(
            "select json_agg(json_build_object('id', id, 'width', width, 'height', height) order by position)
             from pictures where confession_id = confessions.id",
            'pictures',
        );
    }

    private function readPictures(stdClass $sent): stdClass
    {
        $sent->pictures = json_decode($sent->pictures ?? '[]');

        return $sent;
    }

    private function fileOf(Builder $picture): ?string
    {
        $jpeg = $picture->value('jpeg');

        return $jpeg === null ? null : stream_get_contents($jpeg);
    }

    /**
     * @param  list<Code>  $codes
     * @return list<string>
     */
    private function hashes(array $codes): array
    {
        return array_map(fn (Code $code): string => $code->hash(), $codes);
    }

    /**
     * Mixes the browser's key with the text. The same key and text always give the
     * same result, and any other text gives another one. So a retry is saved once
     * and new text is always saved, even when an old page sends its key again.
     */
    private function keyForText(string $submitKey, string $confession): string
    {
        return Uuid::uuid5($submitKey, $confession)->toString();
    }
}
