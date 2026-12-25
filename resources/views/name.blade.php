@use('App\Confessions\Confessions')

<x-layout title="Your anonymous name">
    <x-sheet class="centered">
        <form method="post" action="/name">
            @csrf

            <h1><label for="anonymous_name">Your anonymous name</label></h1>

            {{-- "autocomplete" is off so a phone never offers someone's real name, or the
                 last visitor's made-up one. --}}
            <input
                type="text"
                id="anonymous_name"
                name="anonymous_name"
                value="{{ $name }}"
                autocomplete="off"
                autocapitalize="words"
                spellcheck="false"
                aria-describedby="name-help name-error"
                class="box mt-4"
                @if ($error) aria-invalid="true" autofocus @endif
            >
            <p id="name-help" class="mt-2 text-soft">Make one up. Anything works.</p>
            <p id="name-error" class="error" role="alert">{{ $error }}</p>

            <div class="mt-5 text-center">
                @if ($isOpen)
                    <button type="submit" class="button button-main phone:w-full">Continue</button>
                @else
                    <p class="font-bold">{{ Confessions::CLOSED }}</p>
                @endif
            </div>
        </form>
    </x-sheet>

    <x-slot:footer>
        <div class="centered"><x-what-onin-can-see /></div>
    </x-slot>
</x-layout>
