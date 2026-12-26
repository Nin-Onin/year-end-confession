@use('App\Confessions\Confessions')
@use('App\Confessions\Manila')

<x-layout class="pb-0" has-footer>
    <div class="sides">
        <div>
            <h1 class="first-heading">{{ Manila::welcomeHeading() }}</h1>

            <p class="mt-5 max-w-[34rem]">A thank-you, a question, a secret, even something that hurt. You pick the name Onin calls you. Onin also sees your Google name and email, and may contact you about your message.</p>

            <div class="start">
                @if ($isOpen)
                    <x-go to="/name" class="button-main phone:w-full">Message to Onin</x-go>
                @else
                    <p class="w-full font-bold">{{ Confessions::CLOSED }}</p>
                @endif

                @if ($countdown = Manila::countdown())
                    <p class="tap font-semibold">{{ $countdown }}</p>
                @endif

                <a href="/mine" @class(['tap font-semibold tablet:hidden', 'ml-auto' => $countdown])>My confessions</a>
            </div>

            <x-account :email="$sender->email" class="mt-2 tablet:mt-4" />
        </div>

        <x-how-to />
    </div>

    <div class="facts">
        <section>
            <h2>What you can send</h2>
            <ul class="kinds" role="list">
                <li>Thought</li>
                <li>Question</li>
                <li>Opinion</li>
                <li>Admiration</li>
                <li>Displeasure</li>
                <li>Criticism</li>
            </ul>
        </section>

        {{-- The words and the order of Onin's own table. The Google account is the visitor's
             own one, because that's what Onin will see. --}}
        <section>
            <h2>What Onin sees</h2>
            <dl class="rows">
                <div>
                    <dt>Preferred Name</dt>
                    <dd>Friend</dd>
                </div>
                <div>
                    <dt>Google account</dt>
                    <dd>
                        @if ($sender->googleName !== null)
                            <bdi class="block">{{ $sender->googleName }}</bdi>
                        @endif
                        {{-- A long address breaks after the "@". --}}
                        <bdi>{{ Str::before($sender->email, '@') }}@<wbr>{{ Str::after($sender->email, '@') }}</bdi>
                    </dd>
                </div>
                <div>
                    <dt>Confession</dt>
                    <dd>Your message</dd>
                </div>
                <div>
                    <dt>Date Confessed</dt>
                    <dd>{{ Manila::time(now())->format('j M Y, g:i A') }}</dd>
                </div>
            </dl>
        </section>

        <section>
            <h2>Never asked for</h2>
            <ul class="rows never" role="list">
                <li><span>Phone number</span></li>
                <li><span>Location</span></li>
                <li><span>Contacts</span></li>
                <li><span>Files</span></li>
            </ul>
        </section>
    </div>
</x-layout>
