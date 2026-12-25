@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout>
    <div class="welcome desktop:pt-8">
        <div>
            {{-- As wide as "Before 2026 ends," so it breaks there. --}}
            <h1 class="max-w-[7.6em]">{{ Manila::welcomeHeading() }}</h1>

            <p class="mt-5 max-w-[34rem]">A thought, a question, an opinion, admiration, displeasure, criticism. Say it honestly. Onin sees only the name you make up, your message and the time you sent it.</p>

            @if ($isOpen)
                <x-go to="/name" class="button-main mt-7 phone:w-full">Message as Anonymous</x-go>
            @else
                <p class="mt-7 font-bold">{{ Confessions::CLOSED }}</p>
            @endif

            <p class="mt-3 tablet:hidden"><a href="/mine" class="tap">My confessions</a></p>

            @if ($countdown = Manila::countdown())
                <p class="mt-2 font-bold tablet:mt-6">{{ $countdown }}</p>
            @endif
        </div>

        {{-- The place of the how-to animation (SPEC.md, section 9). --}}
        <x-sheet />
    </div>

    <x-slot:footer>
        <x-what-onin-can-see />
    </x-slot>
</x-layout>
