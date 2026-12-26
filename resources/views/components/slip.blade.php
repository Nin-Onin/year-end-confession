@use('App\Confessions\Manila')

@props([
    'from' => null,
    'date' => Manila::today(),
    'confession' => null,
    'open' => null,
    'isCopy' => false,
])

@once
    @push('fonts')
        <link rel="preload" href="{{ Vite::asset('node_modules/@fontsource/courier-prime/files/courier-prime-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @endpush
@endonce

{{-- The slip that every page shows at another moment (SPEC.md, section 8). "open" is the box
     to fill in now, "from" or "confession". Any other box without something in it waits.
     "is-copy" makes it the sender's pink copy. The slot is for more rows under the boxes. --}}
<div {{ $attributes->class(['slip', 'is-copy' => $isCopy]) }}>
    <div class="slip-row">
        <div @class(['slip-box slip-from', 'is-open' => $open === 'from', 'is-waiting' => $open !== 'from' && blank($from)])>
            <p class="slip-label">From</p>
            <p class="slip-text">{{ $from }}</p>
        </div>

        <div class="slip-row slip-pair">
            <div class="slip-box slip-to">
                <p class="slip-label">To</p>
                <p class="slip-text">Onin</p>
            </div>
            <div class="slip-box slip-date">
                <p class="slip-label">Date</p>
                <p class="slip-text">{{ $date->format('j M Y') }}</p>
            </div>
        </div>
    </div>

    <div @class(['slip-box slip-confession', 'is-open' => $open === 'confession', 'is-waiting' => $open !== 'confession' && blank($confession)])>
        <p class="slip-label">Confession</p>
        <p class="slip-text">{{ $confession }}</p>
    </div>

    {{ $slot }}
</div>
