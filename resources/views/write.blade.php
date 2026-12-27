@use('App\Confessions\Manila')
@use('App\Http\Controllers\WriteController')

<x-layout title="Write">
    {{-- Everything here works as an ordinary form post, in case the script doesn't
         load. "#send" then brings the browser back down to the buttons. --}}
    <form
        method="post"
        action="/write#send"
        class="sides"
        data-write
        data-max="{{ config('confession.confession_max') }}"
        data-blank="{{ WriteController::BLANK }}"
        data-too-long="{{ WriteController::tooLong() }}"
        data-not-sent="{{ WriteController::NOT_SENT }}"
    >
        @csrf
        <input type="hidden" name="account" value="{{ $email }}" autocomplete="off">
        <input type="hidden" name="preferred_name" value="{{ $name }}" autocomplete="off">
        <input type="hidden" name="submit_key" value="{{ $submitKey }}" autocomplete="off">

        <div>
            <h1 id="question" class="long-heading"><label for="confession">{{ Manila::writeHeading() }}</label></h1>
            <p id="confession-help" class="mt-3 max-w-[34rem] desktop:mt-5">Make it an honest confession. Onin can't reply here, but may contact you at <span class="address"><bdi>{{ Str::before($email, '@') }}@<wbr>{{ Str::after($email, '@') }}</bdi>.</span></p>

            {{-- These only change the hint in the empty box, so the script shows them. --}}
            <div class="starters cells mt-4 desktop:mt-8" role="group" aria-labelledby="question" data-starters hidden>
                <button type="button" class="button" aria-pressed="false" data-hint="I've been thinking about…">Thought</button>
                <button type="button" class="button" aria-pressed="false" data-hint="I've always wanted to ask you…">Question</button>
                <button type="button" class="button" aria-pressed="false" data-hint="If you ask me, I think…">Opinion</button>
                <button type="button" class="button" aria-pressed="false" data-hint="I've always admired how you…">Admiration</button>
                <button type="button" class="button" aria-pressed="false" data-hint="It bothered me when you…">Displeasure</button>
                <button type="button" class="button" aria-pressed="false" data-hint="I think you could be better at…">Criticism</button>
            </div>
        </div>

        <x-slip :from="$name" from-label="Your preferred name" open="confession" is-form>
            <x-slot:with-from>
                <a href="/name" class="tap">Change name</a>
            </x-slot>

            {{-- No "maxlength": it counts an emoji as two and cuts off long text without
                 saying so. Browsers drop the first line break after the tag, so the one
                 here keeps them from dropping the sender's own. --}}
            <x-slot:confession>
                <textarea id="confession" name="confession" rows="6" aria-describedby="confession-help message">
{{ $confession }}</textarea>
            </x-slot>

            {{-- The end of the slip. The last row is the one to tap next. --}}
            <div id="send" class="slip-end">
                <p class="slip-count" data-counter aria-hidden="true" hidden></p>
                <p data-counter-spoken class="sr-only" role="status"></p>
                <p id="message" class="error" role="alert" data-message>{{ $message }}</p>

                @if ($isOpen)
                    <div data-step="write" @if ($step !== 'write') hidden @endif>
                        <button type="submit" name="step" value="review" class="button button-main">Send to ONIN</button>
                    </div>

                    <div data-step="confirm" @if ($step !== 'confirm') hidden @endif>
                        <p tabindex="-1" class="slip-note">Send this? You can't edit or delete it after.</p>
                        <div class="cells">
                            <button type="submit" name="step" value="edit" class="button">Keep writing</button>
                            <button type="submit" name="step" value="send" class="button button-main"><span aria-live="polite">Yes, send it</span></button>
                        </div>
                    </div>

                    {{-- The login opens in a new tab, so this one keeps the text. The script
                         keeps it as a draft and lets the login use this tab. --}}
                    <div data-step="login" @if ($step !== 'login') hidden @endif>
                        <div class="slip-note flex flex-wrap gap-3">
                            <x-google-button to="write" new-tab class="phone:w-full" />
                            <button type="submit" name="step" value="review" class="button button-second phone:w-full">Send to ONIN</button>
                        </div>
                    </div>
                @endif
            </div>
        </x-slip>
    </form>

    <x-new-year />
</x-layout>
