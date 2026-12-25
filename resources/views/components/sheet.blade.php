@use('App\Confessions\Manila')

@props(['day' => Manila::today()])

{{-- The calendar (SPEC.md, section 8). When a page is torn off, the leaf goes and the
     strip stays. The slot "foot" is for buttons that lie under the sheet on a phone. --}}
<div {{ $attributes->class('sheet') }}>
    <div class="strip"></div>
    <div class="leaf">
        <div class="page">
            <p class="date" aria-hidden="true">
                <span class="month">{{ $day->format('F Y') }}</span>
                <span @class(['day', 'text-red' => Manila::isRed($day)])>{{ $day->day }}</span>
            </p>

            {{ $slot }}
        </div>

        {{ $foot ?? '' }}
    </div>
</div>
