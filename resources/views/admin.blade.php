@use('App\Confessions\Manila')

<x-layout title="Confessions" :is-admin="true">
    {{-- In the order of a phone. On a wider screen, "Log out" moves up to the right and
         "Download CSV" goes beside the switch. --}}
    <div class="flex flex-wrap items-center gap-2 tablet:gap-x-6 tablet:pt-4">
        <h1 class="grow">Confessions: {{ number_format($page->total()) }}</h1>

        <div class="ml-auto"><x-theme-switch /></div>

        <p class="w-full tablet:order-1">Senders make up their names. A real person's name here doesn't prove they wrote it.</p>

        <form method="post" action="/admin/switch" class="flex grow flex-wrap items-center gap-x-4 gap-y-2 phone:w-full tablet:order-1">
            @csrf
            <span id="switch" class="font-bold">Accept new confessions: {{ $isOpen ? 'ON' : 'OFF' }}</span>
            <button type="submit" name="is_open" value="{{ $isOpen ? 0 : 1 }}" class="button" aria-describedby="switch">{{ $isOpen ? 'Turn off' : 'Turn on' }}</button>
        </form>

        <x-go to="/admin/csv" class="tablet:order-1">Download CSV</x-go>

        <form method="post" action="/admin/logout" class="phone:ml-auto" data-log-out>
            @csrf
            <button type="submit" class="link">Log out</button>
        </form>
    </div>

    @if ($page->isEmpty())
        <p class="mt-8">No confessions yet. Share your link to get the first one.</p>
        {{-- Copying needs the script, so the script shows this button. --}}
        <button type="button" class="button button-main mt-4 min-w-36 phone:w-full" data-copy="{{ url('/') }}" hidden><span aria-live="polite">Copy link</span></button>
    @else
        <div class="strip mt-6 phone:hidden"></div>
        {{-- On a phone every row is a card, and browsers forget that it's a table. The roles
             tell screen readers. --}}
        <table class="confessions phone:mt-6" role="table">
            <thead class="phone:sr-only" role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Anonymous Name</th>
                    <th role="columnheader" scope="col">Confession</th>
                    <th role="columnheader" scope="col">Date Confessed</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($page as $sent)
                    @php($time = Manila::time($sent->confessed_at))
                    <tr role="row" id="confession-{{ $sent->id }}">
                        <td role="cell" class="font-bold"><bdi id="name-{{ $sent->id }}">{{ $sent->anonymous_name }}</bdi></td>
                        <td role="cell">
                            <p class="whitespace-pre-wrap" dir="auto" tabindex="-1" data-fold>{{ $sent->confession }}</p>
                            <button type="button" class="link" hidden>Read all</button>
                            <x-pictures :pictures="$sent->pictures" size="max-h-28" class="my-2" />
                        </td>
                        <td role="cell">
                            <div class="flex flex-wrap items-center gap-2 tablet:items-start">
                                <time datetime="{{ $time->toIso8601String() }}" class="min-w-0 flex-[1_1_6rem] text-soft">{{ $time->format('j M Y') }}<span class="tablet:hidden">,</span> <span class="whitespace-nowrap tablet:block">{{ $time->format('g:i A') }}</span></time>

                                {{-- "Delete" becomes "Cancel" when it's tapped, so a double tap
                                     deletes nothing. The shared name closes the others in newer
                                     browsers. --}}
                                <details name="delete" class="delete group phone:ml-auto">
                                    <summary class="button" aria-describedby="name-{{ $sent->id }}">
                                        <span class="group-open:hidden">Delete</span>
                                        <span class="hidden group-open:inline">Cancel</span>
                                    </summary>

                                    {{-- The "#" brings the browser back to the row above. --}}
                                    <form method="post" action="/admin/delete{{ $loop->first ? '' : '#confession-'.$page[$loop->index - 1]->id }}">
                                        @csrf
                                        <input type="hidden" name="page" value="{{ $page->currentPage() }}">
                                        <p>Delete this? You can't get it back.</p>
                                        <button type="submit" name="confession" value="{{ $sent->id }}" class="button button-main mt-3">Yes, delete it</button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($page->hasPages())
            <nav class="mt-3 flex flex-wrap items-center justify-between gap-x-4" aria-label="Pages">
                <p>Page {{ $page->currentPage() }} of {{ $page->lastPage() }}</p>
                <p class="flex gap-6">
                    @if ($page->onFirstPage())
                        <span class="tap text-soft">Newer</span>
                    @else
                        <a href="{{ $page->previousPageUrl() }}" rel="prev" class="tap">Newer</a>
                    @endif
                    @if ($page->hasMorePages())
                        <a href="{{ $page->nextPageUrl() }}" rel="next" class="tap">Older</a>
                    @else
                        <span class="tap text-soft">Older</span>
                    @endif
                </p>
            </nav>
        @endif
    @endif
</x-layout>
