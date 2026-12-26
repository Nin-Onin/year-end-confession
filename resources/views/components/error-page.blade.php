@props(['title'])

{{-- An error page must not need the database. That could be what's wrong. --}}
<x-layout :title="$title">
    <div class="sides">
        <div>
            <h1>{{ $title }}</h1>
            <p class="mt-5 max-w-[34rem]">{{ $slot }}</p>
            <div class="mt-7">
                <x-go to="/" class="button-main phone:w-full">Go to the first page</x-go>
            </div>
        </div>

        <x-slip is-blank aria-hidden="true" />
    </div>
</x-layout>
