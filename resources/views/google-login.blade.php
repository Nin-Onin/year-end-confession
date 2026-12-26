@use('App\Confessions\Confessions')

{{-- What the link opens for someone who isn't logged in (SPEC.md, section 4). While Onin has
     the site switched off, people can still log in to read what they sent. --}}
<x-layout title="Log in" has-footer>
    @if (session('logged_out'))
        <p class="mb-6 font-bold" role="status">You're logged out. If this isn't your phone, log out of Google too.</p>
    @endif

    <div class="sides">
        <div>
            @if ($isOpen)
                <h1 class="first-heading">Log in to message Onin</h1>
                <p class="mt-5 max-w-[34rem]">Here you can tell Onin something honest: a thank-you, a question, a secret, even something that hurt.</p>
                <p class="mt-3 max-w-[34rem]">When you send a message, Onin sees your Google name and email, and may contact you about it.</p>
            @else
                <h1 class="first-heading">Log in to read what you sent</h1>
                <p class="mt-5 font-bold">{{ Confessions::CLOSED }}</p>
            @endif

            <x-google-button to="welcome" class="mt-7" />
        </div>

        {{-- The slip that waits after the login. --}}
        <x-slip aria-hidden="true">
            <x-your-copy />
        </x-slip>
    </div>
</x-layout>
