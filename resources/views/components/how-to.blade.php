@use('App\Confessions\Manila')

@php($today = Manila::today())

{{-- The how-to animation (SPEC.md, section 9). how-to.js plays it. With reduced motion on,
     its steps are three still pictures. What looks like a box or a button in a picture
     isn't one, so nobody can tap it or get stuck in it. --}}
<section class="how-to" aria-label="How it works" data-how-to>
    {{-- Safari calls a list without markers a list only when it has this role. --}}
    <ol role="list">
        <li class="is-current">
            <p class="caption"><span class="number">1</span> Pick a name</p>

            <div class="picture" aria-hidden="true">
                <x-sheet>
                    <p class="font-bold">What should Onin call you?</p>
                    <p class="box mt-2"><span class="typed">Friend</span><span class="rest"></span></p>
                    <div class="mt-4 text-right"><span class="button">Continue<span class="tap-mark"></span></span></div>
                </x-sheet>
            </div>
        </li>

        <li>
            <p class="caption"><span class="number">2</span> Write it</p>

            <div class="picture" aria-hidden="true">
                <x-sheet>
                    <p class="ruled"><span class="typed">Salamat, Onin. You helped me more than you know.</span><span class="rest"></span></p>
                    <div class="mt-4 text-center"><span class="button">Send to ONIN<span class="tap-mark"></span></span></div>
                </x-sheet>
            </div>
        </li>

        <li>
            <p class="caption"><span class="number">3</span> Read it later</p>

            <div class="picture" aria-hidden="true">
                <p class="picture-title">How to use</p>

                <div class="torn">
                    <div>
                        <span @class(['torn-day', 'text-red' => Manila::isRed($today)])>{{ $today->day }}</span>
                        <span class="torn-month">{{ $today->format('M Y') }}</span>
                    </div>
                    <div>
                        <p class="font-bold">Friend</p>
                        <p>Salamat, Onin. You helped me more than you know.</p>
                    </div>
                </div>
            </div>
        </li>
    </ol>

    {{-- Pausing needs the script, so the script shows this. --}}
    <button type="button" class="button invisible w-11 px-0" aria-label="Pause">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h2.5v14H7zM14.5 5H17v14h-2.5z" /></svg>
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M8 5l11 7-11 7z" /></svg>
    </button>
</section>
