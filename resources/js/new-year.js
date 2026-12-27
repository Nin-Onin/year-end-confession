/*
 * The pop-up right after sending: fireworks, "Happy New Year!" and a thank-you (SPEC.md,
 * section 9). app.css moves it. Without this script, Sent opens straight away.
 */

const TAKES = 4800;
// The second tap of a double tap on "Yes, send it" comes sooner than this.
const DOUBLE_TAP_TAKES = 400;

const popUp = document.querySelector('[data-new-year]');

/** Shows it, and goes on when it's over. A tap or a key ends it sooner. */
export function wishHappyNewYear() {
    const openedAt = performance.now();

    popUp.hidden = false;
    popUp.focus();

    return new Promise((goOn) => {
        const timer = setTimeout(goOn, TAKES);
        const endSooner = () => {
            if (performance.now() - openedAt > DOUBLE_TAP_TAKES) {
                goOn();
            }
        };

        popUp.addEventListener('click', endSooner);
        popUp.addEventListener('keydown', (event) => {
            if (['Escape', 'Enter', ' '].includes(event.key) && !event.repeat) {
                endSooner();
            } else if (event.key === 'Tab') {
                // The page behind it is finished.
                event.preventDefault();
            }
        });

        // It stays on the screen until the next page is there. After that, Back has to find
        // the page without it.
        window.addEventListener(
            'pagehide',
            () => {
                clearTimeout(timer);
                popUp.hidden = true;
            },
            { once: true },
        );
    });
}
