@props(['title' => null, 'isAdmin' => false, 'light' => true])

{{-- Every page. For senders it's Onin's closed door (SPEC.md, section 8): the header is its top
     rail, and under it come the light and the floor. "light" is the light under the door: on, off
     while it's shut, or "feet" when someone stands behind it. The slot "scene" is for what lies on
     the floor. With "is-admin" it's the other side of the door. --}}

{{-- The visitor's own choice of light or dark, from RememberTheme.php. Without one, the
     page follows the phone. --}}
@php($theme ??= null)
@php($doors = ['light' => '#CF1020', 'dark' => '#4A0A11'])

<!DOCTYPE html>
<html lang="en" @if ($theme) data-theme="{{ $theme }}" @endif>
    <head>
        <meta charset="utf-8">
        {{-- "interactive-widget" makes room for the keyboard on Android, so the button to send
             stays above it. --}}
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        {{-- Without this, a dark page starts with a white screen. --}}
        <meta name="color-scheme" content="{{ $theme ?? 'light dark' }}">
        {{-- The door goes on behind the top of the phone's own browser. --}}
        @foreach ($theme ? [$theme] : ['light', 'dark'] as $one)
            <meta name="theme-color" content="{{ $doors[$one] }}" @unless ($theme) media="(prefers-color-scheme: {{ $one }})" @endunless>
        @endforeach
        <title>{{ $title === null ? '' : "{$title} | " }}{{ config('app.name') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/logo/icon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/logo/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        {{-- What a chat shows for the link. It always leads to the first page. --}}
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta property="og:title" content="{{ config('app.name') }}">
        <meta property="og:description" content="Make up a name and tell me anything. I'll read every word and have no idea it's you.">
        <meta property="og:image" content="{{ asset('logo/link-preview.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">

        {{-- Loads the fonts together with the styles, and not after them. The second one is only
             for pages with handwriting. --}}
        <link rel="preload" href="{{ Vite::asset('node_modules/@fontsource-variable/archivo/files/archivo-latin-wdth-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        @stack('fonts')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body @class(['room' => $isAdmin])>
        <header class="rail">
            <div class="frame">
                <a href="/" class="logo"><img src="/logo/logo.svg" width="144" height="36" alt="{{ config('app.name') }}"></a>
                @if ($isAdmin)
                    <form method="post" action="/admin/logout" data-leave>
                        @csrf
                        <button type="submit" class="tap">Log out</button>
                    </form>
                @else
                    {{-- On phones this link sits under the main button on Welcome. --}}
                    <a href="/mine" class="tap phone:hidden">My confessions</a>
                @endif
                <x-theme-switch />
            </div>
        </header>

        <main {{ $attributes->class('frame') }}>
            {{ $slot }}
        </main>

        @unless ($isAdmin)
            <div @class(['light', 'is-off' => ! $light, 'has-feet' => $light === 'feet']) aria-hidden="true"><span></span><span></span></div>

            <footer class="floor">
                {{ $scene ?? '' }}

                <div class="frame">
                    <a href="/privacy" class="tap">What can Onin see?</a>
                    <p>Mind your step, not your words.</p>
                </div>
            </footer>
        @endunless
    </body>
</html>
