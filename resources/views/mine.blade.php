@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout title="My confessions">
    <x-sheet class="centered no-sheet-on-phone">
        <h1>My confessions</h1>

        @if ($groups->isNotEmpty())
            <p class="mt-3">Each name has its own code. Use it to open that name's confessions on another phone or browser.</p>
        @endif

        @forelse ($groups as $group)
            <section class="mt-8" aria-labelledby="name-{{ $loop->iteration }}">
                <h2 id="name-{{ $loop->iteration }}"><bdi>{{ $group['mine']->name }}</bdi></h2>

                <x-code :code="$group['mine']->code" id="code-{{ $loop->iteration }}">Code</x-code>

                <ul class="mt-3 grid gap-4">
                    @foreach ($group['confessions'] as $sent)
                        @php($time = Manila::time($sent->confessed_at))
                        <li class="torn">
                            <time datetime="{{ $time->toDateString() }}">
                                <span @class(['torn-day', 'text-red' => Manila::isRed($time)])>{{ $time->day }}</span>
                                <span class="torn-month">{{ $time->format('M Y') }}</span>
                            </time>
                            <div>
                                <p class="whitespace-pre-wrap" dir="auto">{{ $sent->confession }}</p>
                                <x-pictures :pictures="$sent->pictures" size="max-h-80" class="mt-3" />
                                <p class="mt-1 text-soft"><time datetime="{{ $time->toIso8601String() }}">{{ $time->format('g:i A') }}</time></p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="mt-3">Nothing here yet.</p>

            @if ($isOpen)
                <x-go to="/name" class="button-main mt-5 phone:w-full">Message as Anonymous</x-go>
            @else
                <p class="mt-5 font-bold">{{ Confessions::CLOSED }}</p>
            @endif
        @endforelse

        {{-- "#have-a-code" brings the browser back down here to show a wrong code's error. --}}
        <form method="post" action="/mine#have-a-code" id="have-a-code" class="mt-10">
            @csrf

            <h2><label for="code">Have a code?</label></h2>
            <p id="code-help" class="mt-1">You get a code after you send a confession. Type it here to read what you sent.</p>

            <div class="mt-3 flex flex-wrap gap-3">
                <input
                    type="text"
                    id="code"
                    name="code"
                    value="{{ $typedCode }}"
                    autocomplete="off"
                    autocapitalize="characters"
                    spellcheck="false"
                    aria-describedby="code-help code-error"
                    class="box min-w-0 flex-1 basis-32 tablet:max-w-xs"
                    @if ($error) aria-invalid="true" autofocus @endif
                >
                <button type="submit" class="button">Open</button>
            </div>
            <p id="code-error" class="error" role="alert">{{ $error }}</p>
        </form>

        @if ($groups->isNotEmpty())
            <details class="mt-6">
                <summary class="tap">Hide from this device</summary>

                <p class="mt-1">Copy your code first. Onin still has your confessions, and your code still opens them.</p>

                <div class="mt-3 flex flex-wrap gap-3">
                    <x-go to="/mine">Cancel</x-go>

                    <form method="post" action="/mine/hide" data-hide>
                        @csrf
                        <button type="submit" class="button">Hide</button>
                    </form>
                </div>
            </details>
        @endif
    </x-sheet>
</x-layout>
