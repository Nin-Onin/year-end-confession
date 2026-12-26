@use('App\Confessions\Manila')
@use('App\Http\Controllers\WriteController')

<x-layout title="Write">
    {{-- Everything here works as an ordinary form post, in case the script doesn't
         load. "#send" then brings the browser back down to the buttons. --}}
    <form
        method="post"
        action="/write#send"
        class="centered"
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

        <p class="mb-1 flex flex-wrap items-center gap-x-4">
            <span class="min-w-0">Writing as <b><bdi>{{ $name }}</bdi></b></span>
            <a href="/name" class="tap">Change name</a>
        </p>

        <x-sheet>
            <h1 id="question"><label for="confession">{{ Manila::writeHeading() }}</label></h1>
            <p id="confession-help" class="mt-2 text-soft">Make it an honest confession. Onin can't reply here, but may contact you at <bdi>{{ $email }}</bdi>.</p>

            {{-- These only change the hint in the empty box, so the script shows them. --}}
            <div class="starters mt-4" role="group" aria-labelledby="question" data-starters hidden>
                <button type="button" class="button" aria-pressed="false" data-hint="I've been thinking about…">Thought</button>
                <button type="button" class="button" aria-pressed="false" data-hint="I've always wanted to ask you…">Question</button>
                <button type="button" class="button" aria-pressed="false" data-hint="If you ask me, I think…">Opinion</button>
                <button type="button" class="button" aria-pressed="false" data-hint="I've always admired how you…">Admiration</button>
                <button type="button" class="button" aria-pressed="false" data-hint="It bothered me when you…">Displeasure</button>
                <button type="button" class="button" aria-pressed="false" data-hint="I think you could be better at…">Criticism</button>
            </div>

            {{-- No "maxlength": it counts an emoji as two and cuts off long text without
                 saying so. Browsers drop the first line break after the tag, so the one
                 here keeps them from dropping the sender's own. --}}
            <textarea id="confession" name="confession" rows="6" class="ruled mt-4" aria-describedby="confession-help message">
{{ $confession }}</textarea>

            <p class="mt-2 text-right text-soft" data-counter aria-hidden="true" hidden></p>
            <p data-counter-spoken class="sr-only" role="status"></p>

            <x-slot:foot>
                <div id="send" class="foot text-center">
                    <p id="message" class="error" role="alert" data-message>{{ $message }}</p>

                    @if ($isOpen)
                        <div data-step="write" @if ($step !== 'write') hidden @endif>
                            <button type="submit" name="step" value="review" class="button button-main phone:w-full">Send to ONIN</button>
                        </div>

                        <div data-step="confirm" @if ($step !== 'confirm') hidden @endif>
                            <p tabindex="-1" class="font-bold">Send this? Onin will see your Google name and email. You can't edit or delete it after.</p>
                            <div class="mt-3 flex flex-wrap justify-center gap-3">
                                <button type="submit" name="step" value="edit" class="button phone:flex-1 phone:px-2">Keep writing</button>
                                <button type="submit" name="step" value="send" class="button button-main phone:flex-1 phone:px-2"><span aria-live="polite">Yes, send it</span></button>
                            </div>
                        </div>

                        {{-- The login opens in a new tab, so this one keeps the text. The script
                             keeps it as a draft and lets the login use this tab. --}}
                        <div data-step="login" @if ($step !== 'login') hidden @endif>
                            <x-google-button to="write" new-tab />
                            <button type="submit" name="step" value="review" class="button mt-3 phone:w-full">Send to ONIN</button>
                        </div>
                    @endif
                </div>
            </x-slot>
        </x-sheet>
    </form>
</x-layout>
