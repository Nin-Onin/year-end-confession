@use('App\Confessions\Manila')

@props(['title' => null, 'isAdmin' => false])

{{-- The visitor's own choice of light or dark, from RememberTheme.php. Without one, the
     page follows the phone. --}}
@php($theme ??= null)

<!DOCTYPE html>
<html lang="en" @if ($theme) data-theme="{{ $theme }}" @endif>
    <head>
        <meta charset="utf-8">
        {{-- "interactive-widget" makes room for the keyboard on Android, so "Send to ONIN"
             stays above it. --}}
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        {{-- Without this, a dark page starts with a white screen. --}}
        <meta name="color-scheme" content="{{ $theme ?? 'light dark' }}">
        <title>{{ $title === null ? '' : "{$title} | " }}{{ config('app.name') }}</title>

        {{-- What a chat shows for the link. It always leads to the first page.
             resources/link-preview.html makes the picture. --}}
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta property="og:title" content="{{ config('app.name') }}">
        <meta property="og:description" content="{{ Manila::welcomeHeading() }}">
        <meta property="og:image" content="{{ asset('link-preview.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">

        {{-- Loads the font together with the styles, and not after them. --}}
        <link rel="preload" href="{{ Vite::asset('node_modules/@fontsource-variable/archivo/files/archivo-latin-wdth-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        {{-- Onin's page has a top of its own. --}}
        @unless ($isAdmin)
            <header class="frame flex flex-wrap items-center gap-x-4 gap-y-2 py-2 tablet:py-4">
                {{-- The first one is for light pages and the second one for dark pages. app.css
                     shows the right one. resources/logo.php makes them. --}}
                <a href="/" class="logo">
                    <img src="/logo-for-light.webp" width="480" height="151" alt="{{ config('app.name') }}">
                    <img src="/logo-for-dark.webp" width="480" height="151" alt="{{ config('app.name') }}">
                </a>
                <div class="ml-auto flex items-center gap-8">
                    {{-- On phones this link sits under the main button on Welcome. --}}
                    <a href="/mine" class="tap phone:hidden">My confessions</a>
                    <x-theme-switch />
                </div>
            </header>
        @endunless

        <main class="frame pb-8 pt-3">
            {{ $slot }}
        </main>

        @isset($footer)
            <footer class="frame pb-8">
                {{ $footer }}
            </footer>
        @endisset
    </body>
</html>
