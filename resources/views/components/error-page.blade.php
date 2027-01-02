@props(['title', 'button' => "Take me to Onin's door"])

{{-- An error page must not need the database. That could be what's wrong. --}}
<x-layout :title="$title" :light="false">
    <div class="leaves">
        <div class="leaf">
            <div class="panel">
                <h1>{{ $title }}</h1>
                <p class="lead">{{ $slot }}</p>
                <x-go to="/" class="button-main mt-7">{{ $button }}</x-go>
            </div>
        </div>

        <x-plain-leaf />
    </div>
</x-layout>
