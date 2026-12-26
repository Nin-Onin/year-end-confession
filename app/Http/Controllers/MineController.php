<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Sender;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * My confessions (SPEC.md, section 4).
 */
class MineController extends Controller
{
    public function __invoke(Request $request, Confessions $confessions): View
    {
        $sender = Sender::from($request);

        if ($sender === null) {
            return view('mine', ['sender' => null]);
        }

        $sent = $confessions->sentBy($sender);

        return view('mine', [
            'sender' => $sender,
            'confessions' => $sent,
            // Only an empty page has the button that Onin's switch replaces.
            'isOpen' => $sent->isNotEmpty() || $confessions->isOpen(),
        ]);
    }
}
