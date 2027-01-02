<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\MyNames;
use App\Confessions\Text;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Welcome, where a sender makes up a name (SPEC.md, section 4).
 */
class WelcomeController extends Controller
{
    public const BLANK = 'Even a mystery needs a name. Type anything.';

    public function __construct(private readonly Confessions $confessions) {}

    public static function tooLong(): string
    {
        return "That's over ".config('confession.name_max').' characters. Try a shorter one.';
    }

    /**
     * What the link opens. The box is empty, because on a shared phone the last name could be
     * someone else's.
     */
    public function show(): Response
    {
        return $this->page();
    }

    /**
     * "Change name" on Write.
     */
    public function change(Request $request): Response
    {
        return $this->page(MyNames::from($request)->current()?->name);
    }

    public function store(Request $request): Response|RedirectResponse
    {
        $name = Text::name($request->post('preferred_name'));

        $error = match (true) {
            $name === '' => self::BLANK,
            Text::length($name) > config('confession.name_max') => self::tooLong(),
            default => null,
        };

        if ($error !== null) {
            return $this->page($name, $error);
        }

        $names = MyNames::from($request);
        $names->writeAs($name);

        return redirect('/write')->withCookie($names->cookie());
    }

    private function page(?string $name = null, ?string $error = null): Response
    {
        return response()->view('welcome', [
            'name' => $name,
            'error' => $error,
            'isOpen' => $this->confessions->isOpen(),
        ], $error === null ? 200 : 422);
    }
}
