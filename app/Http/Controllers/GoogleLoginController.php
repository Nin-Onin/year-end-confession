<?php

namespace App\Http\Controllers;

use App\Confessions\Sender;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User;
use RuntimeException;

/**
 * Logging in with Google, for everyone who sends or reads (SPEC.md, section 5). Onin's own
 * login is in LoginController.
 */
class GoogleLoginController extends Controller
{
    public const FAILED = "Google didn't log you in. Try again, or use another Google account.";

    /** Where someone can go on after the login, by the "to" of the button. Anything else means Welcome. */
    private const PAGES = ['welcome' => '/', 'write' => '/write', 'mine' => '/mine'];

    /**
     * Sends the visitor to Google's own login page.
     */
    public function start(Request $request): RedirectResponse
    {
        $to = $request->query('to');
        $page = is_string($to) ? self::PAGES[$to] ?? '/' : '/';
        // Browsers always say the address in small letters.
        $home = Str::lower(rtrim(config('app.url'), '/'));

        // Google sends everyone back to APP_URL. A browser that started at another address,
        // such as a phone over Wi-Fi, couldn't finish the login there.
        if ($request->getHttpHost() !== Str::after($home, '://')) {
            return $this->backTo($page, "Google login works only at {$home}.");
        }

        $request->session()->put('login_to', $page);

        // People share phones, so Google asks every time which account to use.
        return $this->google()->with(['prompt' => 'select_account'])->redirect();
    }

    /**
     * Google sends the visitor back to here.
     */
    public function finish(Request $request): RedirectResponse
    {
        $page = $request->session()->pull('login_to', '/');
        $account = $this->account($request);

        if ($account === null) {
            return $this->backTo($page, self::FAILED);
        }

        // Someone else may have sent something from this browser before.
        $request->session()->forget('sent');

        return redirect($page)->withCookie(
            Sender::loggedIn($account->getId(), $account->getName(), $account->getEmail())->cookie(),
        );
    }

    public function logOut(Request $request): RedirectResponse
    {
        $request->session()->forget('sent');

        return redirect('/')->withCookie(Sender::forget());
    }

    /**
     * The account that Google logged in, or null if it didn't log anyone in.
     */
    private function account(Request $request): ?User
    {
        // Someone who taps "Cancel" comes back without a code.
        if (! is_string($request->query('code'))) {
            return null;
        }

        try {
            $account = $this->google()->user();
        } catch (InvalidStateException) {
            // The login didn't start in this browser, or it started more than a day ago.
            return null;
        } catch (GuzzleException $e) {
            Log::warning('Google login failed: '.$this->reasonFor($e));

            return null;
        }

        // Anyone can type any address into a new Google account. Only a confirmed one is theirs.
        // This also understands the words "true" and "false".
        $isConfirmed = filter_var($account->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOL);

        return $isConfirmed && filled($account->getId()) && filled($account->getEmail()) ? $account : null;
    }

    private function google(): GoogleProvider
    {
        foreach (['client_id' => 'GOOGLE_CLIENT_ID', 'client_secret' => 'GOOGLE_CLIENT_SECRET'] as $setting => $name) {
            if (blank(config("services.google.{$setting}"))) {
                throw new RuntimeException("{$name} is missing in .env. README.md says where to get it.");
            }
        }

        return Socialite::driver('google')->enablePKCE();
    }

    /**
     * Google's own short word for what went wrong, such as "invalid_client" when the secret
     * in .env isn't right. The rest of its answer stays out of the log.
     */
    private function reasonFor(GuzzleException $e): string
    {
        $answer = $e instanceof BadResponseException ? json_decode((string) $e->getResponse()->getBody(), true) : null;
        $reason = is_array($answer) ? ($answer['error'] ?? null) : null;

        return is_string($reason) && preg_match('/^[a-z_]{1,40}$/', $reason) ? $reason : class_basename($e);
    }

    /**
     * Write needs a login, so whoever started there goes on from the login page.
     */
    private function backTo(string $page, string $error): RedirectResponse
    {
        return redirect($page === '/mine' ? '/mine' : '/')->with('login_error', $error);
    }
}
