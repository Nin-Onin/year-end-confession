@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout has-footer>
    <div class="sides">
        <div>
            <h1 class="first-heading">{{ Manila::welcomeHeading() }}</h1>

            <p class="mt-5 max-w-[34rem]">An acknowledgment, a question, a secret, even something that hurt. You pick the name Onin calls you. Onin also sees your Google name and email, and may contact you about your message.</p>

            <div class="start">
                @if ($isOpen)
                    <x-go to="/name" class="button-main phone:w-full">Message to Onin</x-go>
                @else
                    <p class="w-full font-bold">{{ Confessions::CLOSED }}</p>
                @endif

                <a href="/mine" class="font-semibold tap tablet:hidden">My confessions</a>
            </div>
        </div>

        <x-how-to>
            <form method="post" action="/logout" data-log-out>
                @csrf
                <button type="submit" class="link">Log out</button>
            </form>
        </x-how-to>
    </div>
</x-layout>
