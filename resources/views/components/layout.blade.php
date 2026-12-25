@props(['title' => null, 'isAdmin' => false])

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title === null ? '' : "{$title} | " }}Year End Confession to ONIN</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body @if ($isAdmin) class="wide" @endif>
        {{-- Onin's page has a top of its own. --}}
        @unless ($isAdmin)
            <header class="flex justify-between gap-4">
                <a href="/">
                    <span class="sm:hidden">Confession to ONIN</span>
                    <span class="hidden sm:inline">Year End Confession to ONIN</span>
                </a>
                {{-- On phones this link sits under the main button on Welcome. --}}
                <a href="/mine" class="hidden sm:inline-block">My confessions</a>
            </header>
        @endunless

        <main>
            {{ $slot }}
        </main>

        @isset($footer)
            <footer>
                {{ $footer }}
            </footer>
        @endisset
    </body>
</html>
