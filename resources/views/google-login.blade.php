@use('App\Confessions\Confessions')

{{-- What the link opens for someone who isn't logged in (SPEC.md, section 4). While Onin has
     the site switched off, people can still log in to read what they sent. --}}
<x-layout title="Log in" has-footer>
    <div class="sides">
        <div>
            @if ($isOpen)
                <h1 class="first-heading">Log In & SayIt to Onin</h1>
                <p class="mt-5 max-w-[34rem]">Here, you can let them out anonymously. No awkward moment, no argument, no reply. Be gentle or be brutally honest. Just be real.</p>
                <p class="mt-3 max-w-[34rem]">Logging in only opens the door. Your confession isn't linked to your Google account. All I see is the name you choose, the words you write, and the date you sent them. I can't reply or change a single letter. All I can do is read it and take it to heart.</p>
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
