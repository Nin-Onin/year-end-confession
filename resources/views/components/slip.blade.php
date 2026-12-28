@use('App\Confessions\Manila')

@props([
    'from' => null,
    'date' => Manila::today(),
    'confession' => null,
    'messages' => null,
    'open' => null,
    'isForm' => false,
    'isExample' => false,
    'isCopy' => false,
    'isBlank' => false,
])

{{-- The slip that every page shows at another moment (SPEC.md, section 8).
     - "from" is the name that the sender picked.
     - "open" is the box to fill in now, "from" or "confession". With "is-form", what's in that
       box is a real input.
     - "is-example" is for the how-to animation. The box for the text is called the same as on
       Write there.
     - "is-copy" makes it the sender's pink copy. With "messages" it has everything that was sent
       under one name, each with its own date.
     - "is-blank" makes it a slip that nobody has touched yet.
     - If "confession" is false, there's no such box.
     The slot "with-from" is for what else is in the box with the name, and the other slot for
     more rows under the boxes. --}}
<div {{ $attributes->class(['slip', 'is-copy' => $isCopy]) }}>
    @if ($messages !== null)
        <x-slip-box label="Your anonymous name" class="slip-name" :content="$from" />

        <ul class="slip-list" role="list">
            @foreach ($messages as $sent)
                @php($time = Manila::time($sent->confessed_at))
                <li>
                    <x-slip-box class="slip-confession" :content="$sent->confession">
                        <x-slot:label><time datetime="{{ $time->toIso8601String() }}">{{ $time->format('j M Y, g:i A') }}</time></x-slot>
                    </x-slip-box>
                </li>
            @endforeach
        </ul>
    @else
        <div class="slip-row">
            <x-slip-box label="Your anonymous name" class="slip-from" :content="$from" :is-open="$open === 'from'" :is-field="$isForm && $open === 'from'">
                {{ $withFrom ?? '' }}
            </x-slip-box>

            <div class="slip-row slip-pair">
                <x-slip-box label="To" class="slip-to" :content="$isBlank ? '' : 'Onin'" />
                <x-slip-box label="Date" class="slip-date" :content="$isBlank ? '' : $date->format('j M Y')" />
            </div>
        </div>

        @if ($confession !== false)
            <x-slip-box :label="$isForm || $isExample ? 'Write your confession here' : 'Write your confession here'" class="slip-confession" :content="$confession" :is-open="$open === 'Write your confession here'" :is-field="$isForm && $open === 'Write your confession here'" />
        @endif
    @endif

    {{ $slot }}
</div>
