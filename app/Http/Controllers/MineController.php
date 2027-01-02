<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\MyNames;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * My confessions (SPEC.md, section 4).
 */
class MineController extends Controller
{
    public function show(Request $request, Confessions $confessions): View
    {
        $sent = $confessions->sentAs(MyNames::from($request));

        return view('mine', [
            'sent' => $sent,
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
