@props(['email'])

{{-- Which Google account is logged in, and the way out. --}}
<form method="post" action="/logout" {{ $attributes->class('flex flex-wrap items-center gap-x-4') }} data-log-out>
    @csrf
    <p class="min-w-0">Logged in as <b><bdi>{{ $email }}</bdi></b></p>
    <button type="submit" class="link">Log out</button>
</form>
