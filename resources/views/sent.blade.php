@use('App\Confessions\Confessions')

<x-layout title="Sent to ONIN">
    <div class="sides has-end">
        <div>
            <h1>Sent to ONIN.</h1>

            <p class="mt-5">As <bdi>{{ $name }}</bdi>, <time datetime="{{ $sentAt->toIso8601String() }}" class="inline-block">{{ $sentAt->format('j M Y, g:i A') }}.</time></p>

            <p class="mt-5">Onin may contact you at <span class="address"><b><bdi>{{ Str::before($email, '@') }}@<wbr>{{ Str::after($email, '@') }}</bdi></b>.</span></p>
            <p class="mt-2 max-w-[34rem]">To read it later, log in with the same Google account and open My confessions.</p>
        </div>

        {{-- The white copy goes to Onin, and the pink one stays. Right after sending, the white
             one slides into the envelope, once (SPEC.md, section 9). --}}
        <div class="copies">
            <x-envelope>
                @if ($isNew)
                    <div class="white-copy">
                        <x-slip :from="$name" :date="$sentAt" :confession="$confession ?? false" />
                    </div>
                @endif
            </x-envelope>

            <x-slip :from="$name" :date="$sentAt" :confession="$confession ?? false" is-copy>
                <x-your-copy to="/mine" />
            </x-slip>
        </div>

        <div class="flex flex-wrap gap-x-6 gap-y-3.5">
            @if ($isOpen)
                <x-go to="/write" class="button-main phone:w-full">Write another</x-go>
            @else
                <p class="w-full font-bold">{{ Confessions::CLOSED }}</p>
            @endif
            <x-go to="/mine" class="button-second phone:w-full phone:justify-start">My confessions</x-go>
        </div>
    </div>
</x-layout>
