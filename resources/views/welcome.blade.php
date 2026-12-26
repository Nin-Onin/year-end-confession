@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout>
    <div class="welcome desktop:pt-8">
        <div>
            {{-- As wide as "Before 2026 ends," so it breaks there. --}}
            <h1 class="max-w-[7.6em] text-wrap">{{ Manila::welcomeHeading() }}</h1>

            <p class="mt-5 max-w-[34rem]">A thank-you, a question, a secret, even something that hurt. You pick the name Onin calls you. Onin also sees your Google name and email, and may contact you about your message.</p>

            @if (session('logged_out'))
                <p class="mt-5 font-bold" role="status">You're logged out. If this isn't your phone, log out of Google too.</p>
            @endif

            @if (! $isOpen)
                <p class="mt-7 font-bold">{{ Confessions::CLOSED }}</p>
            @elseif ($sender === null)
                <x-google-button to="name" class="mt-7" />
            @else
                <x-go to="/name" class="button-main mt-7 phone:w-full">Message Onin</x-go>
            @endif

            @if ($sender !== null)
                <x-account :email="$sender->email" class="mt-3" />
            @endif

            <p class="mt-3 tablet:hidden"><a href="/mine" class="tap">My confessions</a></p>
        </div>

        <x-how-to />
    </div>

    <x-slot:footer>
        <x-what-onin-can-see />
    </x-slot>
</x-layout>
