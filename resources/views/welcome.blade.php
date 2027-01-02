@use('App\Confessions\Confessions')

<x-layout :light="$isOpen">
    <div class="leaves">
        <div class="leaf">
            <div class="panel">
                {{-- He taped over the peephole. --}}
                <h1 class="knock-knock"><span>Kn<span class="peephole">o</span>ck,</span> <span>knock.</span></h1>

                <p class="lead">That message you keep typing and deleting? Slip it under my door. I taped over the peephole. I'll read every word and have no idea it's you.</p>

                @if ($isOpen)
                    <form method="post" action="/name" class="ask">
                        @csrf

                        <x-note is-taped>
                            <label for="preferred_name">Who's there?</label>
                            <p id="name-help">Make one up. Your real name can wait outside.</p>
                            {{-- "autocomplete" is off so a shared phone never offers the last visitor's name. --}}
                            <input
                                type="text"
                                id="preferred_name"
                                name="preferred_name"
                                value="{{ $name }}"
                                placeholder="Definitely Not Me"
                                autocomplete="off"
                                autocapitalize="words"
                                spellcheck="false"
                                aria-describedby="name-help name-error"
                                @if ($error) aria-invalid="true" autofocus @endif
                            >
                            <p id="name-error" class="error" role="alert">{{ $error }}</p>
                        </x-note>

                        <button type="submit" class="button button-main">That's me. Sort of.</button>
                    </form>
                @else
                    <p class="shut">{{ Confessions::CLOSED }}</p>
                @endif

                <p class="mt-3 tablet:hidden"><a href="/mine" class="tap">My confessions</a></p>
            </div>
        </div>

        <div class="leaf">
            <section class="panel">
                <h2>One fake name. One true thing.</h2>

                <ol class="steps" role="list">
                    <li><b>Make up a name.</b> Silly is good. Mysterious is better. Want me to guess? Use our callsign.</li>
                    <li><b>Say the thing.</b> The thank you, the sorry, the crush, the "that hurt".</li>
                    <li><b>Slip it under.</b> I read it, probably twice. A little note for your 2027 slides back.</li>
                </ol>
            </section>

            <section class="panel">
                <h2>It can be this small.</h2>

                <x-note class="is-crooked" is-taped text="It was me. I ate your baon in third year. I'm sorry. It was really good." name="Definitely Not Your Seatmate" />

                <p class="mt-5">I made that one up. Yours stays between us.</p>
            </section>
        </div>
    </div>

    @if ($isOpen)
        {{-- What the third step looks like, on the floor at the end of the page. --}}
        <x-slot:scene>
            <div class="scene" data-scene>
                <div class="scene-feet" aria-hidden="true"><span></span><span></span></div>
                <div class="scene-floor">
                    <div class="note scene-yours" aria-hidden="true"><span></span><span></span><span></span></div>
                    <a href="#preferred_name" class="note is-yellow scene-note">Your turn.</a>
                </div>
            </div>
        </x-slot>
    @endif
</x-layout>
