<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Manila;
use App\Confessions\MyName;
use App\Confessions\MyNames;
use App\Confessions\Picture;
use App\Confessions\Text;
use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * The Write page, and sending (SPEC.md, section 4).
 *
 * The page's script sends in the background and gets JSON back. If the script
 * didn't load, the form is posted and the page comes back. Either way, the
 * sender keeps the text until it's saved.
 */
class WriteController extends Controller
{
    public const BLANK = 'Write something first.';

    public const NOT_SENT = 'Not sent. Your message is still here. Check your connection and try again.';

    public const BAD_PICTURE = "That picture can't be opened. Try a JPG or PNG.";

    public const NO_PICTURES = "Pictures can't be sent right now. Remove them and send just your words.";

    public function __construct(private readonly Confessions $confessions) {}

    public static function tooLong(): string
    {
        return "That's over ".number_format(config('confession.confession_max')).' characters. Shorten it a little and send again.';
    }

    public static function tooManyPictures(): string
    {
        $max = config('confession.pictures_max');

        return "You can add up to {$max} ".Str::plural('picture', $max).'.';
    }

    public function show(Request $request): Response|RedirectResponse
    {
        $mine = MyNames::from($request)->current();

        if ($mine === null) {
            return redirect('/name');
        }

        return self::page($mine->name, isOpen: $this->confessions->isOpen());
    }

    public function store(Request $request): JsonResponse|RedirectResponse|Response
    {
        // People can't see this field, so only a bot fills it in. Answer as if it
        // worked, and save nothing (SPEC.md, section 11).
        if ($request->filled('subject')) {
            return $this->sent($request, MyNames::from($request)->current(), now());
        }

        $confession = Text::confession($request->post('confession'));
        $submitKey = self::submitKey($request);

        if (Text::isBlank($confession)) {
            return $this->refuse($request, self::BLANK);
        }

        if (Text::length($confession) > config('confession.confession_max')) {
            return $this->refuse($request, self::tooLong());
        }

        $pictures = $this->picturesFrom($request);

        if (is_string($pictures)) {
            return $this->refuse($request, $pictures);
        }

        $isOpen = $this->confessions->isOpen();
        $hasRoom = $pictures === [] || $this->confessions->hasRoomForPictures();

        // If an earlier try got through before this changed, say so instead.
        if ((! $isOpen || ! $hasRoom) && ! $this->confessions->findSent($confession, $submitKey, $pictures)) {
            return $isOpen
                ? $this->refuse($request, self::NO_PICTURES)
                : $this->refuse($request, Confessions::CLOSED, 403, isOpen: false);
        }

        // Without the script, "Send to ONIN" and "Keep writing" are posts too.
        if ($request->post('step') !== 'send') {
            return self::pageFrom($request, isConfirming: $request->post('step') === 'review');
        }

        // The name comes from the page and not from the cookie, so what the page says
        // is what's saved, even if another tab has changed the name since.
        $names = MyNames::from($request);
        $name = Text::name($request->post('anonymous_name'));

        if ($name === '' || Text::length($name) > config('confession.name_max')) {
            return $request->expectsJson() ? $this->refuse($request, NameController::BLANK) : redirect('/name');
        }

        // The cookie with this name's code is gone, for example after "Hide from this
        // device" in another tab. Give the browser a new code before saving anything,
        // or the confession could end up under a code that nobody has.
        if (($mine = $names->named($name)) === null) {
            $names->writeAs($name);

            return $this->askAgain($request)->withCookie($names->cookie());
        }

        $saved = $this->confessions->save($mine, $confession, $submitKey, $pictures);

        // A retry gives back the row from the first try. If the sender changed names
        // in between, that row is under the old one.
        $sentAs = $names->withCodeHash($saved->code_hash) ?? $mine;
        $response = $this->sent($request, $sentAs, $saved->confessed_at);

        if ($sentAs !== $names->current()) {
            $names->putFirst($sentAs);
            $response->withCookie($names->cookie());
        }

        return $response;
    }

    /**
     * Whatever goes wrong while sending, the text goes back to the sender. The
     * error handler in bootstrap/app.php calls this, so it must not need the
     * database.
     */
    public static function notSent(Request $request, int $status): JsonResponse|Response
    {
        if ($request->expectsJson()) {
            // 419 means the page had expired. With a new token, the script can try again
            // straight away. For anything else it shows NOT_SENT.
            return response()->json(['again' => $status === 419, 'token' => csrf_token()], $status);
        }

        return self::pageFrom($request, self::NOT_SENT, $status, isConfirming: $request->post('step') !== 'edit');
    }

    /**
     * The pictures that came with the text, or the reason why they can't be used.
     *
     * @return list<Picture>|string
     */
    private function picturesFrom(Request $request): array|string
    {
        $files = Arr::flatten(Arr::wrap($request->file('pictures')));
        $max = config('confession.pictures_max');

        if (count($files) > $max) {
            return $max > 0 ? self::tooManyPictures() : self::NO_PICTURES;
        }

        $pictures = array_map(Picture::from(...), $files);

        return in_array(null, $pictures, true) ? self::BAD_PICTURE : $pictures;
    }

    /**
     * Remembers what the Sent page has to show, and sends the visitor there.
     */
    private function sent(Request $request, ?MyName $as, DateTimeInterface|string $at): JsonResponse|RedirectResponse
    {
        $request->session()->put('sent', [
            'code_hash' => $as?->code->hash(),
            'at' => Manila::time($at)->toIso8601String(),
        ]);

        return $request->expectsJson() ? response()->json(['saved' => true]) : redirect('/sent');
    }

    private function refuse(Request $request, string $message, int $status = 422, bool $isOpen = true): JsonResponse|Response
    {
        return $request->expectsJson()
            ? response()->json(['refused' => $message, 'isOpen' => $isOpen], $status)
            : self::pageFrom($request, $message, $status, $isOpen);
    }

    private function askAgain(Request $request): JsonResponse|Response
    {
        return $request->expectsJson()
            ? response()->json(['again' => true, 'token' => csrf_token()], 409)
            : self::pageFrom($request, isConfirming: true);
    }

    /**
     * The page again, with everything the sender had on it.
     */
    private static function pageFrom(
        Request $request,
        ?string $message = null,
        int $status = 200,
        bool $isOpen = true,
        bool $isConfirming = false,
    ): Response {
        return self::page(
            Text::name($request->post('anonymous_name')),
            Text::confession($request->post('confession')),
            self::submitKey($request),
            $message,
            $status,
            $isOpen,
            $isConfirming,
        );
    }

    private static function page(
        string $name,
        string $confession = '',
        ?string $submitKey = null,
        ?string $message = null,
        int $status = 200,
        bool $isOpen = true,
        bool $isConfirming = false,
    ): Response {
        return response()->view('write', [
            'name' => $name,
            'confession' => $confession,
            'submitKey' => $submitKey ?? (string) Str::uuid(),
            'message' => $message ?? ($isOpen ? null : Confessions::CLOSED),
            'isOpen' => $isOpen,
            'isConfirming' => $isConfirming,
        ], $status);
    }

    private static function submitKey(Request $request): string
    {
        $key = $request->post('submit_key');

        return Str::isUuid($key) ? $key : (string) Str::uuid();
    }
}
