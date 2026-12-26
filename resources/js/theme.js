/*
 * The moon or the sun: one button for dark and light. The choice goes in a cookie, so the
 * server sends every next page in the right colors and nothing flashes (SPEC.md, section 8).
 * Until someone chooses, pages follow the phone's own setting.
 */

const A_YEAR = 365 * 24 * 60 * 60;

const button = document.querySelector('[data-theme-switch]');

if (button) {
    setUp(button);
}

function setUp(button) {
    const root = document.documentElement;
    const phoneIsDark = window.matchMedia('(prefers-color-scheme: dark)');
    const [sun, moon] = button.children;

    button.addEventListener('click', () => {
        const choice = isDark() ? 'light' : 'dark';
        const isSecure = window.location.protocol === 'https:' ? '; secure' : '';

        root.dataset.theme = choice;
        document.cookie = `theme=${choice}; path=/; max-age=${A_YEAR}; samesite=lax${isSecure}`;
        offerTheOther();
    });

    phoneIsDark.addEventListener('change', offerTheOther);

    // Back can show a page from memory, from before the last choice.
    window.addEventListener('pageshow', () => {
        const [, choice] = document.cookie.match(/(?:^|; )theme=(light|dark)/) ?? [];

        if (choice) {
            root.dataset.theme = choice;
            offerTheOther();
        }
    });

    offerTheOther();
    button.classList.remove('invisible');

    function isDark() {
        return (root.dataset.theme ?? (phoneIsDark.matches ? 'dark' : 'light')) === 'dark';
    }

    /** Shows the sign of the theme that a tap would turn on. */
    function offerTheOther() {
        button.setAttribute('aria-label', isDark() ? 'Light' : 'Dark');
        sun.toggleAttribute('hidden', !isDark());
        moon.toggleAttribute('hidden', isDark());
    }
}
