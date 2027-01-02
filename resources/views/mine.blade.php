@use('App\Confessions\Confessions')

<x-layout title="My confessions" :light="$isOpen">
    @if ($sent->isNotEmpty())
        <div class="leaf">
            <div class="panel">
                <div class="heading">
                    <h1>My confessions</h1>
                    <x-back />
                </div>

                <p class="lead">Everything you slipped under my door from this browser. There's no account, so nobody can open them anywhere else.</p>

                <ul class="notes" role="list">
                    @foreach ($sent as $one)
                        <li><x-note is-taped :text="$one->confession" :name="$one->preferred_name" :at="$one->confessed_at" /></li>
                    @endforeach
                </ul>

                <details class="hide">
                    <summary class="tap">Sharing this phone? Hide these.</summary>

                    <p>They'll be gone from this browser for good. I'll still have them.</p>

                    <form method="post" action="/mine/hide" data-leave>
                        @csrf
                        <button type="submit" class="button">Yes, hide them</button>
                    </form>
                </details>
            </div>
        </div>
    @else
        <div class="leaves">
            <div class="leaf">
                <div class="panel">
                    <div class="heading">
                        <h1>My confessions</h1>
                        <x-back />
                    </div>

                    <p class="lead">Nothing here yet. Your secrets are still yours.</p>
                    <p class="mt-4">Sent one before? It only opens in the browser you used.</p>

                    @if ($isOpen)
                        <x-go to="/" class="button-main mt-7">Knock on my door</x-go>
                    @else
                        <p class="shut">{{ Confessions::CLOSED }}</p>
                    @endif
                </div>
            </div>

            <x-plain-leaf />
        </div>
    @endif
</x-layout>
