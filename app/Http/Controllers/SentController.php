<?php

namespace App\Http\Controllers;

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
    public function __invoke(Request $request): View|RedirectResponse
    {
        $mine = MyNames::from($request)->current();
        $sentAt = $request->session()->get('sent_at');

        // Nothing was sent from here, or it has been hidden from this device.
        if ($mine === null || $sentAt === null) {
            return redirect('/');
        }

        return view('sent', ['mine' => $mine, 'sentAt' => Manila::time($sentAt)]);
    }
}
