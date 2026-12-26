@props(['email'])

{{-- Which Google account is logged in, and the way out. A long address breaks after the "@". --}}
<form method="post" action="/logout" {{ $attributes->class('account') }} data-log-out>
    @csrf
    <p>Logged in as <b><bdi>{{ Str::before($email, '@') }}@<wbr>{{ Str::after($email, '@') }}</bdi></b></p>
    <button type="submit" class="link">Log out</button>
</form>
