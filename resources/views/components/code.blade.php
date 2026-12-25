@props(['label', 'code', 'id' => 'code-to-copy'])

<p class="flex flex-wrap items-center gap-x-4 gap-y-2">
    <span>{{ $label }} <strong id="{{ $id }}" class="whitespace-nowrap">{{ $code }}</strong></span>
    {{-- Copying needs the script, so the script shows this button. --}}
    <button type="button" data-copy="{{ $code }}" aria-describedby="{{ $id }}" hidden><span aria-live="polite">Copy</span></button>
</p>
