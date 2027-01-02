@use('App\Confessions\Confessions')

<x-layout title="You said it" light="feet">
    <div class="leaves">
        <div class="leaf">
            <div class="panel">
                <h1>You said it.</h1>

                <p class="lead">That might not have been easy. It's under my door now, and a little less heavy on your side.</p>

                {{-- The same one that slid back after sending. --}}
                <x-note class="mt-9" is-yellow is-taped>
                    <p>This slid back for you:</p>
                    <blockquote class="quote">{{ $quote }}</blockquote>
                </x-note>

                <p class="mt-4">Screenshot it for the days you doubt it.</p>

                <div class="buttons">
                    @if ($isOpen)
                        <x-go to="/write" class="button-main">Knock again</x-go>
                    @else
                        <p class="shut">{{ Confessions::CLOSED }}</p>
                    @endif
                    <x-go to="/mine">My confessions</x-go>
                </div>
            </div>
        </div>

        <div class="leaf">
            <section class="panel">
                <h2>What happens next</h2>

                <ol class="steps" role="list">
                    <li>I find it on my floor.</li>
                    <li>I read it. Probably twice.</li>
                    <li>I wonder who you are. Forever.</li>
                </ol>

                <p class="mt-4">I can't write back, because I won't know where to send it.</p>
            </section>

            <section class="panel">
                {{-- While the database is down, the text can't be read, and only the name and the time
                     are on the note. --}}
                @if ($confession !== null)
                    <h2>What you said</h2>
                @endif
                <x-note is-taped :text="$confession" :name="$name" :at="$sentAt" />
            </section>
        </div>
    </div>
</x-layout>
