<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Manila;
use App\Confessions\MyNames;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The Sent page (SPEC.md, section 4).
 */
class SentController extends Controller
{
    public function __invoke(Request $request, Confessions $confessions): View|RedirectResponse
    {
        $sent = $request->session()->get('sent');
        // The name it was sent under. By now, the sender can be writing as another one.
        $mine = MyNames::from($request)->withCodeHash($sent['code_hash'] ?? '');

        // Nothing was sent from here, or it has been hidden from this device.
        if ($mine === null) {
            return redirect('/');
        }

        return view('sent', [
            'mine' => $mine,
            'sentAt' => Manila::time($sent['at']),
            // The code has to show even when the database is down.
            'isOpen' => rescue($confessions->isOpen(...), true),
        ]);
    }
}
