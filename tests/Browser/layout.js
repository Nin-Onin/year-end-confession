import { expect, test } from './site.js';

/*
 * Looks for what a person would notice at once: text that is cut off, buttons that
 * overlap or are hard to tap, and pages that scroll sideways.
 */

/** Checks the page at each of these widths, and saves a picture of the last one. */
export async function check(page, name, widths = [320, 360]) {
    for (const width of widths) {
        await page.setViewportSize({ width, height: 640 });
        expect(await page.evaluate(problems), `${name} at ${width} px`).toEqual([]);
    }

    // Check 5: nobody can edit or delete a confession. Pictures that aren't sent yet
    // are the only thing that can still be removed.
    for (const control of await page.locator(':is(a, button, summary, input):not([data-pictures] *)').all()) {
        await expect(control).not.toContainText(/edit|delete|remove/i);
    }

    const browser = test.info().project.name;
    await page.screenshot({ path: `test-results/screens/${name}-${browser}.png`, fullPage: true });
}

/** Runs in the page. Returns what sticks out, is cut off, overlaps, touches or is hard to tap. */
function problems() {
    const found = [];
    const width = document.documentElement.clientWidth;
    const describe = (element) => `<${element.localName}> ${(element.textContent.trim() || element.value || '').slice(0, 40)}`;
    // On a wide screen, the class "sr-only" can be switched off again.
    const isForScreenReaders = (element) => element && getComputedStyle(element).position === 'absolute';
    const isShown = (element) => element.getClientRects().length > 0 && !isForScreenReaders(element.closest('.sr-only'));
    const controls = [...document.querySelectorAll('a, button, summary, input, textarea')].filter(isShown);
    const texts = [...document.querySelectorAll('h1, h2, p, li, label, th, td, form span')].filter(isShown);

    if (document.documentElement.scrollWidth > width) {
        found.push(`the page scrolls sideways: ${document.documentElement.scrollWidth} px`);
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

    for (const control of controls) {
        const { left, right, top, bottom, height } = control.getBoundingClientRect();

        if (height < 44) {
            found.push(`only ${height} px high: ${describe(control)}`);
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
}
