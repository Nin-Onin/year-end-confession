@use('App\Confessions\Confessions')

<x-layout title="What should Onin call you?">
    <x-account :email="$sender->email" class="centered mb-1" />

    <x-sheet class="centered">
        <form method="post" action="/name">
            @csrf

            <h1><label for="preferred_name">What should Onin call you?</label></h1>

            {{-- "autocomplete" is off so a shared phone never offers the last visitor's name. --}}
            <input
                type="text"
                id="preferred_name"
                name="preferred_name"
                value="{{ $name }}"
                autocomplete="off"
                autocapitalize="words"
                spellcheck="false"
                aria-describedby="name-help name-error"
                class="box mt-4"
                @if ($error) aria-invalid="true" autofocus @endif
            >
            <p id="name-help" class="mt-2 text-soft">Your preferred name. Anything works. Onin also sees your Google name and email.</p>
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
