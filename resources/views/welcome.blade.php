@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout>
    <div class="welcome desktop:pt-8">
        <div>
            {{-- As wide as "Before 2026 ends," so it breaks there. --}}
            <h1 class="max-w-[7.6em] text-wrap">{{ Manila::welcomeHeading() }}</h1>

            <p class="mt-5 max-w-[34rem]">A thank-you, a question, a secret, even something that hurt. You pick the name Onin calls you. Onin also sees your Google name and email, and may contact you about your message.</p>

            @if ($isOpen)
                <x-go to="/name" class="button-main mt-7 phone:w-full">Message to Onin</x-go>
            @else
                <p class="mt-7 font-bold">{{ Confessions::CLOSED }}</p>
            @endif

            <x-account :email="$sender->email" class="mt-3" />

            <p class="mt-3 tablet:hidden"><a href="/mine" class="tap">My confessions</a></p>
        </div>

        <x-how-to />
    </div>

    <x-slot:footer>
        <x-what-onin-can-see />
    </x-slot>
</x-layout>
