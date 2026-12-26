@use('App\Confessions\Confessions')

<x-layout title="What should Onin call you?" has-footer>
    <div class="sides" data-name>
        <div>
            <h1><label for="preferred_name">What should Onin call you?</label></h1>
            <p id="name-help" class="mt-5 max-w-[34rem]">Your preferred name. Anything works. Onin also sees your Google name and email.</p>
            <x-account :email="$sender->email" class="mt-3" />
        </div>

        <form method="post" action="/name">
            @csrf

            <x-slip open="from" is-form>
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
                    <button type="submit" class="button button-main">Continue</button>
                @else
                    <p class="slip-note">{{ Confessions::CLOSED }}</p>
                @endif
            </x-slip>
        </form>
    </div>
</x-layout>
