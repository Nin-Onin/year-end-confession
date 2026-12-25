<x-layout title="Sent to ONIN">
    <h1>Sent to ONIN.</h1>

    <p>As <bdi>{{ $mine->name }}</bdi>, <time datetime="{{ $sentAt->toIso8601String() }}">{{ $sentAt->format('j M Y, g:i A') }}</time>.</p>

    <x-code label="Your code:" :code="$mine->code" />

    <h2>What is this code for?</h2>
    <p>It opens your confessions on another phone or browser. Go to My confessions, type the code and tap Open.</p>
    <p>Save it now and keep it private. Nobody can recover it.</p>

    <div class="flex flex-wrap gap-4">
        <x-go to="/write">Write another</x-go>
        <x-go to="/mine">My confessions</x-go>
    </div>
</x-layout>
