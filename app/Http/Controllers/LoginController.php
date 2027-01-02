<?php

namespace App\Http\Controllers;

use App\Confessions\FailedLogins;
use App\Confessions\Text;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Onin's login (SPEC.md, section 6). There's one account, and "php artisan
 * admin:create" is the only way to make it or to change it.
 */
class LoginController extends Controller
{
    public const WRONG = 'Wrong key. Check the email and the password, then try again.';

    public function show(): Response
    {
        return $this->page();
    }

    public function store(Request $request): Response|RedirectResponse
    {
        $email = Text::name($request->post('email'));
        $password = $request->post('password');
        // The terminal drops spaces around a new password, so drop them here too.
        $password = is_string($password) ? trim($password) : '';

        // Even the right password has to wait here, or guessing could simply go on.
        if (FailedLogins::areTooMany($request)) {
            return $this->page($email, FailedLogins::TOO_MANY, 429);
        }

        if (Auth::attempt(['email' => Str::lower($email), 'password' => $password])) {
            return redirect('/admin');
        }

        if ($email !== '' && $password !== '') {
            FailedLogins::add($request);
        }

        return $this->page($email, self::WRONG, 422);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->logOutEverywhere();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    private function page(string $email = '', ?string $error = null, int $status = 200): Response
    {
        return response()->view('login', compact('email', 'error'), $status);
    }
}
