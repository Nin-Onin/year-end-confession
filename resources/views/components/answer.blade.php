@props(['from'])

{{-- Right after sending (SPEC.md, section 9): the white slip goes under Onin's door, someone comes
     to it, and a note slides back. answer.js puts the words in and opens it, and app.css moves
     it. --}}
<div class="answer" role="dialog" aria-modal="true" aria-label="A note slides back under the door" aria-describedby="answer" tabindex="-1" data-answer hidden>
    <div class="door" aria-hidden="true">
        <div></div>
        <div></div>
        <p class="knocks"><span>Tok.</span> <span>Tok.</span> <span>Tok.</span></p>
    </div>
    <div class="door-light" aria-hidden="true"><span></span><span></span></div>

    <div class="answer-yours" aria-hidden="true">
        <x-slip :$from>
            <x-slot:confession><span data-yours></span></x-slot>
        </x-slip>
    </div>

    <p class="answer-note" id="answer" data-quote></p>

    <p class="answer-go" aria-hidden="true">Tap to go on</p>
</div>
