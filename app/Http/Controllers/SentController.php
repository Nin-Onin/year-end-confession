<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Manila;
use App\Confessions\Sender;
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

        // Nothing was sent from this browser since the login.
        if (! isset($sent['name'])) {
            return redirect('/');
        }

        // It was sent, so this has to show even when the database is down by now.
        [$isOpen, $confession] = rescue(
            fn (): array => [
                $confessions->isOpen(),
                $confessions->textOf(Sender::from($request), $sent['id'] ?? 0),
            ],
            [true, null],
        );

        return view('sent', [
            'name' => $sent['name'],
            'email' => $sent['email'],
            'sentAt' => Manila::time($sent['at']),
            'confession' => $confession,
            'isOpen' => $isOpen,
            'isNew' => $request->session()->has('just_sent'),
        ]);
    }
}
