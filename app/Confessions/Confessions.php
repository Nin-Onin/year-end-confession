<?php

namespace App\Confessions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use stdClass;

/**
 * Everything the public pages do with the database.
 *
 * Confessions are looked up by code, never by name, because two people can use
 * the same name (SPEC.md, section 5).
 */
class Confessions
{
    /** Shown in place of the main button while Onin has the site switched off. */
    public const CLOSED = "Onin isn't taking new confessions right now.";

    /**
     * Whether Onin is taking new confessions (SPEC.md, section 6).
     */
    public function isOpen(): bool
    {
        return (bool) DB::table('site_settings')->value('is_open');
    }

    /**
     * Whether there's room for more pictures. They take up far more than words, and
     * a full database couldn't save anyone's words either.
     */
    public function hasRoomForPictures(): bool
    {
        return DB::scalar("select pg_total_relation_size('pictures')") < config('confession.pictures_room_mb') * 1024 ** 2;
    }

    /**
     * Saves a confession and returns its code_hash and confessed_at. Sending the
     * same thing with the same key again saves nothing new and returns the row from
     * the first time. That row can be under another name, if the sender changed it
     * before trying again.
     *
     * @param  list<Picture>  $pictures
     */
    public function save(MyName $from, string $confession, string $submitKey, array $pictures = []): stdClass
    {
        $save = function () use ($from, $confession, $submitKey, $pictures): ?stdClass {
            $saved = DB::table('confessions')->insertOrIgnoreReturning(
                [
                    'anonymous_name' => $from->name,
                    'confession' => $confession,
                    'code_hash' => $from->code->hash(),
                    'submit_key' => $this->keyFor($submitKey, $confession, $pictures),
                ],
                ['id', 'code_hash', 'confessed_at'],
                'submit_key',
            )->first();

            if ($saved !== null && $pictures !== []) {
                DB::table('pictures')->insert(array_map(fn (Picture $picture, int $i): array => [
                    'confession_id' => $saved->id,
                    'position' => $i + 1,
                    'width' => $picture->width,
                    'height' => $picture->height,
                    'jpeg' => '\x'.bin2hex($picture->jpeg),
                ], $pictures, array_keys($pictures)));
            }

            return $saved;
        };

        // The words and their pictures are saved together or not at all.
        $saved = $pictures === [] ? $save() : DB::transaction($save);

        return $saved ?? $this->findSent($confession, $submitKey, $pictures);
    }

    /**
     * The row from an earlier try at sending this, if that try got through.
     *
     * @param  list<Picture>  $pictures
     */
    public function findSent(string $confession, string $submitKey, array $pictures = []): ?stdClass
    {
        return DB::table('confessions')
            ->where('submit_key', $this->keyFor($submitKey, $confession, $pictures))
            ->first(['code_hash', 'confessed_at']);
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
     * one has a list of its pictures, with an id, a width and a height.
     *
     * @param  list<Code>  $codes
     * @return Collection<string, Collection<int, stdClass>>
     */
    public function sentWith(array $codes): Collection
    {
        if ($codes === []) {
            return collect();
        }

        return DB::table('confessions')
            ->select(['confession', 'confessed_at', 'code_hash'])
            ->selectSub(
                "select json_agg(json_build_object('id', id, 'width', width, 'height', height) order by position)
                 from pictures where confession_id = confessions.id",
                'pictures',
            )
            ->whereIn('code_hash', $this->hashes($codes))
            ->orderByDesc('confessed_at')
            ->orderByDesc('id')
            ->get()
            ->each(fn (stdClass $sent) => $sent->pictures = json_decode($sent->pictures ?? '[]'))
            ->groupBy('code_hash');
    }

    /**
     * A picture's file, but only if one of these codes opens it.
     *
     * @param  list<Code>  $codes
     */
    public function picture(string $id, array $codes): ?string
    {
        $jpeg = $codes === [] ? null : DB::table('pictures')
            ->join('confessions', 'confessions.id', '=', 'pictures.confession_id')
            ->where('pictures.id', $id)
            ->whereIn('code_hash', $this->hashes($codes))
            ->value('jpeg');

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
     * Mixes the browser's key with what is being sent. The same key, text and
     * pictures always give the same result, and anything else gives another one. So
     * a retry is saved once and something new is always saved, even when an old page
     * sends its key again.
     *
     * @param  list<Picture>  $pictures
     */
    private function keyFor(string $submitKey, string $confession, array $pictures): string
    {
        // Text can't contain "\0", so it can't be mistaken for a picture.
        $sent = implode("\0", [$confession, ...array_map(fn (Picture $picture): string => $picture->fingerprint, $pictures)]);

        return Uuid::uuid5($submitKey, $sent)->toString();
    }
}
