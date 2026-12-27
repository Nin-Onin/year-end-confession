/*
 * "Continue with Google" inside Messenger, Facebook and Instagram. Google refuses its login
 * there, so the link opens the phone's own browser. If none opens, the text under the button
 * says how to go on.
 */

const PATIENCE = 2500;

for (const link of document.querySelectorAll('[data-link-out]')) {
    const help = link.parentElement.querySelector('[role="status"] > [hidden]');

    link.addEventListener('click', (event) => {
        const timer = setTimeout(() => {
            help.hidden = false;
            help.scrollIntoView({ block: 'nearest' });
        }, PATIENCE);

        // This page is out of sight as soon as the other browser opens.
        document.addEventListener('visibilitychange', () => clearTimeout(timer), { once: true });

        // On an iPhone, Facebook follows such a link only when a script opens it.
        if (navigator.userAgent.includes('FBAN/FBIOS')) {
            event.preventDefault();
            window.open(link.href);
        }
    });
}
