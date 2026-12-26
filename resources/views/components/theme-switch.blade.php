{{-- One button: a moon on a light page and a sun on a dark one. Switching needs the script,
     so the script shows this. The label is for screen readers. --}}
<button type="button" class="theme-switch invisible" aria-label="Dark" data-theme-switch>
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" hidden>
        <circle cx="12" cy="12" r="4.5" />
        <path d="M12 1v3M12 20v3M1 12h3M20 12h3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1" />
    </svg>
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20.9 13.6A9 9 0 1 1 10.4 3.1a7.5 7.5 0 0 0 10.5 10.5z" />
    </svg>
</button>
