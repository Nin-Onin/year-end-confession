/*
 * What happens right after sending (SPEC.md, section 9). The sender's own slip folds itself into a
 * paper plane, flies off and lands on a new slip, with Onin's thank-you. Under that, a quote types
 * itself. A clock counts the seconds, and show() draws what belongs to that moment. Without this
 * script, Sent opens right away.
 */

import { planFlight } from './flight';
import { between, easeIn, easeInOut, easeOut, part } from './motion';
import { BALANCE, LENGTH, createPaper } from './paper-plane';

// The table in the spec, in seconds. The right half of the paper folds a moment before the left.
const PAPER_LIFTS = [0, 0.55];
const CORNERS_FOLD = [[0.65, 1.1], [0.75, 1.2]];
const SIDES_FOLD = [[1.2, 1.6], [1.3, 1.7]];
const WINGS_OPEN = [1.7, 2.15];
const PLANE_LEAVES = [2.15, 3];
const SLIP_COMES = [2.75, 3.45];
const PLANE_LANDS = [3, 5.15];
const THANKS_FROM = 3.35;
const WORD_TAKES = 0.1;
const QUOTE_OPENS = 7;
const QUOTE_FROM = 7.6;
const LETTER_TAKES = 0.034;
// "I made it." comes slowly, one firm letter after the other.
const FIRM_LETTER_TAKES = 0.09;
// A breath after each part of a sentence.
const BREATHS = { ',': 0.25, '.': 0.5 };
const CARET_STAYS = 1.5;

// When the plane touches the slip, it gives way a little, in pixels and seconds.
const GIVES_WAY = 4;
const GIVES_WAY_FOR = 0.3;

// After a longer break, such as a look at another tab, it goes on where it was.
const LONGEST_FRAME = 0.1;
// The second tap of a double tap on "Yes, send it" comes sooner than this, in milliseconds.
const DOUBLE_TAP_TAKES = 400;

// What fits on the paper, in its own units.
const LINE_WIDTH = 212;
const LINE_HEIGHT = 22;
const LINES = 8;
// More than this many letters never fit on it.
const MOST_LETTERS = 1000;

/** Plays it with what was written on this slip, and goes on when the sender wants to. */
export function flyAway(written, confession) {
    const scene = document.querySelector('[data-answer]');
    const untouched = scene.cloneNode(true);
    const button = scene.querySelector('button');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const openedAt = performance.now();

    scene.hidden = false;

    const { show, arrange, end } = setUp(scene, written, confession);

    // Not "resize": then Safari still has the styles for the size from before.
    const turning = new ResizeObserver(() => {
        arrange();
        show(seconds);
    });

    let seconds = reducedMotion.matches ? end : 0;
    let lastFrameAt = openedAt;
    let frame = requestAnimationFrame(play);

    show(seconds);
    scene.focus();
    scene.querySelectorAll('.answer-scene, .slip').forEach((element) => turning.observe(element));

    return new Promise((goOn) => {
        scene.addEventListener('click', ({ target }) => {
            if (performance.now() - openedAt < DOUBLE_TAP_TAKES) {
                return;
            }

            if (button.contains(target)) {
                goOn();
            } else {
                // Nobody has to wait. A tap next to the button shows all of it at once.
                seconds = end;
            }
        });

        scene.addEventListener('keydown', (event) => {
            if (event.key === 'Tab') {
                // The page behind it is finished.
                event.preventDefault();
                button.focus();
            } else if (event.key === 'Escape') {
                goOn();
            } else if (['Enter', ' '].includes(event.key) && event.target === scene && !event.repeat) {
                event.preventDefault();

                if (seconds === end) {
                    goOn();
                } else {
                    scene.click();
                }
            }
        });

        // It stays on the screen until the next page is there. After that, Back has to find
        // the page without it, and ready to send again.
        window.addEventListener(
            'pagehide',
            () => {
                cancelAnimationFrame(frame);
                turning.disconnect();
                scene.replaceWith(untouched);
            },
            { once: true },
        );
    });

    function play(now) {
        seconds = Math.min(seconds + Math.min((now - lastFrameAt) / 1000, LONGEST_FRAME), end);
        lastFrameAt = now;
        show(seconds);

        if (seconds < end) {
            frame = requestAnimationFrame(play);
        }
    }
}

function setUp(scene, written, confession) {
    const slip = scene.querySelector('.slip');
    const trails = scene.querySelectorAll('.trail path');
    const print = scene.querySelector('.paper-print');

    printOn(print, confession);

    const drawPaper = createPaper(scene.querySelector('.plane'), print);
    const thanks = [...scene.querySelectorAll('.answer-thanks > *')].flatMap((line) => split(forEyes(line), /(\s+)/));
    const quoteBox = scene.querySelector('.answer-quote');
    const quote = forEyes(quoteBox.querySelector('p'));
    const shook = quote.querySelector('.shook');
    const letters = split(quote, '');
    const [typedAt, isSteadyAt, lastLetterAt] = timesOf(letters, quote.querySelector('em'));
    const end = lastLetterAt + CARET_STAYS;
    let flight;
    let hasLanded;

    arrange();

    return { arrange, show, end };

    /** Measures the page. The size of the paper and the way of the plane follow from that. */
    function arrange() {
        flight = planFlight(scene, written, slip, trails);
        hasLanded = false;
    }

    function show(seconds) {
        // After the landing, only words change. Slow phones have less to paint then.
        if (!hasLanded) {
            fly(seconds);
            hasLanded = seconds > PLANE_LANDS[1] + GIVES_WAY_FOR;
        }

        say(seconds);
    }

    /** The paper, the lines behind it, and the slip it lands on. */
    function fly(seconds) {
        const leaving = part(PLANE_LEAVES, seconds);
        const landing = part(PLANE_LANDS, seconds);
        const sinceTouch = seconds - between(...PLANE_LANDS, flight.touchesAfter);
        const gives = GIVES_WAY * Math.sin(Math.PI * part([0, GIVES_WAY_FOR], sinceTouch));
        const below = flight.slipComesFrom * (1 - easeOut(part(SLIP_COMES, seconds))) + gives;

        slip.style.transform = `translateY(${below.toFixed(2)}px)`;
        drawPaper(poseAt(seconds, leaving, landing, gives));
        flight.drawTrails(leaving, landing);
    }

    /** The thank-you and the quote. */
    function say(seconds) {
        thanks.forEach((word, i) => word.classList.toggle('is-in', seconds >= THANKS_FROM + i * WORD_TAKES));

        const typed = typedAt.filter((at) => at <= seconds).length;
        const isOpen = seconds >= QUOTE_OPENS && seconds < end;

        if (isOpen && !quoteBox.classList.contains('is-open')) {
            // On a very small screen, or with very large text, it's further down.
            quoteBox.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }

        quoteBox.classList.toggle('is-waiting', seconds < QUOTE_OPENS);
        quoteBox.classList.toggle('is-open', isOpen);
        shook.classList.toggle('is-shaking', seconds < isSteadyAt);
        letters.forEach((letter, i) => {
            letter.classList.toggle('is-typed', i < typed);
            letter.classList.toggle('has-caret', isOpen && i === typed - 1);
        });
    }

    /** How the paper lies on the screen. */
    function poseAt(seconds, leaving, landing, gives) {
        const { paper, plane } = flight.sizes;

        if (leaving === 0) {
            const opens = easeInOut(part(WINGS_OPEN, seconds));
            const shrinks = easeInOut(part([CORNERS_FOLD[0][0], WINGS_OPEN[1]], seconds));
            const { x, y, size } = flight.start(easeInOut(part(PAPER_LIFTS, seconds)), opens);

            return {
                x,
                y,
                size: size * between(1, 0.6, shrinks),
                center: between(LENGTH / 2, BALANCE, opens),
                pitch: 34 * opens,
                roll: -10 * opens,
                corners: CORNERS_FOLD.map((half) => easeInOut(part(half, seconds))),
                sides: SIDES_FOLD.map((half) => easeInOut(part(half, seconds))),
                wings: opens,
            };
        }

        if (leaving < 1) {
            const gone = easeIn(leaving);

            return {
                ...flight.leaves(leaving),
                size: between(0.6 * paper, 0.34 * paper, gone),
                pitch: between(34, 42, gone),
                roll: between(-10, -36, gone),
            };
        }

        const way = flight.lands(landing);
        // A moment before it lands, it lifts its nose. So its tail touches the slip first, and
        // then it lies down.
        const lifts = easeInOut(part([0.7, 0.84], landing));
        const liesDown = easeInOut(part([0.86, 1], landing));
        const heading = between(way.heading, between(82, 90, liesDown), lifts);
        const size = between(0.6 * plane, plane, part([0.35, 1], landing));
        const tailHangs = (LENGTH - BALANCE) * size * Math.max(Math.cos((heading * Math.PI) / 180), 0);

        return {
            x: way.x,
            y: way.y + gives - lifts * tailHangs,
            heading,
            size,
            pitch: -25,
            roll: between(-52, -65, easeInOut(part([0.55, 1], landing))),
        };
    }
}

/** When each letter of the quote is typed, when the voice is steady, and when all of it is there. */
function timesOf(letters, firm) {
    const typedAt = [];
    let at = QUOTE_FROM;
    let isSteadyAt;
    let mark;

    for (const letter of letters) {
        if (letter.textContent === ' ') {
            at += BREATHS[mark] ?? 0;
        } else if (letter.textContent !== "'") {
            mark = letter.textContent;
        }

        typedAt.push(at);

        if (firm.contains(letter)) {
            at += FIRM_LETTER_TAKES;
            isSteadyAt = at;
        } else {
            at += LETTER_TAKES;
        }
    }

    return [typedAt, isSteadyAt, at];
}

/** Writes the name and the first lines of the confession on the paper, as a typewriter would. */
function printOn(print, confession) {
    const name = print.querySelector('[data-name]');
    const words = print.querySelector('[data-words]');
    const [start, ...rest] = linesOf(name.textContent, name);

    name.textContent = rest.length > 0 ? `${start}…` : start;
    words.replaceChildren(
        ...linesOf(confession, words).map((line, i) => {
            const row = document.createElementNS(words.namespaceURI, 'tspan');

            row.setAttribute('x', words.getAttribute('x'));
            row.setAttribute('dy', i === 0 ? 0 : LINE_HEIGHT);
            row.textContent = line;

            return row;
        }),
    );
}

/** As much of this text as fits on the paper, in the font of this element. */
function linesOf(text, element) {
    const { fontSize, fontFamily } = getComputedStyle(element);
    const ruler = document.createElement('canvas').getContext('2d');
    // Measured and not counted, because an emoji is wider than a letter.
    const fits = (line) => ruler.measureText(line).width <= LINE_WIDTH;
    const lines = [];
    let line = '';

    ruler.font = `${fontSize} ${fontFamily}`;

    for (const word of text.trim().slice(0, MOST_LETTERS).split(/\s+/)) {
        const longer = `${line} ${word}`.trim();

        if (fits(longer)) {
            line = longer;

            continue;
        }

        if (line !== '') {
            lines.push(line);
            line = '';
        }

        // A word that's longer than a line goes on in the next one.
        for (const letter of word) {
            if (!fits(line + letter)) {
                lines.push(line);
                line = '';
            }

            line += letter;
        }
    }

    return [...lines, line].slice(0, LINES);
}

/** Leaves this text to people who see it. Screen readers get a copy that stays in one piece. */
function forEyes(text) {
    const whole = text.cloneNode(true);

    whole.classList.add('sr-only');
    text.after(whole);
    text.removeAttribute('id');
    text.setAttribute('aria-hidden', 'true');

    return text;
}

/** Puts each word or each letter into an element of its own, and returns them. */
function split(element, separator) {
    return [...element.childNodes].flatMap((node) => {
        if (node.nodeType !== Node.TEXT_NODE) {
            // The name stays in one piece. In the quote, "shook" has letters too.
            return separator === '' ? split(node, separator) : node;
        }

        const pieces = node.textContent.split(separator).map((piece) => {
            if (piece.trim() === '' && separator !== '') {
                return piece;
            }

            const span = document.createElement('span');

            span.textContent = piece;

            return span;
        });

        node.replaceWith(...pieces);

        return pieces.filter((piece) => typeof piece !== 'string');
    });
}
