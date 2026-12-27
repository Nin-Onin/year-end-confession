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
    @else
        <div class="sides">
            <div>
                @if ($sender === null)
                    <p>Log in to read what you sent.</p>
                    <x-google-button to="mine" class="mt-6" />
                @else
                    <p>Nothing sent with this account yet.</p>

                    @if ($isOpen)
                        <x-go to="/name" class="button-main mt-6 phone:w-full">Message to Onin</x-go>
                    @else
                        <p class="mt-5 font-bold">{{ Confessions::CLOSED }}</p>
                    @endif
                @endif
            </div>

            {{-- The slip that waits for the first message. --}}
            <x-slip aria-hidden="true">
                <x-your-copy />
            </x-slip>
        </div>
    @endif
</x-layout>
