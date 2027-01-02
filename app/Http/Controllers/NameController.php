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

    public function __construct(private readonly Confessions $confessions) {}

    public function show(Request $request): Response
    {
        return $this->page(MyNames::from($request)->current()?->name);
    }

    public function store(Request $request): Response|RedirectResponse
    {
        $name = Text::name($request->post('preferred_name'));
        $max = config('confession.name_max');

        $error = match (true) {
            $name === '' => self::BLANK,
            Text::length($name) > $max => "That's over {$max} characters. Shorten it a little and try again.",
            default => null,
        };

        if ($error !== null) {
            return $this->page($name, $error);
        }

        $names = MyNames::from($request);
        $names->writeAs($name);

        return redirect('/write')->withCookie($names->cookie());
    }

    private function page(?string $name, ?string $error = null): Response
    {
        return response()->view('name', [
            'name' => $name,
            'error' => $error,
            'isOpen' => $this->confessions->isOpen(),
        ], $error === null ? 200 : 422);
    }
}
