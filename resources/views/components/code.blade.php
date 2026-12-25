@props(['code', 'id' => 'code-to-copy'])

<p class="flex items-center justify-between gap-4 tablet:justify-start tablet:gap-6">
    <span class="flex min-w-0 flex-wrap items-baseline gap-x-2">{{ $slot }} <strong id="{{ $id }}" class="code">{{ $code }}</strong></span>
    {{-- Copying needs the script, so the script shows this button. --}}
    <button type="button" class="button min-w-24" data-copy="{{ $code }}" aria-describedby="{{ $id }}" hidden><span aria-live="polite">Copy</span></button>
</p>
