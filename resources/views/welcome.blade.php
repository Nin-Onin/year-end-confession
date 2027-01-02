@use('App\Confessions\Confessions')

<x-layout has-footer>
    <div class="sides">
        <div>
            <h1 class="first-heading">Say what you never could.</h1>

            <p class="mt-5 max-w-[34rem]">Maybe it's a thank-you that's long overdue. A question you were too shy to ask. A secret you've carried alone. Or a hurt you hid behind a smile. All I can see is the name you make up, your words and when you sent them.</p>

            <div class="start">
                @if ($isOpen)
                    <x-go to="/name" class="button-main phone:w-full">Say it Anonymously</x-go>
                @else
                    <p class="w-full font-bold">{{ Confessions::CLOSED }}</p>
                @endif

                <a href="/mine" class="font-semibold tap tablet:hidden">My confessions</a>
            </div>
        </div>

        <x-how-to />
    </div>
</x-layout>
