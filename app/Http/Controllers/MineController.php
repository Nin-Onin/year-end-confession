<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Sender;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use stdClass;

/**
 * My confessions (SPEC.md, section 4).
 */
class MineController extends Controller
{
    public function __invoke(Request $request, Confessions $confessions): View
    {
        $sender = Sender::from($request);

        if ($sender === null) {
            return view('mine', ['sender' => null, 'copies' => collect()]);
        }

        $sent = $confessions->sentBy($sender);

        return view('mine', [
            'sender' => $sender,
            // One copy for each name. Someone who went back to an earlier name gets another
            // one for it, so the newest message always comes first.
            'copies' => $sent->chunkWhile(
                fn (stdClass $one, int $i, Collection $copy): bool => $one->preferred_name === $copy->last()->preferred_name,
            ),
            // Only an empty page has the button that Onin's switch replaces.
            'isOpen' => $sent->isNotEmpty() || $confessions->isOpen(),
        ]);
    }
}
