<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\MyNames;
use App\Confessions\Text;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The Name page (SPEC.md, section 4).
 */
class NameController extends Controller
{
    public const BLANK = 'Type a name first. Anything works.';

    public function show(Request $request, Confessions $confessions): Response
    {
        return $this->page(MyNames::from($request)->current()?->name, isOpen: $confessions->isOpen());
    }

    public function store(Request $request): Response|RedirectResponse
    {
        $name = Text::name($request->post('anonymous_name'));
        $max = config('confession.name_max');

        if ($name === '') {
            return $this->page($name, self::BLANK);
        }

        if (Text::length($name) > $max) {
            return $this->page($name, "That's over {$max} characters. Shorten it a little and try again.");
        }

        $names = MyNames::from($request);
        $names->writeAs($name);

        return redirect('/write')->withCookie($names->cookie());
    }

    private function page(?string $name, ?string $error = null, bool $isOpen = true): Response
    {
        return response()->view('name', compact('name', 'error', 'isOpen'), $error === null ? 200 : 422);
    }
}
