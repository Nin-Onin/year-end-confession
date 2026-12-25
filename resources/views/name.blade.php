@use('App\Confessions\Confessions')

<x-layout title="Your anonymous name">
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
            @if ($error) aria-invalid="true" autofocus @endif
        >
        <p id="name-help">Make one up. Anything works.</p>
        <p id="name-error" class="error" role="alert">{{ $error }}</p>

        @if ($isOpen)
            <button type="submit">Continue</button>
        @else
            <p>{{ Confessions::CLOSED }}</p>
        @endif
    </form>

    <x-slot:footer>
        <x-what-onin-can-see />
    </x-slot>
</x-layout>
