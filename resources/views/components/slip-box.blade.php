@props(['label', 'content' => null, 'isOpen' => false, 'isField' => false])

@once
    @push('fonts')
        <link rel="preload" href="{{ Vite::asset('node_modules/@fontsource/courier-prime/files/courier-prime-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @endpush
@endonce

{{-- One box of a slip: its label, and under it what someone typed. An empty box waits, unless
     it's the open one. With "is-field" the content is a real input, and a tap anywhere in the
     box is a tap on it. The slot is for what else is in the box, such as an error. The content
     isn't the slot, because Blade drops the spaces and line breaks around that. --}}
<div {{ $attributes->class([
    'slip-box',
    'slip-field' => $isField,
    'is-open' => $isOpen,
    'is-waiting' => ! $isOpen && ! $isField && blank($content),
]) }}>
    @if ($isField)
        <label>
            <span class="slip-label">{{ $label }}</span>
            {{ $content }}
        </label>
    @else
        <p class="slip-label">{{ $label }}</p>
        <p class="slip-text" dir="auto">{{ $content }}</p>
    @endif

    {{ $slot }}
</div>
