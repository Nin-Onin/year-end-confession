{{-- Right after sending (SPEC.md, section 9): the sender's own note goes under the door, someone
     comes to it, and a yellow note slides back. answer.js puts the words in and opens it, and
     app.css moves it. --}}
<div class="answer" role="dialog" aria-modal="true" aria-label="A note slides back under the door" aria-describedby="answer" tabindex="-1" data-answer hidden>
    <div class="answer-door" aria-hidden="true">
        <div class="panel"></div>
        <div class="panel"></div>
        <p class="knocks"><span>Tok.</span> <span>Tok.</span> <span>Tok.</span></p>
    </div>
    <div class="light has-feet" aria-hidden="true"><span></span><span></span></div>

    <x-note class="answer-yours" aria-hidden="true"><p class="writing" data-yours></p></x-note>
    <x-note class="answer-note" is-yellow><p class="quote" id="answer" data-quote></p></x-note>

    <p class="answer-go" aria-hidden="true">Tap to go on</p>
</div>
