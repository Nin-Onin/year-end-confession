@props(['to'])

{{-- A button that opens another page. It's a link, so the address stays clean. --}}
<a href="{{ $to }}" {{ $attributes->class('button') }}>{{ $slot }}</a>
