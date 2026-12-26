@use('App\Confessions\Confessions')

<x-layout title="Sent to ONIN">
    <x-sheet class="centered no-sheet-on-phone" :day="$sentAt">
        <h1>Sent to ONIN.</h1>

        <p class="mt-3">As <bdi>{{ $name }}</bdi>, <time datetime="{{ $sentAt->toIso8601String() }}" class="inline-block">{{ $sentAt->format('j M Y, g:i A') }}.</time></p>

        <p class="mt-6">Onin may contact you at <b><bdi>{{ $email }}</bdi></b>.</p>
        <p class="mt-2">To read it later, log in with the same Google account and open My confessions.</p>

        <div class="mt-7 flex flex-col gap-3 tablet:flex-row tablet:justify-center">
            @if ($isOpen)
                <x-go to="/write" class="button-main">Write another</x-go>
            @else
                <p class="font-bold tablet:self-center">{{ Confessions::CLOSED }}</p>
            @endif
            <x-go to="/mine">My confessions</x-go>
        </div>
    </x-sheet>
</x-layout>
