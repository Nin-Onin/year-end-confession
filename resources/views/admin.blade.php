@use('App\Confessions\Manila')

<x-layout title="Confessions" :is-admin="true">
    {{-- In the order of a phone. On a wider screen, "Log out" moves up to the right and
         "Download CSV" goes beside the switch. --}}
    <div class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2">
        <h1 class="col-span-2 m-0 min-[700px]:col-span-1">Confessions: {{ number_format($page->total()) }}</h1>

        <p class="col-span-2 m-0">Senders make up their names. A real person's name here doesn't prove they wrote it.</p>

        <form method="post" action="/admin/switch" class="col-span-2 flex flex-wrap items-center gap-x-4 min-[700px]:col-span-1">
            @csrf
            <span id="switch">Accept new confessions: {{ $isOpen ? 'ON' : 'OFF' }}</span>
            <button type="submit" name="is_open" value="{{ $isOpen ? 0 : 1 }}" aria-describedby="switch">{{ $isOpen ? 'Turn off' : 'Turn on' }}</button>
        </form>

        <div>
            <x-go to="/admin/csv">Download CSV</x-go>
        </div>

        <form method="post" action="/admin/logout" class="min-[700px]:col-start-2 min-[700px]:row-start-1 min-[700px]:justify-self-end" data-log-out>
            @csrf
            <button type="submit" class="link">Log out</button>
        </form>
    </div>

    @if ($page->isEmpty())
        <p>No confessions yet. Share your link to get the first one.</p>
        {{-- Copying needs the script, so the script shows this button. --}}
        <button type="button" data-copy="{{ url('/') }}" hidden><span aria-live="polite">Copy link</span></button>
    @else
        {{-- Below 700 px every row is a card, and browsers forget that it's a table. The
             roles tell screen readers. --}}
        <table class="confessions" role="table">
            <thead class="sr-only min-[700px]:not-sr-only" role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Anonymous Name</th>
                    <th role="columnheader" scope="col">Confession</th>
                    <th role="columnheader" scope="col">Date Confessed</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($page as $sent)
                    @php($time = Manila::time($sent->confessed_at))
                    <tr role="row">
                        <td role="cell"><bdi>{{ $sent->anonymous_name }}</bdi></td>
                        <td role="cell">
                            <p class="m-0 whitespace-pre-wrap" dir="auto" tabindex="-1" data-fold>{{ $sent->confession }}</p>
                            <button type="button" class="link" hidden>Read all</button>
                            <x-pictures :pictures="$sent->pictures" size="max-h-28" class="my-2" />
                        </td>
                        <td role="cell"><time datetime="{{ $time->toIso8601String() }}">{{ $time->format('j M Y') }}<span class="min-[700px]:hidden">,</span> <span class="whitespace-nowrap min-[700px]:block">{{ $time->format('g:i A') }}</span></time></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($page->hasPages())
            <nav class="flex flex-wrap items-center justify-between gap-x-4" aria-label="Pages">
                <p class="m-0">Page {{ $page->currentPage() }} of {{ $page->lastPage() }}</p>
                <p class="m-0 flex gap-6">
                    @if ($page->onFirstPage())
                        <span class="py-2.5 text-gray-500">Newer</span>
                    @else
                        <a href="{{ $page->previousPageUrl() }}" rel="prev">Newer</a>
                    @endif
                    @if ($page->hasMorePages())
                        <a href="{{ $page->nextPageUrl() }}" rel="next">Older</a>
                    @else
                        <span class="py-2.5 text-gray-500">Older</span>
                    @endif
                </p>
            </nav>
        @endif
    @endif
</x-layout>
