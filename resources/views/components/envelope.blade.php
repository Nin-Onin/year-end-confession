{{-- The red envelope for the white copy. The copy goes between its back and its front, so the
     two are separate. Together they look like a closed envelope. The slot is for the copy. It's
     a picture, so screen readers skip it. --}}
<div {{ $attributes->class('envelope') }} aria-hidden="true">
    <div class="envelope-back"></div>
    {{ $slot }}
    <div class="envelope-front">
        <svg viewBox="0 0 100 100" preserveAspectRatio="none">
            <path class="pocket" d="M0 0L50 46L100 0V100H0Z" />
            <path class="fold" d="M0 0L50 46L100 0" />
        </svg>
        <p>Onin</p>
    </div>
</div>
