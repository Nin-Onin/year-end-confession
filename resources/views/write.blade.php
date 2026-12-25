@use('App\Confessions\Manila')
@use('App\Confessions\Picture')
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
        <input type="hidden" name="anonymous_name" value="{{ $name }}" autocomplete="off">
        <input type="hidden" name="submit_key" value="{{ $submitKey }}" autocomplete="off">

        {{-- For bots, which fill in every field they find. "hidden" keeps it from people,
             screen readers and autofill, even if the stylesheet doesn't load. --}}
        <div hidden>
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" tabindex="-1" autocomplete="off">
        </div>

        <p class="mb-1 flex flex-wrap items-center gap-x-4">
            <span class="min-w-0">Writing as <b><bdi>{{ $name }}</bdi></b></span>
            <a href="/name" class="tap">Change name</a>
        </p>

        <x-sheet>
            <h1 id="question"><label for="confession">{{ Manila::writeHeading() }}</label></h1>
            <p id="confession-help" class="mt-2 text-soft">Make it an honest confession. Onin can't reply here.</p>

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

            {{-- The script makes pictures small enough to send, so it also shows this part. --}}
            @if ($isOpen && config('confession.pictures_max') > 0)
                <div
                    class="mt-5"
                    data-pictures
                    data-max="{{ config('confession.pictures_max') }}"
                    data-max-pixels="{{ Picture::MAX_PIXELS }}"
                    data-too-many="{{ WriteController::tooManyPictures() }}"
                    data-bad="{{ WriteController::BAD_PICTURE }}"
                    hidden
                >
                    <ul class="mb-4 flex flex-wrap gap-4" data-picture-list></ul>
                    <template>
                        <li>
                            <img alt="" class="mb-2 block h-auto max-h-28 w-auto max-w-full">
                            <button type="button" class="button">Remove</button>
                        </li>
                    </template>

                    <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden>
                    <button type="button" class="button" data-add><span aria-live="polite">Add pictures</span></button>
                    <p class="error" role="alert"></p>
                </div>
            @endif

            <x-slot:foot>
                <div id="send" class="foot text-center">
                    <p id="message" class="error" role="alert" data-message>{{ $message }}</p>

                    @if ($isOpen)
                        <div data-step="write" @if ($isConfirming) hidden @endif>
                            <button type="submit" name="step" value="review" class="button button-main phone:w-full">Send to ONIN</button>
                        </div>

                        <div data-step="confirm" @if (! $isConfirming) hidden @endif>
                            <p tabindex="-1" class="font-bold">Send this? You can't edit or delete it after.</p>
                            <div class="mt-3 flex flex-wrap justify-center gap-3">
                                <button type="submit" name="step" value="edit" class="button phone:flex-1 phone:px-2">Keep writing</button>
                                <button type="submit" name="step" value="send" class="button button-main phone:flex-1 phone:px-2"><span aria-live="polite">Yes, send it</span></button>
                            </div>
                        </div>
                    @endif
                </div>
            </x-slot>
        </x-sheet>
    </form>
</x-layout>
