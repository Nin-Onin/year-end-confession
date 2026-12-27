@php($message = 'Salamat, Onin. You helped me more than you know.')

{{-- The how-to animation (SPEC.md, section 9). how-to.js plays it, and app.css shows what
     belongs to each moment. With reduced motion on, its steps are three still pictures.
     Nothing in a picture reacts to a finger, so nobody can get stuck in it. --}}
<section class="how-to" aria-label="How it works" data-how-to data-step="1">
    <div class="how-to-slip">
        <div class="pictures" aria-hidden="true">
            <div class="picture">
                <p class="caption">1 Pick a name</p>
                <x-slip open="from" is-example>
                    <x-slot:from><span class="typed">Friend</span><span class="rest"></span></x-slot>
                </x-slip>
            </div>

            <div class="picture">
                <p class="caption">2 Write it</p>
                <x-slip from="Friend" open="confession" is-example>
                    <x-slot:confession><span class="typed">{{ $message }}</span><span class="rest"></span></x-slot>
                </x-slip>
            </div>

            <div class="picture">
                <p class="caption">3 Read it later</p>
                <x-envelope />
                <x-slip from="Friend" :confession="$message" is-copy is-example />
            </div>
        </div>

        {{-- Under still pictures with captions of their own, this list is only for screen
             readers. --}}
        <div class="steps sr-only motion-safe:not-sr-only">
            {{-- Safari calls a list without markers a list only when it has this role. --}}
            <ol role="list">
                <li>1 Pick a name</li>
                <li>2 Write it</li>
                <li>3 Read it later</li>
            </ol>

            {{-- Pausing needs the script, so the script shows this. --}}
            <button type="button" class="invisible" aria-label="Pause">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.7 6.2h1.6v11.6H7.7zM14.7 6.2h1.6v11.6h-1.6z" /></svg>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M7.7 6.2L17.6 12l-9.9 5.8z" /></svg>
            </button>
        </div>

        <x-your-copy />
    </div>

    {{-- The slot is the other end of this row. --}}
    <div class="how-to-end">
        <p>How to use</p>
        {{ $slot }}
    </div>
</section>
