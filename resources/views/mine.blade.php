@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout title="My confessions">
    <x-sheet class="centered no-sheet-on-phone">
        <h1>My confessions</h1>

        @if ($sender === null)
            <p class="mt-3">Log in to read what you sent.</p>
            <x-google-button to="mine" class="mt-5" />
        @else
            <x-account :email="$sender->email" class="mt-3" />

            @if ($confessions->isNotEmpty())
                <ul class="mt-4 grid gap-4">
                    @foreach ($confessions as $sent)
                        @php($time = Manila::time($sent->confessed_at))
                        <li class="torn">
                            <time datetime="{{ $time->toDateString() }}">
                                <span @class(['torn-day', 'text-red' => Manila::isRed($time)])>{{ $time->day }}</span>
                                <span class="torn-month">{{ $time->format('M Y') }}</span>
                            </time>
                            <div>
                                <p class="font-bold"><bdi>{{ $sent->preferred_name }}</bdi></p>
                                <p class="whitespace-pre-wrap" dir="auto">{{ $sent->confession }}</p>
                                <p class="mt-1 text-soft"><time datetime="{{ $time->toIso8601String() }}">{{ $time->format('g:i A') }}</time></p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4">Nothing sent with this account yet.</p>

                @if ($isOpen)
                    <x-go to="/name" class="button-main mt-5 phone:w-full">Message to Onin</x-go>
                @else
                    <p class="mt-5 font-bold">{{ Confessions::CLOSED }}</p>
                @endif
            @endif
        @endif
    </x-sheet>
</x-layout>
