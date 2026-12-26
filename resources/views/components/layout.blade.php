@use('App\Confessions\Manila')

@props(['title' => null, 'isAdmin' => false, 'hasFooter' => false])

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
        {{-- The red of the bar, for the top of the phone's own browser. --}}
        <meta name="theme-color" content="#CF1020">
        <title>{{ $title === null ? '' : "{$title} | " }}{{ config('app.name') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/logo/icon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/logo/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        {{-- What a chat shows for the link. It always leads to the first page. --}}
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta property="og:title" content="{{ config('app.name') }}">
        <meta property="og:description" content="{{ Manila::welcomeHeading() }}">
        <meta property="og:image" content="{{ asset('logo/link-preview.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">

        {{-- Loads the fonts together with the styles, and not after them. The second one is
             only for pages with a slip. --}}
        <link rel="preload" href="{{ Vite::asset('node_modules/@fontsource-variable/archivo/files/archivo-latin-wdth-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        @stack('fonts')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <header class="bar">
            <div class="frame">
                <a href="/" class="logo"><img src="/logo/logo.svg" width="144" height="36" alt="{{ config('app.name') }}"></a>
                @if ($isAdmin)
                    <form method="post" action="/admin/logout" data-log-out>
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

        @if ($hasFooter)
            <footer class="end">
                <div class="frame">
                    <a href="/privacy" class="tap">What Onin can see</a>
                    <p>{{ config('app.name') }}</p>
                </div>
            </footer>
        @endif
    </body>
</html>
