@use('App\Confessions\Confessions')

{{-- What the link opens for someone who isn't logged in (SPEC.md, section 4). While Onin has
     the site switched off, people can still log in to read what they sent. --}}
<x-layout title="Log in">
    @if (session('logged_out'))
        <p class="centered mb-3 font-bold" role="status">You're logged out. If this isn't your phone, log out of Google too.</p>
    @endif

    <x-sheet class="centered">
        @if ($isOpen)
            <h1>Log in to message Onin</h1>
            <p class="mt-4">Here you can tell Onin something honest: a thank-you, a question, a secret, even something that hurt.</p>
            <p class="mt-3">When you send a message, Onin sees your Google name and email, and may contact you about it.</p>
        @else
            <h1>Log in to read what you sent</h1>
            <p class="mt-4 font-bold">{{ Confessions::CLOSED }}</p>
        @endif

        <x-google-button to="welcome" class="mt-6 tablet:text-center" />
    </x-sheet>

    <x-slot:footer>
        <div class="centered"><x-what-onin-can-see /></div>
    </x-slot>
</x-layout>
