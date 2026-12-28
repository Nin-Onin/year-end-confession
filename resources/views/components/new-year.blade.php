{{-- The pop-up right after sending (SPEC.md, section 9): fireworks, and Onin's wish in front of
     them. new-year.js opens it, and app.css has the place, the color and the time of each
     firework. --}}
<div class="new-year" role="dialog" aria-modal="true" aria-labelledby="new-year" aria-describedby="thank-you" tabindex="-1" data-new-year hidden>
    {{-- One firework is two drawings, because its sparks fly out later than its rays. --}}
    <svg hidden>
        <symbol id="rays" viewBox="-50 -50 100 100">
            @for ($angle = 0; $angle < 360; $angle += 45)
                <path d="M7 0h29" transform="rotate({{ $angle }})" />
                <path d="M10 0h20" transform="rotate({{ $angle + 22.5 }})" />
            @endfor
        </symbol>
        <symbol id="sparks" viewBox="-50 -50 100 100">
            @for ($angle = 0; $angle < 360; $angle += 45)
                <path d="M40 0h3M47 0h2" transform="rotate({{ $angle }})" />
                <path d="M34 0h3M42 0h2" transform="rotate({{ $angle + 22.5 }})" />
                <path d="M24 0h6M36 0h2" transform="rotate({{ $angle + 11.25 }})" />
                <path d="M24 0h6M36 0h2" transform="rotate({{ $angle + 33.75 }})" />
            @endfor
        </symbol>
    </svg>

    <div class="sky" aria-hidden="true">
        @for ($i = 1; $i <= 9; $i++)
            <div class="firework"><svg><use href="#rays" /></svg><svg><use href="#sparks" /></svg></div>
        @endfor
    </div>

    <div class="wish">
        <h2 id="new-year">Happy New Year!</h2>
        <p id="thank-you">Thank you for being part of my 2026. It wouldn't have been the same without you.</p>
    </div>
</div>
