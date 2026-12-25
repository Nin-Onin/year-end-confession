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
     * The name a code belongs to, or null when the code doesn't open anything.
     */
    public function nameFor(Code $code): ?string
    {
        return DB::table('confessions')->where('code_hash', $code->hash())->value('anonymous_name');
    }

    /**
     * What was sent with these codes, newest first, grouped by the code's hash.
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
            ->whereIn('code_hash', array_map(fn (Code $code): string => $code->hash(), $codes))
            ->orderByDesc('confessed_at')
            ->orderByDesc('id')
            ->get(['confession', 'confessed_at', 'code_hash'])
            ->groupBy('code_hash');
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
