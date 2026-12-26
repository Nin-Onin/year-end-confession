<x-layout title="What Onin can see">
    <div class="sides has-end">
        <h1>What Onin can see</h1>

        {{-- The words of Onin's own table, and what the site never asks for. --}}
        <div class="seen">
            <section>
                <h2>What Onin sees</h2>
                <ul role="list">
                    <li>Preferred Name</li>
                    <li>Google account</li>
                    <li>Confession</li>
                    <li>Date Confessed</li>
                </ul>
            </section>

            <section>
                <h2>Never asked for</h2>
                <ul class="never" role="list">
                    <li><span>Phone number</span></li>
                    <li><span>Location</span></li>
                    <li><span>Contacts</span></li>
                    <li><span>Files</span></li>
                </ul>
            </section>
        </div>

        <div class="grid max-w-[34rem] gap-4">
            <p>Onin can see your Google name and email address, the name you picked, your message and when you sent it. The site shows them to nobody else. If you log in but don't send anything, Onin sees nothing.</p>

            <p>The site never gets your Google password, and it can't read your emails, contacts or files. It saves the ID number of your Google account, so it can show you your own confessions later.</p>

            <p>After you send a confession, you can't edit or delete it. Onin can't reply here, but may contact you about it. Nobody watches this page around the clock.</p>

            {{-- Each number has a line of its own, so it's easy to tap and to read out loud. --}}
            <p class="hotline">
                If you're in crisis or thinking about hurting yourself, please call the NCMH Crisis Hotline, open 24 hours a day:
                <span><a href="tel:1553">1553</a> (toll-free from landlines),</span>
                <span><a href="tel:+639190571553">0919-057-1553</a> (Smart/TNT) or</span>
                <span><a href="tel:+639178998727">0917-899-8727</a> (Globe/TM).</span>
                <span>In an emergency, call <a href="tel:911">911</a>.</span>
            </p>
        </div>
    </div>
</x-layout>
