<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Sender;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The first page: the login page, or Welcome for someone who is logged in (SPEC.md, section 4).
 */
class WelcomeController extends Controller
{
    public function __invoke(Request $request, Confessions $confessions): View
    {
        $sender = Sender::from($request);

        return view($sender === null ? 'google-login' : 'welcome', [
            'sender' => $sender,
            'isOpen' => $confessions->isOpen(),
        ]);
    }
}
