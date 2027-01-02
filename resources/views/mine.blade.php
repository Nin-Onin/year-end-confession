@use('App\Confessions\Confessions')

<x-layout title="My confessions">
    <div class="mine-top">
        <h1>My confessions</h1>
        <x-back />
    </div>

    @if ($copies->isNotEmpty())
        <div class="copies">
            @foreach ($copies as $copy)
                <x-slip :from="$copy->first()->preferred_name" :messages="$copy" is-copy />
            @endforeach
        </div>

        {{-- For people who share a phone. --}}
        <details class="hide">
            <summary class="tap">Hide from this device</summary>

            <p>They'll be gone from this browser for good. I'll still have them.</p>

            <form method="post" action="/mine/hide" data-leave>
                @csrf
                <button type="submit" class="button button-ink">Yes, hide them</button>
            </form>
        </details>
    @else
        <div class="sides">
            <div>
                <p>Nothing sent from this browser yet.</p>

                @if ($isOpen)
                    <x-go to="/name" class="button-main mt-6 phone:w-full">Message to Onin</x-go>
                @else
                    <p class="mt-5 font-bold">{{ Confessions::CLOSED }}</p>
                @endif
            </div>

            {{-- The slip that waits for the first message. --}}
            <x-slip aria-hidden="true">
                <x-your-copy />
            </x-slip>
        </div>
    @endif
</x-layout>
