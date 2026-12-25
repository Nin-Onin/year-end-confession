@props(['title'])

{{-- An error page must not need the database. That could be what's wrong. --}}
<x-layout :title="$title">
    <x-sheet class="centered">
        <h1>{{ $title }}</h1>
        <p class="mt-4">{{ $slot }}</p>

        <div class="mt-7 text-center">
            <x-go to="/" class="button-main phone:w-full">Go to the first page</x-go>
        </div>
    </x-sheet>
</x-layout>
