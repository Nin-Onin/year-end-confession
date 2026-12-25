@props(['code', 'id' => 'code-to-copy'])

<p class="flex flex-wrap items-center gap-2 tablet:gap-x-6">
    <span class="flex flex-1 flex-wrap items-baseline gap-x-2 tablet:flex-none">{{ $slot }} <strong id="{{ $id }}" class="code">{{ $code }}</strong></span>
    {{-- Copying needs the script, so the script shows this button. --}}
    <button type="button" class="button min-w-24" data-copy="{{ $code }}" aria-describedby="{{ $id }}" hidden><span aria-live="polite">Copy</span></button>
</p>
