<x-layout title="Sent to ONIN">
    <h1>Sent to ONIN.</h1>

    <p>As <bdi>{{ $mine->name }}</bdi>, <time datetime="{{ $sentAt->toIso8601String() }}">{{ $sentAt->format('j M Y, g:i A') }}</time>.</p>

    <x-code label="Your code:" :code="$mine->code" />
    <p>It opens your confessions on another phone or browser. Save it now. Nobody can recover it.</p>

    <div class="flex flex-wrap gap-4">
        <x-go to="/write">Write another</x-go>
        <x-go to="/mine">My confessions</x-go>
    </div>
</x-layout>
