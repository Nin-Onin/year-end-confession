@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout>
    <h1>{{ Manila::welcomeHeading() }}</h1>

    <p>A thought, a question, an opinion, admiration, displeasure, criticism. Say it honestly. Onin sees only the name you make up, your message and the time you sent it.</p>

    @if ($isOpen)
        <x-go to="/name">Message as Anonymous</x-go>
    @else
        <p>{{ Confessions::CLOSED }}</p>
    @endif

    <p class="sm:hidden"><a href="/mine">My confessions</a></p>

    @if ($countdown = Manila::countdown())
        <p>{{ $countdown }}</p>
    @endif

    <x-slot:footer>
        <x-what-onin-can-see />
    </x-slot>
</x-layout>
