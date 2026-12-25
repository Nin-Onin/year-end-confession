<?php

namespace App\Http\Controllers;

use App\Confessions\Code;
use App\Confessions\Confessions;
use App\Confessions\MyNames;
use App\Confessions\WrongCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * My confessions, and opening them with a code (SPEC.md, section 4).
 */
class MineController extends Controller
{
    public function __construct(private readonly Confessions $confessions) {}

    public function show(Request $request): Response
    {
        return $this->page($request);
    }

    public function open(Request $request, WrongCodes $wrongCodes): Response|RedirectResponse
    {
        $typed = $request->post('code');
        $typed = is_string($typed) ? $typed : '';

        // Even a right code has to wait here, or guessing could simply go on.
        if ($wrongCodes->areTooMany($request)) {
            return $this->page($request, $typed, 'Too many wrong codes. Wait 10 minutes and try again.', 429);
        }

        $code = Code::read($typed);
        $name = $code ? $this->confessions->nameFor($code) : null;

        if ($name === null) {
            if ($typed !== '') {
                $wrongCodes->add($request);
            }

            return $this->page($request, $typed, "That code doesn't open anything. Check it and try again.", 422);
        }

        $names = MyNames::from($request);
        $names->open($name, $code);

        // "#top", or the browser would stay down at the code box.
        return redirect('/mine#top')->withCookie($names->cookie());
    }

    public function hide(Request $request): RedirectResponse
    {
        $request->session()->forget('sent_at');

        return redirect('/mine')->withCookie(MyNames::forget());
    }

    private function page(Request $request, string $typedCode = '', ?string $error = null, int $status = 200): Response
    {
        $names = MyNames::from($request);

        // Each group is one code. Two people's codes stay apart even when their
        // names are the same.
        $groups = $this->confessions->sentWith($names->codes())
            ->map(fn (Collection $confessions, string $hash): array => [
                'mine' => $names->withCodeHash($hash),
                'confessions' => $confessions,
            ])
            ->values();

        return response()->view('mine', [
            'groups' => $groups,
            'typedCode' => $typedCode,
            'error' => $error,
            // Only an empty page has the button that Onin's switch replaces.
            'isOpen' => $groups->isNotEmpty() || $this->confessions->isOpen(),
        ], $status);
    }
}
