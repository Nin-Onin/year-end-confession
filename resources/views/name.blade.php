@use('App\Confessions\Confessions')

<x-layout title="What should Onin call you?" has-footer>
    <x-back />

    <div class="sides" data-name>
        <div>
            <h1><label for="preferred_name">What should Onin call you?</label></h1>
            <p id="name-help" class="mt-5 max-w-[34rem]">Your preferred name. Anything works. Onin also sees your Google name and email.</p>
        </div>

        <form method="post" action="/name">
            @csrf

            {{-- "Confession" comes on the next page. Here, people would try to write in it. --}}
            <x-slip from-label="Your preferred name" open="from" :confession="false" is-form>
                {{-- "autocomplete" is off so a shared phone never offers the last visitor's name. --}}
                <x-slot:from>
                    <input
                        type="text"
                        id="preferred_name"
                        name="preferred_name"
                        value="{{ $name }}"
                        autocomplete="off"
                        autocapitalize="words"
                        spellcheck="false"
                        aria-describedby="name-help name-error"
                        @if ($error) aria-invalid="true" autofocus @endif
                    >
                </x-slot>

                <x-slot:with-from>
                    <p id="name-error" class="error" role="alert">{{ $error }}</p>
                </x-slot>

                @if ($isOpen)
                    <button type="submit" class="button button-main">Continue to write your confession</button>
                @else
                    <p class="slip-note">{{ Confessions::CLOSED }}</p>
                @endif
            </x-slip>
        </form>
    </div>
</x-layout>
