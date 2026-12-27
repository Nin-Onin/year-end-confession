@use('App\Confessions\Manila')

<x-layout title="Confessions" :is-admin="true">
    <div class="admin-top">
        <div>
            <h1>Confessions: {{ number_format($page->total()) }}</h1>
            <p class="mt-3">Senders pick their own names. Tap the eye to see the Google account.</p>
        </div>

        <form method="post" action="/admin/switch">
            @csrf
            <span id="switch" class="font-semibold">Accept new confessions: {{ $isOpen ? 'ON' : 'OFF' }}</span>
            <button type="submit" name="is_open" value="{{ $isOpen ? 0 : 1 }}" class="button button-ink" aria-describedby="switch">{{ $isOpen ? 'Turn off' : 'Turn on' }}</button>
        </form>

        <x-go to="/admin/csv" class="button-second phone:w-full phone:justify-start">Download CSV</x-go>
    </div>

    @if ($page->isEmpty())
        <p class="mt-8">No confessions yet. Share your link to get the first one.</p>
        {{-- Copying needs the script, so the script shows this button. --}}
        <button type="button" class="button button-ink mt-4 min-w-36 phone:w-full" data-copy="{{ url('/') }}" hidden><span aria-live="polite">Copy link</span></button>
    @else
        {{-- The copies that Onin got. On a phone every row is a slip of its own, and browsers
             forget that it's a table. The roles tell screen readers. --}}
        <table class="confessions" role="table">
            <thead class="phone:sr-only" role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Preferred Name</th>
                    <th role="columnheader" scope="col">Confession</th>
                    <th role="columnheader" scope="col">Date Confessed</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($page as $sent)
                    @php($time = Manila::time($sent->confessed_at))
                    <tr role="row" id="confession-{{ $sent->id }}">
                        <td role="cell">
                            @if ($sent->google_email === null)
                                {{-- From before the Google login. --}}
                                <bdi id="name-{{ $sent->id }}">{{ $sent->preferred_name }}</bdi>
                            @else
                                <details class="sender group">
                                    <summary>
                                        <bdi id="name-{{ $sent->id }}">{{ $sent->preferred_name }}</bdi>
                                        <span class="eye">
                                            <span class="sr-only">Google account</span>
                                            <svg class="icon group-open:hidden" viewBox="0 0 24 24" aria-hidden="true"><path d="M1.5 12S5 5 12 5s10.5 7 10.5 7-3.5 7-10.5 7S1.5 12 1.5 12z" /><circle cx="12" cy="12" r="3" /></svg>
                                            <svg class="icon hidden group-open:block" viewBox="0 0 24 24" aria-hidden="true"><path d="M1.5 12S5 5 12 5s10.5 7 10.5 7-3.5 7-10.5 7S1.5 12 1.5 12z" /><circle cx="12" cy="12" r="3" /><path d="M4 21L20 3" /></svg>
                                        </span>
                                    </summary>

                                    @if ($sent->google_name !== null)
                                        <p><bdi>{{ $sent->google_name }}</bdi></p>
                                    @endif
                                    {{-- An address can have a "?" or an "&" in it, which mean something else in a link. --}}
                                    <a href="mailto:{{ str_replace('%40', '@', rawurlencode($sent->google_email)) }}" class="tap mt-2 max-w-full"><span class="min-w-0">{{ Str::before($sent->google_email, '@') }}@<wbr>{{ Str::after($sent->google_email, '@') }}</span></a>
                                </details>
                            @endif
                        </td>
                        <td role="cell">
                            <p class="whitespace-pre-wrap" dir="auto" tabindex="-1" data-fold>{{ $sent->confession }}</p>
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
                                        <p>Delete this? You can't get it back.</p>
                                        <button type="submit" name="confession" value="{{ $sent->id }}" class="button button-ink mt-3">Yes, delete it</button>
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
