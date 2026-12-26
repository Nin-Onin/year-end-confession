/*
 * The how-to animation on Welcome (SPEC.md, section 9). A clock counts the seconds, and
 * app.css shows what belongs to that moment. With reduced motion on, the clock stands
 * still, and app.css shows the three steps as still pictures.
 */

// The table in the spec, in seconds.
const LENGTH = 13;
const MOMENTS = [
    { at: 0, step: 1 },
    { at: 3.5, step: 2 },
    // The envelope comes, the white copy slides into it, and the envelope goes.
    { at: 7, step: 2, does: 'come' },
    { at: 7.8, step: 2, does: 'slide' },
    { at: 8.5, step: 3, does: 'go' },
    { at: 9.2, step: 3 },
];
const TYPING = [
    { step: 1, from: 0.4, to: 1.8 },
    { step: 2, from: 3.9, to: 6.3 },
];

// It plays only while at least half of it is on the screen. When it's taller than the screen,
// as with very large text on a phone, it plays while it fills at least half of the screen.
const ENOUGH = 0.5;
const LOOK_AGAIN_AT = [0.1, 0.2, 0.3, 0.4, ENOUGH];
// After a longer break, such as a look at another tab, it goes on where it was.
const LONGEST_FRAME = 0.1;

const howTo = document.querySelector('[data-how-to]');

if (howTo) {
    setUp(howTo);
}

function setUp(howTo) {
    const slip = howTo.querySelector('.how-to-slip');
    const pictures = howTo.querySelectorAll('.picture');
    const button = howTo.querySelector('button');
    const [pauseIcon, playIcon] = button.children;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const typing = TYPING.map(({ step, from, to }) => {
        const typed = pictures[step - 1].querySelector('.typed');
        const rest = pictures[step - 1].querySelector('.rest');

        return { typed, rest, words: typed.textContent, from, to };
    });

    let seconds = 0;
    let moment;
    let frame;
    let lastFrameAt;
    let isPaused = false;
    let isOnScreen = false;

    button.addEventListener('click', () => {
        isPaused = !isPaused;
        button.setAttribute('aria-label', isPaused ? 'Play' : 'Pause');
        pauseIcon.toggleAttribute('hidden', isPaused);
        playIcon.toggleAttribute('hidden', !isPaused);
        playOrStop();
    });

    reducedMotion.addEventListener('change', playOrStop);

    new IntersectionObserver(
        (changes) => {
            const { intersectionRatio, intersectionRect } = changes.pop();

            isOnScreen = intersectionRatio >= ENOUGH || intersectionRect.height >= ENOUGH * window.innerHeight;
            playOrStop();
        },
        { threshold: LOOK_AGAIN_AT },
    ).observe(slip);

    show();
    button.classList.remove('invisible');

    function playOrStop() {
        const isPlaying = isOnScreen && !isPaused && !reducedMotion.matches;

        // This class also stops what app.css is moving right now.
        howTo.classList.toggle('is-playing', isPlaying);
        cancelAnimationFrame(frame);
        lastFrameAt = undefined;

        if (isPlaying) {
            frame = requestAnimationFrame(play);
        }
    }

    function play(now) {
        const passed = (now - (lastFrameAt ?? now)) / 1000;

        lastFrameAt = now;
        seconds = (seconds + Math.min(passed, LONGEST_FRAME)) % LENGTH;
        show();
        frame = requestAnimationFrame(play);
    }

    /** Shows the moment that the clock is at. */
    function show() {
        const current = MOMENTS.filter(({ at }) => at <= seconds).pop();

        if (moment !== current) {
            moment = current;
            howTo.dataset.step = current.step;
            howTo.dataset.does = current.does ?? '';
        }

        for (const { typed, rest, words, from, to } of typing) {
            const part = Math.min(Math.max((seconds - from) / (to - from), 0), 1);
            const letters = Math.round(part * words.length);

            // The letters that are still to come keep their place on the line.
            if (letters !== typed.textContent.length) {
                typed.textContent = words.slice(0, letters);
                rest.textContent = words.slice(letters);
            }
        }
    }
}
