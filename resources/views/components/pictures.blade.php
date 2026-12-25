@props(['pictures', 'size'])

{{-- The pictures that came with a confession. Tapping one opens it in full. --}}
@if ($pictures)
    <p {{ $attributes->class('flex flex-wrap gap-2') }}>
        @foreach ($pictures as $picture)
            <a href="/pictures/{{ $picture->id }}" class="min-h-11 min-w-11 p-0"><img
                src="/pictures/{{ $picture->id }}"
                width="{{ $picture->width }}"
                height="{{ $picture->height }}"
                alt="Picture {{ $loop->iteration }}"
                loading="lazy"
                class="block h-auto w-auto max-w-full {{ $size }}"
            ></a>
        @endforeach
    </p>
@endif
