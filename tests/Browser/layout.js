import { expect, test } from './site.js';

/*
 * Looks for what a person would notice at once: text that is cut off or hard to read,
 * words that break in the middle, pictures that are squeezed, buttons that overlap or are
 * hard to tap, and pages that scroll sideways.
 */

/** The background of the page in each theme (SPEC.md, section 8). */
export const WALL = { light: 'rgb(255, 255, 255)', dark: 'rgb(19, 19, 19)' };

// Check 17, and both sides of each width where the layout changes.
export const WIDTHS = [320, 360, 390, 430, 699, 700, 768, 899, 900, 1024, 1440];
const PICTURES = [360, 1440];
// Where there's the least room for very large text.
const WIDTHS_WITH_LARGE_TEXT = [320, 360, 700, 900];

/**
 * Checks the page at each of these widths, in light and in dark, and with text at twice
 * its size (WCAG 2.2, 1.4.4). Saves pictures of it.
 */
export async function check(page, name) {
    const browser = test.info().project.name;

    for (const [theme, wall] of Object.entries(WALL)) {
        await page.emulateMedia({ colorScheme: theme });

        for (const width of WIDTHS) {
            await page.setViewportSize({ width, height: 640 });
            expect(await page.evaluate(problems, wall), `${name} at ${width} px in ${theme}`).toEqual([]);

            if (PICTURES.includes(width)) {
                const path = `test-results/screens/${name}-${width}-${theme}-${browser}.png`;
                await page.screenshot({ path, fullPage: true });
            }
        }
    }

    await page.emulateMedia({ colorScheme: 'light' });
    await setTextSize(page, '200%');

    for (const width of WIDTHS_WITH_LARGE_TEXT) {
        await page.setViewportSize({ width, height: 640 });
        expect(await page.evaluate(problems, WALL.light), `${name} at ${width} px with large text`).toEqual([]);
    }

    // The phone from playwright.config.js again.
    await setTextSize(page, '');
    await page.setViewportSize({ width: 360, height: 640 });
}

const setTextSize = (page, size) => page.evaluate((size) => (document.documentElement.style.fontSize = size), size);

/** Runs in the page. Returns everything that is wrong with it. */
function problems(wall) {
    const found = [];
    const width = document.documentElement.clientWidth;
    const describe = (element) => {
        const words = element.textContent.trim() || element.value || element.getAttribute('aria-label') || '';

        return `<${element.localName}> ${words.slice(0, 40)}`;
    };
    // On a wide screen, the class "phone:sr-only" is switched off.
    const isForScreenReaders = (element) => element && getComputedStyle(element).position === 'absolute';
    // The pop-up after sending lies over the whole page, and "Delete this?" on Onin's page
    // over the row under it.
    const popUp = document.querySelector('[role="dialog"]:not([hidden])');
    const question = document.querySelector('details[open].delete form');
    const isCovered = (element) => {
        if (popUp) {
            return !popUp.contains(element);
        }
        if (!question || element.contains(question) || question.contains(element)) {
            return false;
        }
        const [over, under] = [question, element].map((part) => part.getBoundingClientRect());

        return under.left < over.right && under.right > over.left && under.top < over.bottom && under.bottom > over.top;
    };
    const isShown = (element) =>
        element.checkVisibility() &&
        element.getClientRects().length > 0 &&
        !isForScreenReaders(element.closest('.sr-only, .phone\\:sr-only')) &&
        !isCovered(element);
    const all = [...document.querySelectorAll('body *')].filter(isShown);
    const controls = all.filter((element) => element.matches('a, button, summary, input, textarea'));
    const texts = all.filter((element) => element.matches('h1, h2, p, li, label, th, td, form span'));
    const pictures = all.filter((element) => element.matches('img'));
    const withWords = all.filter((element) => [...element.childNodes].some((node) => node.nodeType === 3 && /\S/.test(node.data)));

    // While someone writes, "Send to ONIN" floats above the page. At the end it's in its place.
    window.scrollTo(0, document.documentElement.scrollHeight);

    if (getComputedStyle(document.documentElement).backgroundColor !== wall) {
        found.push('the page is in the wrong theme');
    }
    if (document.documentElement.scrollWidth > width) {
        found.push(`the page scrolls sideways: ${document.documentElement.scrollWidth} px`);
    }
    if (controls.filter((control) => control.matches('.button-main')).length > 1) {
        found.push('more than one main button');
    }

    for (const element of [...controls, ...texts]) {
        const { left, right } = element.getBoundingClientRect();

        if (left < 0 || right > width) {
            found.push(`sticks out: ${describe(element)}`);
        }
        if (element.localName !== 'input' && element.scrollWidth > element.clientWidth + 1 && element.clientWidth > 0) {
            found.push(`cut off: ${describe(element)}`);
        }
    }

    for (const picture of pictures) {
        const { width, height } = picture.getBoundingClientRect();

        // More than a pixel away from its own shape.
        if (Math.abs(width - (height * picture.naturalWidth) / picture.naturalHeight) > 1) {
            found.push(`squeezed: a picture of ${picture.naturalWidth} by ${picture.naturalHeight} shows as ${width} by ${height}`);
        }
    }

    for (const element of withWords) {
        const broken = wordsIn(element).filter(isBroken).map(String);

        if (broken.length > 0) {
            found.push(`breaks in the middle: ${broken.join(', ')} in ${describe(element)}`);
        }
    }

    for (const element of new Set([...withWords, ...controls])) {
        const { color, fontSize } = getComputedStyle(element);
        // iPhones zoom in on a box with smaller text.
        const smallest = element.matches('input, textarea') ? 16 : 15;
        const contrast = contrastBetween(color, colorBehind(element));

        if (parseFloat(fontSize) < smallest) {
            found.push(`only ${fontSize} text: ${describe(element)}`);
        }
        if (contrast < 4.5) {
            found.push(`hard to read, contrast ${contrast.toFixed(2)}: ${describe(element)}`);
        }
    }

    for (const control of controls) {
        const { left, right, top, bottom, height } = control.getBoundingClientRect();
        // Buttons that share their lines, like the boxes of a slip, touch each other. So they
        // have to be bigger.
        const group = control.closest('.cells');

        if (height < (group ? 48 : 44)) {
            found.push(`only ${height} px high: ${describe(control)}`);
        }
        // Check 5: nobody can edit a confession, and only Onin's table can delete one.
        const change = control.closest('.confessions') ? /edit|remove/i : /edit|delete|remove/i;
        if (control.localName !== 'textarea' && change.test(control.textContent)) {
            found.push(`changes a confession: ${describe(control)}`);
        }

        for (const other of [...controls, ...texts]) {
            const area = other.getBoundingClientRect();
            // Two other controls need 8 px between them, or a thumb hits the wrong one.
            const isInTheGroup = group !== null && group === other.closest('.cells');
            const gap = controls.includes(other) && !isInTheGroup ? 7 : -1;
            const isTooClose =
                left < area.right + gap && right > area.left - gap && top < area.bottom + gap && bottom > area.top - gap;

            if (isTooClose && !control.contains(other) && !other.contains(control)) {
                found.push(`too close: ${describe(control)} and ${describe(other)}`);
            }
        }
    }

    return found;

    /**
     * The words and numbers in this element, up to the longest word of the site itself.
     * Longer ones, links and the ids in the tests' own texts may break.
     */
    function wordsIn(element) {
        const mustStayWhole = (word) =>
            word.replace(/[.,:?!]+$/, '').length <= 'confessions'.length && !word.includes('/');

        return [...element.childNodes]
            .filter((node) => node.nodeType === 3)
            .flatMap((node) =>
                [...node.data.matchAll(/[^\s-]+/g)]
                    .filter(([word]) => mustStayWhole(word))
                    .map(({ 0: word, index }) => {
                        const range = document.createRange();
                        range.setStart(node, index);
                        range.setEnd(node, index + word.length);

                        return range;
                    }),
            );
    }

    function isBroken(word) {
        return new Set([...word.getClientRects()].map(({ top }) => Math.round(top))).size > 1;
    }

    function colorBehind(element) {
        // The word on the envelope lies on a drawing.
        if (element.matches('.envelope-front p')) {
            return getComputedStyle(element.parentElement.querySelector('.pocket')).fill;
        }

        const { backgroundColor } = getComputedStyle(element);

        return backgroundColor === 'rgba(0, 0, 0, 0)' ? colorBehind(element.parentElement) : backgroundColor;
    }

    /** From 1 to 21, as WCAG counts it. */
    function contrastBetween(...colors) {
        const [darker, lighter] = colors
            .map((color) => color.match(/[\d.]+/g).map((part) => part / 255))
            .map((color) => color.map((part) => (part <= 0.04045 ? part / 12.92 : ((part + 0.055) / 1.055) ** 2.4)))
            .map(([red, green, blue]) => 0.2126 * red + 0.7152 * green + 0.0722 * blue)
            .sort((one, other) => one - other);

        return (lighter + 0.05) / (darker + 0.05);
    }
}
