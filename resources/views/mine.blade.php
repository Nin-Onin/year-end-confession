@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout title="My confessions">
    <h1>My confessions</h1>

    @if ($groups->isNotEmpty())
        <p>Each name has its own code. Use it to open that name's confessions on another phone or browser.</p>
    @endif

    @forelse ($groups as $group)
        <section aria-labelledby="name-{{ $loop->iteration }}">
            <h2 id="name-{{ $loop->iteration }}"><bdi>{{ $group['mine']->name }}</bdi></h2>

            <x-code label="Code" :code="$group['mine']->code" id="code-{{ $loop->iteration }}" />

            <ul class="list-none p-0">
                @foreach ($group['confessions'] as $sent)
                    @php($time = Manila::time($sent->confessed_at))
                    <li>
                        <p class="whitespace-pre-wrap" dir="auto">{{ $sent->confession }}</p>
                        @if ($sent->pictures)
                            <p class="flex flex-wrap gap-2">
                                @foreach ($sent->pictures as $picture)
                                    <a href="/pictures/{{ $picture->id }}" class="p-0"><img
                                        src="/pictures/{{ $picture->id }}"
                                        width="{{ $picture->width }}"
                                        height="{{ $picture->height }}"
                                        alt="Picture {{ $loop->iteration }}"
                                        loading="lazy"
                                        class="block h-auto max-h-80 w-auto max-w-full"
                                    ></a>
                                @endforeach
                            </p>
                        @endif
                        <p><time datetime="{{ $time->toIso8601String() }}">{{ $time->format('j M Y, g:i A') }}</time></p>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p>Nothing here yet.</p>

        @if ($isOpen)
            <x-go to="/name">Message as Anonymous</x-go>
        @else
            <p>{{ Confessions::CLOSED }}</p>
        @endif
    @endforelse

    {{-- "#have-a-code" brings the browser back down here to show a wrong code's error. --}}
    <form method="post" action="/mine#have-a-code" id="have-a-code">
        @csrf

        <h2><label for="code">Have a code?</label></h2>
        <p id="code-help">You get a code after you send a confession. Type it here to read what you sent.</p>

        <input
            type="text"
            id="code"
            name="code"
            value="{{ $typedCode }}"
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            aria-describedby="code-help code-error"
            @if ($error) aria-invalid="true" autofocus @endif
        >
        <p id="code-error" class="error" role="alert">{{ $error }}</p>

        <button type="submit">Open</button>
    </form>

    @if ($groups->isNotEmpty())
        <details>
            <summary>Hide from this device</summary>

            <p>Copy your code first. Onin still has your confessions, and your code still opens them.</p>

            <div class="flex flex-wrap gap-4">
                <x-go to="/mine">Cancel</x-go>

                <form method="post" action="/mine/hide" data-hide>
                    @csrf
                    <button type="submit">Hide</button>
                </form>
            </div>
        </details>
    @endif
</x-layout>
