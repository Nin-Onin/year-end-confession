/*
 * The light switch beside the door. The choice goes in a cookie, so the server sends every next
 * page in the right colors and nothing flashes (SPEC.md, section 8). Until someone chooses,
 * pages follow the phone's own setting.
 */

const A_YEAR = 365 * 24 * 60 * 60;

const button = document.querySelector('[data-theme-switch]');

if (button) {
    setUp(button);
}

function setUp(button) {
    const root = document.documentElement;
    const phoneIsDark = window.matchMedia('(prefers-color-scheme: dark)');
    const label = button.querySelector('span');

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

    /** Says what a tap would do, and paints the top of the phone's browser like the door. */
    function offerTheOther() {
        label.textContent = isDark() ? 'Lights on' : 'Lights off';
        button.classList.toggle('is-off', isDark());

        for (const meta of document.querySelectorAll('[name="theme-color"]')) {
            meta.content = getComputedStyle(root).getPropertyValue('--door').trim();
        }
    }
}
