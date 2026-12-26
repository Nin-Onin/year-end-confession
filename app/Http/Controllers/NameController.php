<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Sender;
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
        $sender = Sender::from($request);

        return $this->page($sender, $sender->name ?? $this->confessions->lastNameOf($sender));
    }

    public function store(Request $request): Response|RedirectResponse
    {
        $sender = Sender::from($request);
        $name = Text::name($request->post('preferred_name'));
        $max = config('confession.name_max');

        $error = match (true) {
            $name === '' => self::BLANK,
            Text::length($name) > $max => "That's over {$max} characters. Shorten it a little and try again.",
            default => null,
        };

        return $error === null
            ? redirect('/write')->withCookie($sender->called($name)->cookie())
            : $this->page($sender, $name, $error);
    }

    private function page(Sender $sender, ?string $name, ?string $error = null): Response
    {
        return response()->view('name', [
            'sender' => $sender,
            'name' => $name,
            'error' => $error,
            'isOpen' => $this->confessions->isOpen(),
        ], $error === null ? 200 : 422);
    }
}
