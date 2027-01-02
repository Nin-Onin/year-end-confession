@use('App\Http\Controllers\WriteController')

<x-layout title="Write" :light="$isOpen">
    {{-- Everything here works as an ordinary form post, in case the script doesn't
         load. "#send" then brings the browser back down to the buttons. --}}
    <form
        method="post"
        action="/write#send"
        class="leaves"
        data-write
        data-max="{{ config('confession.confession_max') }}"
        data-blank="{{ WriteController::BLANK }}"
        data-too-long="{{ WriteController::tooLong() }}"
        data-not-sent="{{ WriteController::NOT_SENT }}"
    >
        @csrf
        <input type="hidden" name="preferred_name" value="{{ $name }}" autocomplete="off">
        <input type="hidden" name="submit_key" value="{{ $submitKey }}" autocomplete="off">

        <div class="leaf">
            <div class="panel">
                <h1 class="who"><bdi>{{ $name }}</bdi> who?</h1>

                <p id="confession-help" class="lead">Don't answer that. Tell me the thing you've been holding in.</p>

                {{-- These only change the hint in the empty box, so the script shows them. --}}
                <div class="starters" role="group" aria-labelledby="stuck" data-starters hidden>
                    <p id="stuck">Stuck? Tap one for a first line.</p>
                    <div class="cells">
                        <button type="button" class="button" aria-pressed="false" data-hint="You probably forgot this, but I never did…">Thank you</button>
                        <button type="button" class="button" aria-pressed="false" data-hint="I should have said this a long time ago…">Sorry</button>
                        <button type="button" class="button" aria-pressed="false" data-hint="I've always wanted to ask you…">Question</button>
                        <button type="button" class="button" aria-pressed="false" data-hint="Nobody knows this, but…">Secret</button>
                        <button type="button" class="button" aria-pressed="false" data-hint="Okay. Don't laugh. I like…">Crush</button>
                        <button type="button" class="button" aria-pressed="false" data-hint="You may not know it, but it hurt when you…">That hurt</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="leaf">
            <div class="panel">
                <x-note is-taped>
                    <label for="confession">Say it here</label>
                    {{-- No "maxlength": it counts an emoji as two and cuts off long text without
                         saying so. Browsers drop the first line break after the tag, so the one
                         here keeps them from dropping the sender's own. --}}
                    <textarea id="confession" name="confession" rows="6" class="writing" placeholder="Take your time. I can't interrupt from behind a door." aria-describedby="confession-help message">
{{ $confession }}</textarea>
                    <p class="signature"><bdi>{{ $name }}</bdi> <a href="/name" class="tap">Change name</a></p>
                </x-note>

                <div id="send" class="send">
                    <p class="count" data-counter aria-hidden="true" hidden></p>
                    <p data-counter-spoken class="sr-only" role="status"></p>
                    <p id="message" class="error" role="alert" data-message>{{ $message }}</p>

                    @if ($isOpen)
                        <div data-step="write" @if ($isReview) hidden @endif>
                            <button type="submit" name="step" value="review" class="button button-main">Slip it under the door</button>
                        </div>

                        <div data-step="confirm" @unless ($isReview) hidden @endunless>
                            <p tabindex="-1">Once it's under, you can't pull it back. No edits, no take-backs.</p>
                            <div class="cells">
                                <button type="submit" name="step" value="edit" class="button">Not yet</button>
                                <button type="submit" name="step" value="send" class="button button-main"><span aria-live="polite">Let it go</span></button>
                            </div>
                        </div>
                    @endif
                </div>

                <p class="psst">Psst. Everyone here gets the same handwriting, so yours can't give you away. Only your stories can.</p>
            </div>
        </div>
    </form>

    <x-answer />
</x-layout>
