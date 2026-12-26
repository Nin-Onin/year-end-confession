@use('App\Confessions\Confessions')

<x-layout title="My confessions">
    <div class="sides">
        <div>
            <h1>My confessions</h1>

            @if ($sender === null)
                <p class="mt-5">Log in to read what you sent.</p>
                <x-google-button to="mine" class="mt-6" />
            @else
                <x-account :email="$sender->email" class="mt-3" />

                @if ($copies->isEmpty())
                    <p class="mt-5">Nothing sent with this account yet.</p>

                    @if ($isOpen)
                        <x-go to="/name" class="button-main mt-6 phone:w-full">Message to Onin</x-go>
                    @else
                        <p class="mt-5 font-bold">{{ Confessions::CLOSED }}</p>
                    @endif
                @endif
            @endif
        </div>

        @if ($copies->isEmpty())
            {{-- The slip that waits for the first message. --}}
            <x-slip aria-hidden="true">
                <x-your-copy />
            </x-slip>
        @else
            <div class="copies">
                @foreach ($copies as $copy)
                    <x-slip :from="$copy->first()->preferred_name" :messages="$copy" is-copy />
                @endforeach
            </div>
        @endif
    </div>
</x-layout>
