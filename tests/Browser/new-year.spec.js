import { button, expect, newYear, send, sentHeading, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, section 9, and check 33: the pop-up right after a confession is saved. Two other
 * files cover someone who leaves halfway (back-button.spec.js) and a confession that isn't
 * saved (nothing-is-lost.spec.js).
 */

const THANKS = 'Thank you for being part of my 2026.';
/** How long new-year.js shows it. */
const TAKES = 4800;

const greeting = (page) => newYear(page).getByRole('heading', { name: 'Happy New Year!' });
const thanks = (page) => newYear(page).getByText(THANKS);

/** Sends something. The next page never comes, so the pop-up stays, and there's time to look at it. */
async function sendAndStay(page) {
    await page.route('**/sent', (route) => route.fulfill({ status: 204 }));
    await writeAs(page, 'Secret Admirer');
    await send(page, unique());
    await expect(newYear(page)).toBeVisible();
}

test('check 33: once it is saved, the fireworks come up, and then Sent opens by itself', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await send(page, text);

    await expect(newYear(page)).toBeVisible();
    const start = Date.now();
    expect(await savedRows(text)).toHaveLength(1);
    // Nothing of the page behind it is left to see or to tap.
    expect(await newYear(page).boundingBox()).toEqual({ x: 0, y: 0, width: 360, height: 640 });
    await expectBothTexts(page);

    await expect(sentHeading(page)).toBeVisible();
    // Not before people could read it.
    expect(Date.now() - start).toBeGreaterThan(TAKES - 800);
});

test('a tap or a key ends it sooner', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');

    for (const endIt of [
        () => page.touchscreen.tap(180, 40),
        () => page.keyboard.press('Escape'),
        () => page.keyboard.press('Enter'),
        () => page.keyboard.press('Space'),
    ]) {
        await send(page, unique());
        await expect(newYear(page)).toBeVisible();
        const start = Date.now();
        await page.waitForTimeout(450);
        await endIt();
        await expect(sentHeading(page), String(endIt)).toBeVisible();
        expect(Date.now() - start, String(endIt)).toBeLessThan(TAKES - 800);
        await button(page, 'Write another').tap();
    }
});

test('a double tap on "Yes, send it", a key that is held down and Tab do not end it', async ({ page }) => {
    await page.route('**/sent', (route) => route.fulfill({ status: 204 }));
    const opensSent = page.waitForRequest('**/sent').then(() => Date.now());
    await writeAs(page, 'Secret Admirer');
    // In the same moment as it opens.
    await page.locator('[data-new-year]').evaluate((popUp) => {
        new MutationObserver(() => {
            popUp.click();
            popUp.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter' }));
        }).observe(popUp, { attributeFilter: ['hidden'] });
    });

    await send(page, unique());
    await expect(newYear(page)).toBeVisible();
    const start = Date.now();
    await page.waitForTimeout(450);
    await newYear(page).evaluate((popUp) => popUp.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', repeat: true })));

    // The keyboard stays in it, away from the page that is finished.
    await expect(newYear(page)).toBeFocused();
    await page.keyboard.press('Tab');
    await page.keyboard.press('Shift+Tab');
    await expect(newYear(page)).toBeFocused();

    expect((await opensSent) - start).toBeGreaterThan(TAKES - 800);
});

test('it moves only with transform and opacity, once, and is finished before Sent opens', async ({ page }) => {
    await sendAndStay(page);

    const moves = await page.evaluate(() =>
        document.getAnimations().map(({ animationName, effect }) => ({
            name: animationName,
            ends: effect.getComputedTiming().endTime,
            times: effect.getTiming().iterations,
            changes: effect
                .getKeyframes()
                .flatMap(({ offset, computedOffset, easing, composite, ...changes }) => Object.keys(changes)),
        })),
    );
    const count = (name) => moves.filter((move) => move.name === name).length;

    // Nine rockets, nine fireworks of two parts, and the first three fireworks once more.
    expect([count('rocket-rises'), count('firework-opens'), count('firework-fades')]).toEqual([9, 18, 6]);
    expect([count('night-falls'), count('wish-pops-up'), count('thanks-come-out')]).toEqual([1, 1, 1]);
    expect(moves).toHaveLength(36);
    expect(new Set(moves.map(({ times }) => times))).toEqual(new Set([1]));
    expect(new Set(moves.flatMap(({ changes }) => changes))).toEqual(new Set(['transform', 'opacity']));
    expect(Math.max(...moves.map(({ ends }) => ends))).toBeLessThanOrEqual(TAKES);
    // That leaves more than two seconds to read it.
    expect(moves.find(({ name }) => name === 'thanks-come-out').ends).toBeLessThanOrEqual(2000);
});

test('at the end, everything is in its place, in both themes', async ({ page }) => {
    await sendAndStay(page);
    await page.evaluate((end) => {
        for (const animation of document.getAnimations()) {
            animation.pause();
            animation.currentTime = end;
        }
    }, TAKES);

    await expectTheWholePicture(page);
});

test('with reduced motion, all of it is there from the start and stands still', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await sendAndStay(page);

    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
    await expectTheWholePicture(page);
});

test('screen readers get both texts, and nothing of the fireworks', async ({ page }) => {
    await sendAndStay(page);

    await expect(newYear(page)).toHaveAccessibleDescription(THANKS);
    expect(await newYear(page).ariaSnapshot()).toBe(
        ['- dialog "Happy New Year!":', '  - heading "Happy New Year!" [level=2]', `  - paragraph: ${THANKS}`].join('\n'),
    );
});

/** Both texts are whole, and the thank-you has come out from under the greeting. */
async function expectBothTexts(page) {
    await expect(greeting(page)).toBeInViewport({ ratio: 1 });
    // WebKit cuts the edge of their box to whole pixels.
    await expect(thanks(page)).toBeInViewport({ ratio: 0.99 });

    await expect(async () => {
        const [red, white] = await Promise.all([greeting(page), thanks(page)].map((part) => part.boundingBox()));
        expect(white.y).toBeCloseTo(red.y + red.height, 0);
        expect([white.x, white.width]).toEqual([red.x, red.width]);
    }).toPass({ timeout: TAKES });
}

/** The greeting on red, the thank-you under it on white, and nine fireworks behind them. */
async function expectTheWholePicture(page) {
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme });

        for (const width of [360, 1366]) {
            await page.setViewportSize({ width, height: 640 });
            await expectBothTexts(page);

            const { colors, fireworks, seeThrough } = await newYear(page).evaluate((popUp) => ({
                colors: [popUp, popUp.querySelector('h2'), popUp.querySelector('p')].map(
                    (part) => getComputedStyle(part).backgroundColor,
                ),
                // How big its two drawings are, compared to the place they have.
                fireworks: [...popUp.querySelectorAll('.firework')].map((firework) => {
                    const place = firework.offsetWidth;

                    return [...firework.children].map((drawing) => Math.round(drawing.getBoundingClientRect().width) / place);
                }),
                seeThrough: [popUp, ...popUp.querySelectorAll('*')].filter((part) => Number(getComputedStyle(part).opacity) < 1).length,
            }));
            expect(colors).toEqual(['rgb(19, 19, 19)', 'rgb(207, 16, 32)', 'rgb(255, 255, 255)']);
            expect(fireworks).toHaveLength(9);
            for (const size of fireworks.flat()) {
                expect(size).toBeCloseTo(1, 1);
            }
            expect(seeThrough).toBe(0);
        }
    }
}
