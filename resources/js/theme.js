/*
 * The sun and the moon: light or dark. The choice goes in a cookie, so the server sends
 * every next page in the right colors and nothing flashes (SPEC.md, section 8). Until
 * someone chooses, pages follow the phone's own setting.
 */

const A_YEAR = 365 * 24 * 60 * 60;

const root = document.documentElement;
const phoneIsDark = window.matchMedia('(prefers-color-scheme: dark)');
const buttons = [...document.querySelectorAll('[data-themes] button')];

for (const button of buttons) {
    button.addEventListener('click', () => {
        const hadFocus = document.activeElement === button;
        const isSecure = window.location.protocol === 'https:' ? '; secure' : '';

        root.dataset.theme = button.value;
        document.cookie = `theme=${button.value}; path=/; max-age=${A_YEAR}; samesite=lax${isSecure}`;
        markCurrent();

        // On a phone the other button takes this one's place, and the keyboard's.
        if (hadFocus && button.getClientRects().length === 0) {
            buttons.find((other) => other !== button).focus();
        }
    });
}

phoneIsDark.addEventListener('change', markCurrent);

// Back can show a page from memory, from before the last choice.
window.addEventListener('pageshow', () => {
    const [, choice] = document.cookie.match(/(?:^|; )theme=(light|dark)/) ?? [];

    if (choice) {
        root.dataset.theme = choice;
        markCurrent();
    }
});

markCurrent();
document.querySelector('[data-themes]')?.classList.remove('invisible');

function markCurrent() {
    const current = root.dataset.theme ?? (phoneIsDark.matches ? 'dark' : 'light');

    buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.value === current)));
}
