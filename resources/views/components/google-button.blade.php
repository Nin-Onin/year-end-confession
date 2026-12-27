@use('App\Http\InAppBrowser')

@props(['to', 'newTab' => false])

@php
    $login = "/login/google?to={$to}";
    $isInsideAnApp = InAppBrowser::isUsedFor(request());
    $linkOut = InAppBrowser::linkOut(request(), $login);
@endphp

{{-- The way to Google's login (SPEC.md, sections 4 and 8). "to" is the page that opens
     after it. --}}
<div {{ $attributes }}>
    <p class="error" role="alert">{{ session('login_error') }}</p>

    @if ($linkOut || ! $isInsideAnApp)
        <a href="{{ $linkOut ?? $login }}" class="button button-google phone:w-full" @if ($linkOut) data-link-out @elseif ($newTab) target="_blank" @endif><img src="/google-g.webp" width="20" height="20" alt="">Continue with Google</a>
    @endif

    @if ($isInsideAnApp)
        <div role="status">
            {{-- With a link out, the script shows this only if no other browser opens. --}}
            <div @if ($linkOut) class="mt-5" hidden @endif>
                <p class="font-bold">To log in, open this page in Chrome or Safari.</p>
                <p class="mt-1">Google doesn't let people log in inside this app. Use the app's menu to open the page there, or copy the link.</p>
                {{-- Copying needs the script, so the script shows this button. --}}
                <button type="button" class="button {{ $linkOut ? 'button-second' : 'button-ink min-h-[3.75rem]' }} mt-4 tablet:min-w-40 phone:w-full" data-copy="{{ url('/') }}" hidden><span aria-live="polite">Copy link</span></button>
            </div>
        </div>
    @endif
</div>
