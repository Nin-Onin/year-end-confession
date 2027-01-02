@use('App\Confessions\Manila')

@props(['from'])

{{-- Right after sending (SPEC.md, section 9): the sender's slip folds itself into a paper plane,
     flies off and lands on Onin's thank-you. answer.js plays it. --}}
<div class="answer" role="dialog" aria-modal="true" aria-labelledby="thanks" aria-describedby="thanks-for quote" tabindex="-1" data-answer hidden>
    <div class="answer-scene">
        <svg class="trail" aria-hidden="true"><path /><path /></svg>

        <div class="slip">
            <div class="slip-box answer-thanks">
                <h2 id="thanks"><span>Thank you</span> <bdi>{{ $from }}</bdi></h2>
                <p id="thanks-for">for finally hitting send on what your heart kept saving as a draft, because it landed safely, it was truly felt, and it matters more than you know.</p>
            </div>

            <div class="slip-box answer-quote">
                <p class="slip-text" id="quote">The voice that <span class="shook">shook</span> while telling the truth is the same one that can someday say, <em>'I made it.'</em> Start scared, stay true, and don't stop until your dream knows your name.</p>
            </div>

            <button type="button" class="button button-main">See your copy</button>
        </div>

        {{-- The sheet of paper. paper-plane.js folds it, with this printed on it. --}}
        <svg class="plane" aria-hidden="true">
            <defs>
                <g id="slip-print" class="paper-print">
                    <path d="M-120 58H120M-120 110H120M0 58V110" />
                    <text class="paper-label" x="-106" y="23">Your anonymous name</text>
                    <text x="-106" y="46" data-name>{{ $from }}</text>
                    <text class="paper-label" x="-106" y="76">To</text>
                    <text x="-106" y="99">Onin</text>
                    <text class="paper-label" x="14" y="76">Date</text>
                    <text x="14" y="99">{{ Manila::today()->format('j M Y') }}</text>
                    <text class="paper-label" x="-106" y="131">Write your confession here</text>
                    <text class="paper-words" x="-106" y="155" data-words></text>
                </g>
            </defs>
        </svg>
    </div>
</div>
