<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\MyNames;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use stdClass;

/**
 * My confessions (SPEC.md, section 4).
 */
class MineController extends Controller
{
    public function show(Request $request, Confessions $confessions): View
    {
        $sent = $confessions->sentAs(MyNames::from($request));

        return view('mine', [
            // One copy for each name. Someone who went back to an earlier name gets another
            // one for it, so the newest message always comes first.
            'copies' => $sent->chunkWhile(
                fn (stdClass $one, int $i, Collection $copy): bool => $one->preferred_name === $copy->last()->preferred_name,
            ),
            // Only an empty page has the button that Onin's switch replaces.
            'isOpen' => $sent->isNotEmpty() || $confessions->isOpen(),
        ]);
    }

    /**
     * Throws away the keys in this browser, for people who share a phone. It deletes no
     * confession: Onin still has them all.
     */
    public function hide(Request $request): RedirectResponse
    {
        $request->session()->forget('sent');

        return redirect('/mine')->withCookie(MyNames::forget());
    }
}
