@use('App\Http\InAppBrowser')

@props(['to', 'newTab' => false])

{{-- The way to Google's login (SPEC.md, sections 4 and 8). "to" is the page that opens
     after it. --}}
<div {{ $attributes }}>
    <p class="error" role="alert">{{ session('login_error') }}</p>

    @if (InAppBrowser::isUsedFor(request()))
        @php($chrome = InAppBrowser::linkToChrome(request()))

        <p class="font-bold">To log in, open this page in Chrome or Safari.</p>
        @if ($chrome)
            <x-go :to="$chrome" class="button-main my-4 phone:w-full">Open in Chrome</x-go>
            <p class="mt-1">Google doesn't let people log in inside this app. If the button doesn't work, use the app's menu, or copy the link.</p>
        @else
            <p class="mt-1">Google doesn't let people log in inside this app. Use the app's menu to open the page there, or copy the link.</p>
        @endif
        {{-- Copying needs the script, so the script shows this button. --}}
        <button type="button" class="button {{ $chrome ? 'button-second phone:justify-start' : 'button-ink min-h-[3.75rem]' }} mt-4 tablet:min-w-40 phone:w-full" data-copy="{{ url('/') }}" hidden><span aria-live="polite">Copy link</span></button>
    @else
        <a href="/login/google?to={{ $to }}" class="button button-google phone:w-full" @if ($newTab) target="_blank" @endif><img src="/google-g.webp" width="20" height="20" alt="">Continue with Google</a>
    @endif
</div>
