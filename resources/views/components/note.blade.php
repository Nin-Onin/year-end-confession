@use('App\Confessions\Manila')

@props(['text' => null, 'name' => null, 'at' => null, 'isYellow' => false, 'isTaped' => false])

@once
    @push('fonts')
        <link rel="preload" href="{{ Vite::asset('node_modules/@fontsource/shantell-sans/files/shantell-sans-latin-500-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @endpush
@endonce

{{-- A note on the door (SPEC.md, section 8). White paper is from the sender, and the yellow one is
     from Onin. With "text" it's a confession: the words, the made-up name under them, and when it was
     sent. Without it, the slot is for anything else that belongs on paper. --}}
<div {{ $attributes->class(['note', 'is-yellow' => $isYellow, 'is-taped' => $isTaped]) }}>
    @if ($text !== null)
        <p class="writing" dir="auto">{{ $text }}</p>
    @endif

    @if ($name !== null)
        <p class="signature">
            <bdi>{{ $name }}</bdi>
            @if ($at !== null)
                @php($time = Manila::time($at))
                <time datetime="{{ $time->toIso8601String() }}">{{ $time->format('j M Y, g:i A') }}</time>
            @endif
        </p>
    @endif

    {{ $slot }}
</div>
