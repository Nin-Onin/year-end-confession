@use('App\Confessions\Confessions')

<x-layout title="Sent to ONIN">
    <x-sheet class="centered no-sheet-on-phone" :day="$sentAt">
        <h1>Sent to ONIN.</h1>

        <p class="mt-3">As <bdi>{{ $mine->name }}</bdi>, <time datetime="{{ $sentAt->toIso8601String() }}" class="inline-block">{{ $sentAt->format('j M Y, g:i A') }}.</time></p>

        <p class="mt-6">Your code:</p>
        <x-code :code="$mine->code" />

        <h2 class="mt-6">What is this code for?</h2>
        <p class="mt-1">It opens your confessions on another phone or browser. Go to My confessions, type the code and tap Open.</p>
        <p class="mt-2">Save it now and keep it private. Nobody can recover it.</p>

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
