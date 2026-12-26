<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Sender;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The Welcome page (SPEC.md, section 4).
 */
class WelcomeController extends Controller
{
    public function __invoke(Request $request, Confessions $confessions): View
    {
        return view('welcome', [
            'sender' => Sender::from($request),
            'isOpen' => $confessions->isOpen(),
        ]);
    }
}
