<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use Illuminate\Contracts\View\View;

/**
 * The Welcome page (SPEC.md, section 4).
 */
class WelcomeController extends Controller
{
    public function __invoke(Confessions $confessions): View
    {
        return view('welcome', ['isOpen' => $confessions->isOpen()]);
    }
}
