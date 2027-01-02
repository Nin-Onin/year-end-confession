<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Manila;
use App\Confessions\MyNames;
use App\Confessions\Quotes;
use App\Confessions\Text;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    public function __construct(private readonly Confessions $confessions) {}

    public static function tooLong(): string
    {
        return "That's over ".number_format(config('confession.confession_max')).' characters. Shorten it a little and send again.';
    }

    public function show(Request $request): Response|RedirectResponse
    {
        $mine = MyNames::from($request)->current();

        return $mine === null ? redirect('/name') : self::page($mine->name, isOpen: $this->confessions->isOpen());
    }

    public function store(Request $request): JsonResponse|RedirectResponse|Response
    {
        $confession = Text::confession($request->post('confession'));
        $submitKey = self::submitKey($request);

        if (Text::isBlank($confession)) {
            return $this->refuse($request, self::BLANK);
        }

        if (Text::length($confession) > config('confession.confession_max')) {
            return $this->refuse($request, self::tooLong());
        }

        // If an earlier try got through before Onin turned this off, say so.
        if (! $this->confessions->isOpen() && ! $this->confessions->findSent($confession, $submitKey)) {
            return $this->refuse($request, Confessions::CLOSED, 403, isOpen: false);
        }

        // Without the script, "Send to ONIN" and "Keep writing" are posts too.
        if ($request->post('step') !== 'send') {
            return self::pageFrom($request, isReview: $request->post('step') === 'review');
        }

        // The name comes from the page and not from the cookie, so what the page says is
        // what's saved, even if another tab has changed the name since.
        $name = Text::name($request->post('preferred_name'));

        if ($name === '' || Text::length($name) > config('confession.name_max')) {
            return $this->refuse($request, NameController::BLANK);
        }

        $names = MyNames::from($request);
        $saved = $this->confessions->save($names->writeAs($name), $confession, $submitKey);

        // What the Sent page has to show. A retry gives back the row from the first try, so
        // the name can be an older one. The text itself is too long for the session's cookie.
        $request->session()->put('sent', [
            'id' => $saved->id,
            'name' => $saved->preferred_name,
            'at' => Manila::time($saved->confessed_at)->toIso8601String(),
        ]);
        // Only for the next page, so its animation plays once.
        $request->session()->flash('just_sent', true);

        $answer = $request->expectsJson()
            ? response()->json(['saved' => true, 'quote' => Quotes::for($saved->id)])
            : redirect('/sent');

        // The name is new here if the browser has thrown its cookies away since Name.
        return $answer->withCookie($names->cookie());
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

        return self::pageFrom($request, self::NOT_SENT, $status, isReview: $request->post('step') !== 'edit');
    }

    private function refuse(Request $request, string $message, int $status = 422, bool $isOpen = true): JsonResponse|Response
    {
        return $request->expectsJson()
            ? response()->json(['refused' => $message, 'isOpen' => $isOpen], $status)
            : self::pageFrom($request, $message, $status, $isOpen);
    }

    /**
     * The page again, with everything the sender had on it.
     */
    private static function pageFrom(
        Request $request,
        ?string $message = null,
        int $status = 200,
        bool $isOpen = true,
        bool $isReview = false,
    ): Response {
        return self::page(
            Text::name($request->post('preferred_name')),
            Text::confession($request->post('confession')),
            self::submitKey($request),
            $message,
            $status,
            $isOpen,
            $isReview,
        );
    }

    /**
     * @param  bool  $isReview  Whether the last question is under the text, with its two buttons.
     */
    private static function page(
        string $name,
        string $confession = '',
        ?string $submitKey = null,
        ?string $message = null,
        int $status = 200,
        bool $isOpen = true,
        bool $isReview = false,
    ): Response {
        return response()->view('write', [
            'name' => $name,
            'confession' => $confession,
            'submitKey' => $submitKey ?? (string) Str::uuid(),
            'message' => $message ?? ($isOpen ? null : Confessions::CLOSED),
            'isOpen' => $isOpen,
            'isReview' => $isReview,
        ], $status);
    }

    private static function submitKey(Request $request): string
    {
        $key = $request->post('submit_key');

        return Str::isUuid($key) ? $key : (string) Str::uuid();
    }
}
