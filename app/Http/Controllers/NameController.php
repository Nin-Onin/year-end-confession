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
        return $this->page(MyNames::from($request)->current()?->name, $confessions->isOpen());
    }

    public function store(Request $request, Confessions $confessions): Response|RedirectResponse
    {
        $name = Text::name($request->post('anonymous_name'));
        $max = config('confession.name_max');

        $error = match (true) {
            $name === '' => self::BLANK,
            Text::length($name) > $max => "That's over {$max} characters. Shorten it a little and try again.",
            default => null,
        };

        if ($error !== null) {
            return $this->page($name, $confessions->isOpen(), $error);
        }

        $names = MyNames::from($request);
        $names->writeAs($name);

        return redirect('/write')->withCookie($names->cookie());
    }

    private function page(?string $name, bool $isOpen, ?string $error = null): Response
    {
        return response()->view('name', compact('name', 'isOpen', 'error'), $error === null ? 200 : 422);
    }
}
