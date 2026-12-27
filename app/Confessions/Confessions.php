<?php

namespace App\Confessions;

use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Ramsey\Uuid\Uuid;
use stdClass;

/**
 * Everything the site does with confessions in the database.
 *
 * For senders, confessions are looked up by the ID number of their Google account, never by
 * a name or an email (SPEC.md, section 5). page(), all(), picture() and delete() work on
 * everyone's, so they are only for Onin.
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
     * Saves a confession and returns its id, preferred_name and confessed_at. Sending the
     * same text with the same key again saves nothing new and returns the row from the first
     * time. That row can have another name, if the sender changed it before trying again.
     */
    public function save(Sender $from, string $confession, string $submitKey): stdClass
    {
        $saved = DB::table('confessions')->insertOrIgnoreReturning(
            [
                'preferred_name' => $from->name,
                'confession' => $confession,
                'google_id' => $from->id,
                'google_name' => $from->googleName,
                'google_email' => $from->email,
                'submit_key' => $this->mixedKey($from, $confession, $submitKey),
            ],
            ['id', 'preferred_name', 'confessed_at'],
            'submit_key',
        );

        return $saved->first() ?? $this->findSent($from, $confession, $submitKey);
    }

    /**
     * The row from an earlier try at sending this text, if that try got through.
     */
    public function findSent(Sender $from, string $confession, string $submitKey): ?stdClass
    {
        return DB::table('confessions')
            ->where('submit_key', $this->mixedKey($from, $confession, $submitKey))
            ->first(['id', 'preferred_name', 'confessed_at']);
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
     * What this Google account has sent, newest first.
     *
     * @return Collection<int, stdClass>
     */
    public function sentBy(Sender $sender): Collection
    {
        return $this->newestFirst()->where('google_id', $sender->id)->get();
    }

    /**
     * The text of one of this account's own confessions, or null if it has none like that.
     */
    public function textOf(Sender $sender, int $id): ?string
    {
        return DB::table('confessions')->where('google_id', $sender->id)->where('id', $id)->value('confession');
    }

    /**
     * The preferred name this Google account used last, or null if it never sent anything.
     */
    public function lastNameOf(Sender $sender): ?string
    {
        return $this->newestFirst()->where('google_id', $sender->id)->first()?->preferred_name;
    }

    /**
     * One page of Onin's table. Each confession has its id and a list of its pictures, with
     * an id, a width and a height. Nobody can add pictures anymore, but the ones that were
     * sent before that still show.
     *
     * @return LengthAwarePaginator<int, stdClass>
     */
    public function page(): LengthAwarePaginator
    {
        return $this->newestFirst()
            ->addSelect('id')
            ->selectSub(
                "select json_agg(json_build_object('id', id, 'width', width, 'height', height) order by position)
                 from pictures where confession_id = confessions.id",
                'pictures',
            )
            // Nobody has this many pages. Typed by hand, a much higher number breaks the query.
            ->paginate(self::PER_PAGE, page: min(Paginator::resolveCurrentPage(), 1_000_000))
            ->through(function (stdClass $sent): stdClass {
                $sent->pictures = json_decode($sent->pictures ?? '[]');

                return $sent;
            });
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
     * A picture's file, or null if there's no such picture.
     */
    public function picture(string $id): ?string
    {
        $jpeg = DB::table('pictures')->where('id', $id)->value('jpeg');

        return $jpeg === null ? null : stream_get_contents($jpeg);
    }

    protected function newestFirst(): Builder
    {
        return DB::table('confessions')
            ->select(['preferred_name', 'google_name', 'google_email', 'confession', 'confessed_at'])
            ->orderByDesc('confessed_at')
            ->orderByDesc('id');
    }

    /**
     * Mixes the browser's key with the account and the text. The same three always give the
     * same result, and any other text or account gives another one. So a retry is saved once
     * and new text is always saved, even when an old page sends its key again.
     */
    private function mixedKey(Sender $from, string $confession, string $submitKey): string
    {
        return Uuid::uuid5($submitKey, "{$from->id} {$confession}")->toString();
    }
}
