<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Manila;
use App\Confessions\MyNames;
use App\Confessions\Quotes;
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

        // Nothing was sent from this browser.
        if (! isset($sent['id'])) {
            return redirect('/');
        }

        // It was sent, so this has to show even when the database is down by now.
        [$isOpen, $confession] = rescue(
            fn (): array => [$confessions->isOpen(), $confessions->textOf(MyNames::from($request), $sent['id'])],
            [true, null],
        );

        return view('sent', [
            'name' => $sent['name'],
            'sentAt' => Manila::time($sent['at']),
            'confession' => $confession,
            'quote' => Quotes::for($sent['id']),
            'isOpen' => $isOpen,
        ]);
    }
}
