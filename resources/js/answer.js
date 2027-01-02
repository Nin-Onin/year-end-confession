/*
 * What happens right after sending (SPEC.md, section 9): the sender's own note goes under the
 * door, someone comes to it, and a yellow note slides back. app.css moves it all. Without this
 * script, Sent opens straight away, and the yellow note is there too.
 */

const TAKES = 9000;
// The second tap of a double tap on "Let it go" comes sooner than this.
const DOUBLE_TAP_TAKES = 400;
// Only the first lines fit on the note that slides away.
const ENOUGH = 300;

const scene = document.querySelector('[data-answer]');

/** Shows it, and goes on when it's over. A tap or a key ends it sooner. */
export function slideUnderTheDoor(words, quote) {
    const openedAt = performance.now();

    scene.querySelector('[data-yours]').textContent = words.trim().slice(0, ENOUGH);
    scene.querySelector('[data-quote]').textContent = quote;
    scene.hidden = false;
    // What the phone's own bars leave of the screen. No unit in CSS knows that on iOS 15.
    scene.style.setProperty('--high', `${scene.clientHeight}px`);
    scene.focus();

    return new Promise((goOn) => {
        const timer = setTimeout(goOn, TAKES);
        const endSooner = () => {
            if (performance.now() - openedAt > DOUBLE_TAP_TAKES) {
                goOn();
            }
        };

        scene.addEventListener('click', endSooner);
        scene.addEventListener('keydown', (event) => {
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
                scene.hidden = true;
            },
            { once: true },
        );
    });
}
