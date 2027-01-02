@use('App\Confessions\Manila')

<x-layout title="Under the door" :is-admin="true">
    <div class="admin-top">
        <div>
            <h1>Under the door: {{ number_format($page->total()) }}</h1>
            <p class="lead">Fake names, real feelings. Read them slowly.</p>
        </div>

        <form method="post" action="/admin/switch">
            @csrf
            <p id="switch"><b>The door is {{ $isOpen ? 'open' : 'shut' }}.</b> {{ $isOpen ? 'New confessions can come in.' : 'Nothing new can come in.' }}</p>
            <button type="submit" name="is_open" value="{{ $isOpen ? 0 : 1 }}" @class(['button', 'button-main' => ! $isOpen]) aria-describedby="switch">{{ $isOpen ? 'Shut the door' : 'Open the door' }}</button>
        </form>

        <x-go to="/admin/csv">Download CSV</x-go>
    </div>

    @if ($page->isEmpty())
        <p class="mt-8">Nothing under the door yet. Share your link. Someone out there is still finding the words.</p>
        {{-- Copying needs the script, so the script shows this button. --}}
        <button type="button" class="button mt-4 min-w-36 phone:w-full" data-copy="{{ url('/') }}" hidden><span aria-live="polite">Copy link</span></button>
    @else
        {{-- On a phone every row is a note of its own, and browsers forget that it's a table. The
             roles tell screen readers. --}}
        <table class="confessions" role="table">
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
                        <td role="cell"><bdi id="name-{{ $sent->id }}">{{ $sent->preferred_name }}</bdi></td>
                        <td role="cell">
                            <p class="writing" dir="auto" tabindex="-1" data-fold>{{ $sent->confession }}</p>
                            <button type="button" class="link" hidden>Read all</button>
                            <x-pictures :pictures="$sent->pictures" size="max-h-28" class="my-2" />
                        </td>
                        <td role="cell">
                            <div class="flex flex-wrap items-center gap-2 tablet:items-start">
                                <time datetime="{{ $time->toIso8601String() }}" class="min-w-0 flex-[1_1_7rem]">{{ $time->format('j M Y') }}<span class="tablet:hidden">,</span> <span class="whitespace-nowrap tablet:block">{{ $time->format('g:i A') }}</span></time>

                                {{-- The trash can becomes an "x" for "Cancel" when it's tapped, so a
                                     double tap deletes nothing. The shared name closes the others in
                                     newer browsers. --}}
                                <details name="delete" class="delete group phone:ml-auto">
                                    <summary class="button" aria-describedby="name-{{ $sent->id }}">
                                        <span class="group-open:hidden">
                                            <span class="sr-only">Delete</span>
                                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 6h19M8.5 6V2.7h7V6M5 6l1 15.3h12L19 6M10 10.2v6.9M14 10.2v6.9" /></svg>
                                        </span>
                                        <span class="hidden group-open:inline">
                                            <span class="sr-only">Cancel</span>
                                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 4.5l15 15M19.5 4.5l-15 15" /></svg>
                                        </span>
                                    </summary>

                                    {{-- The "#" brings the browser back to the row above. --}}
                                    <form method="post" action="/admin/delete{{ $loop->first ? '' : '#confession-'.$page[$loop->index - 1]->id }}">
                                        @csrf
                                        <input type="hidden" name="page" value="{{ $page->currentPage() }}">
                                        <p>Delete this for good? You can't get it back.</p>
                                        <button type="submit" name="confession" value="{{ $sent->id }}" class="button">Yes, delete it</button>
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
                        <span class="tap text-room-soft">Newer</span>
                    @else
                        <a href="{{ $page->previousPageUrl() }}" rel="prev" class="tap">Newer</a>
                    @endif
                    @if ($page->hasMorePages())
                        <a href="{{ $page->nextPageUrl() }}" rel="next" class="tap">Older</a>
                    @else
                        <span class="tap text-room-soft">Older</span>
                    @endif
                </p>
            </nav>
        @endif
    @endif
</x-layout>
