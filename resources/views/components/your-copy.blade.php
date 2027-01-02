@props(['to' => null])

{{-- The edge of the pink copy, which lies under the white one. In a picture it isn't a link. With
     "to", it's the sender's real copy, and a tap on it opens that page. --}}
@if ($to)
    <p class="your-copy"><span>Your copy</span> <a href="{{ $to }}">My confessions</a></p>
@else
    <p class="your-copy" aria-hidden="true"><span>Your copy</span> <b>My confessions</b></p>
@endif
