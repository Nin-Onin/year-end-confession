import { expect, test } from './site.js';

/*
 * Looks for what a person would notice at once: text that is cut off or hard to read,
 * buttons that overlap or are hard to tap, and pages that scroll sideways.
 */

/** The background of the page in each theme (SPEC.md, section 8). */
export const WALL = { light: 'rgb(221, 232, 228)', dark: 'rgb(17, 25, 38)' };

// Check 17, and both sides of each width where the layout changes.
export const WIDTHS = [320, 360, 390, 430, 699, 700, 768, 899, 900, 1024, 1440];
const PICTURES = [360, 1440];

/** Checks the page at each of these widths, in light and in dark, and saves pictures of it. */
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

    // The phone from playwright.config.js again.
    await page.emulateMedia({ colorScheme: 'light' });
    await page.setViewportSize({ width: 360, height: 640 });
}

/** Runs in the page. Returns everything that is wrong with it. */
function problems(wall) {
    const found = [];
    const width = document.documentElement.clientWidth;
    const describe = (element) => `<${element.localName}> ${(element.textContent.trim() || element.value || '').slice(0, 40)}`;
    // On a wide screen, the class "phone:sr-only" is switched off.
    const isForScreenReaders = (element) => element && getComputedStyle(element).position === 'absolute';
    const isShown = (element) =>
        element.getClientRects().length > 0 && !isForScreenReaders(element.closest('.sr-only, .phone\\:sr-only'));
    const all = [...document.querySelectorAll('body *')].filter(isShown);
    const controls = all.filter((element) => element.matches('a, button, summary, input, textarea'));
    const texts = all.filter((element) => element.matches('h1, h2, p, li, label, th, td, form span'));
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

    for (const number of all.filter((element) => element.matches('.day, .torn-day'))) {
        const text = document.createRange();
        text.selectNodeContents(number);

        if (new Set([...text.getClientRects()].map(({ top }) => top)).size > 1) {
            found.push(`breaks in two: ${describe(number)}`);
        }
    }

    for (const element of new Set([...withWords, ...controls])) {
        const { color, fontSize } = getComputedStyle(element);
        // iPhones zoom in on a box with smaller text.
        const smallest = element.matches('input, textarea') ? 16 : 14;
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

        if (height < 44) {
            found.push(`only ${height} px high: ${describe(control)}`);
        }
        // Check 5: nobody can edit or delete a confession. Pictures that aren't sent yet
        // are the only thing that can still be removed.
        if (control.localName !== 'textarea' && /edit|delete|remove/i.test(control.textContent) && !control.closest('[data-pictures]')) {
            found.push(`changes a confession: ${describe(control)}`);
        }

        for (const other of [...controls, ...texts]) {
            const area = other.getBoundingClientRect();
            // Two controls also need 8 px between them, or a thumb hits the wrong one.
            const gap = controls.includes(other) ? 7 : -1;
            const isTooClose =
                left < area.right + gap && right > area.left - gap && top < area.bottom + gap && bottom > area.top - gap;

            if (isTooClose && !control.contains(other) && !other.contains(control)) {
                found.push(`too close: ${describe(control)} and ${describe(other)}`);
            }
        }
    }

    return found;

    function colorBehind(element) {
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
