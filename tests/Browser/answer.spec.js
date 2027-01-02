import { answer, button, expect, send, sentHeading, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, section 9, and check 33: what happens right after a confession is saved. Two other
 * files cover someone who leaves halfway (back-button.spec.js) and a confession that isn't
 * saved (nothing-is-lost.spec.js).
 */

/** How long answer.js shows it. */
const TAKES = 9000;
/** A phone, the same phone on its side, and a computer. */
const SCREENS = [[360, 640], [740, 360], [1366, 700]];

/** The sender's own slip, on its way to Onin. */
const yours = (page) => page.locator('.answer-yours');
/** What comes back for it. */
const note = (page) => page.locator('.answer-note');
const light = (page) => page.locator('.door-light');
const goOn = (page) => page.getByText('Tap to go on');
const quotes = async (page) => (await page.request.get('/_test/quotes')).json();

/** Sends something. The next page never comes, so this stays, and there's time to look at it. */
async function sendAndStay(page, text = unique()) {
    await page.route('**/sent', (route) => route.fulfill({ status: 204 }));
    await writeAs(page, 'Secret Admirer');
    await send(page, text);
    await expect(answer(page)).toBeVisible();
}

test('check 33: once it is saved, a note slides back, and then Sent opens by itself', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await send(page, text);

    await expect(answer(page)).toBeVisible();
    const start = Date.now();
    expect(await savedRows(text)).toHaveLength(1);
    // Nothing of the page behind it is left to see or to tap.
    expect(await answer(page).boundingBox()).toEqual({ x: 0, y: 0, width: 360, height: 640 });
    expect(await quotes(page)).toContain(await note(page).textContent());

    await expect(sentHeading(page)).toBeVisible({ timeout: 15_000 });
    // Not before people could read it.
    expect(Date.now() - start).toBeGreaterThan(TAKES - 800);
});

test("the slip that goes under the door is the sender's own, with the first two lines on it", async ({ page }) => {
    await sendAndStay(page, `  ${unique('<b>Salamat</b>, Onin.')}\n${'You helped me more than you know. '.repeat(20)}`);
    // Before it starts to move.
    await stopAt(page, 400);

    await expect(yours(page).locator('.slip-from .slip-text')).toHaveText('Secret Admirer');
    await expect(yours(page).locator('.slip-to .slip-text')).toHaveText('Onin');
    await expect(yours(page).locator('.slip-date .slip-text')).toHaveText(/^\d{1,2} \w{3} \d{4}$/);
    const words = yours(page).locator('.slip-confession .slip-text');
    await expect(words).toHaveText(/^<b>Salamat<\/b>, Onin\. /);

    for (const [width, height] of SCREENS) {
        await page.setViewportSize({ width, height });
        const where = `at ${width} by ${height} px`;
        expect(await words.evaluate((words) => words.clientHeight / parseFloat(getComputedStyle(words).lineHeight)), where).toBeCloseTo(2, 1);
        // All of it is there, in the middle of the screen.
        expect(await yours(page).evaluate((slip) => slip.scrollHeight - slip.clientHeight), where).toBe(0);
        await expect(yours(page), where).toBeInViewport({ ratio: 1 });
        expect(await isOnTop(page, yours(page)), where).toBe(true);
    }
});

test('a tap or a key goes on sooner', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');

    for (const endIt of [
        () => page.touchscreen.tap(180, 40),
        () => page.keyboard.press('Escape'),
        () => page.keyboard.press('Enter'),
        () => page.keyboard.press('Space'),
    ]) {
        await send(page, unique());
        await expect(answer(page)).toBeVisible();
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
    await page.locator('[data-answer]').evaluate((scene) => {
        new MutationObserver(() => {
            scene.click();
            scene.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter' }));
        }).observe(scene, { attributeFilter: ['hidden'] });
    });

    await send(page, unique());
    await expect(answer(page)).toBeVisible();
    const start = Date.now();
    await page.waitForTimeout(450);
    await answer(page).evaluate((scene) => scene.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', repeat: true })));

    // The keyboard stays in it, away from the page that is finished.
    await expect(answer(page)).toBeFocused();
    await page.keyboard.press('Tab');
    await page.keyboard.press('Shift+Tab');
    await expect(answer(page)).toBeFocused();

    expect((await opensSent) - start).toBeGreaterThan(TAKES - 800);
});

test('it moves only with transform and opacity, once, and leaves time to read the quote', async ({ page }) => {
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

    expect(moves.map(({ name }) => name).sort()).toEqual(
        [
            // The door, and the slip that goes under it.
            'appears', 'lies-down', 'goes-under',
            // Someone knocks back and comes closer.
            'knocks', 'knocks', 'knocks', 'knocks-fade', 'steps-up', 'steps-up',
            // The note, and then "Tap to go on".
            'comes-back', 'stands-up', 'appears',
        ].sort(),
    );
    expect(new Set(moves.map(({ times }) => times))).toEqual(new Set([1]));
    // "zIndex" doesn't move anything. It puts a paper behind the door.
    expect(new Set(moves.flatMap(({ changes }) => changes))).toEqual(new Set(['transform', 'opacity', 'zIndex']));
    // That leaves four seconds.
    expect(moves.find(({ name }) => name === 'stands-up').ends).toBeLessThanOrEqual(TAKES - 4000);
});

test('both papers go through the gap, and not through the door', async ({ page }) => {
    await sendAndStay(page, 'Salamat, Onin.\n'.repeat(40));

    for (const [width, height] of SCREENS) {
        await page.setViewportSize({ width, height });
        const gap = await light(page).boundingBox();
        const middleOf = async (paper) => {
            const { y, height } = await paper.boundingBox();

            return y + height / 2;
        };
        const where = `at ${width} by ${height} px`;

        // On the floor, before the door.
        await stopAt(page, 1080);
        expect(await middleOf(yours(page)), where).toBeGreaterThan(gap.y + gap.height);
        // Gone, behind it.
        await stopAt(page, 1700);
        expect(await middleOf(yours(page)), where).toBeLessThan(gap.y);
        expect(await isOnTop(page, yours(page)), where).toBe(false);
        // The note comes from the same place.
        await stopAt(page, 3460);
        expect(await middleOf(note(page)), where).toBeLessThan(gap.y);
        expect(await isOnTop(page, note(page)), where).toBe(false);
        await stopAt(page, 3940);
        expect(await middleOf(note(page)), where).toBeGreaterThan(gap.y + gap.height);
    }
});

test('at the end, everything is in its place, in both themes', async ({ page }) => {
    await sendAndStay(page);
    await stopAt(page, TAKES);

    await expectTheWholePicture(page);
    expect(await isOnTop(page, yours(page))).toBe(false);
});

test('with reduced motion, the note is there from the start and nothing moves', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await sendAndStay(page);

    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
    await expect(yours(page)).toBeHidden();
    await expectTheWholePicture(page);
});

test('every quote fits on a small phone, also with very large text', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await sendAndStay(page);
    const all = await quotes(page);
    expect(all).toHaveLength(12);

    for (const size of ['100%', '200%']) {
        await page.evaluate((size) => (document.documentElement.style.fontSize = size), size);

        for (const [width, height] of [[320, 568], [568, 320]]) {
            await page.setViewportSize({ width, height });

            for (const quote of all) {
                await note(page).evaluate((note, quote) => (note.textContent = quote), quote);
                const where = `"${quote}" at ${width} by ${height} px with text at ${size}`;
                const paper = await note(page).boundingBox();

                expect(paper.y, where).toBeGreaterThanOrEqual(0);
                expect(paper.y + paper.height, where).toBeLessThanOrEqual(height);
                expect(await note(page).evaluate((note) => note.scrollWidth - note.clientWidth), where).toBe(0);
                // Very large text on a phone that lies on its side leaves no room for both.
                if (size === '100%' || height > width) {
                    expect(paper.y + paper.height, where).toBeLessThanOrEqual((await goOn(page).boundingBox()).y);
                }
            }
        }
    }
});

test('screen readers get the quote, and nothing of the door', async ({ page }) => {
    await sendAndStay(page);
    await note(page).evaluate((note) => (note.textContent = 'Keep knocking.'));

    await expect(answer(page)).toHaveAccessibleDescription('Keep knocking.');
    expect(await answer(page).ariaSnapshot()).toBe(
        ['- dialog "A note slides back under the door":', '  - paragraph: Keep knocking.'].join('\n'),
    );
});

/** Stops everything at this moment, in milliseconds from the start. */
const stopAt = (page, moment) =>
    page.evaluate((moment) => {
        for (const animation of document.getAnimations()) {
            animation.pause();
            animation.currentTime = moment;
        }
    }, moment);

/** Whether someone sees the middle of this paper, and not something that lies over it. */
const isOnTop = (page, paper) =>
    paper.evaluate((paper) => {
        const { left, top, width, height } = paper.getBoundingClientRect();
        const there = document.elementFromPoint(left + width / 2, top + height / 2);

        return paper.contains(there);
    });

/** The quote in the middle of the screen, two feet in the light, and how to go on. */
async function expectTheWholePicture(page) {
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme });

        for (const [width, height] of SCREENS) {
            await page.setViewportSize({ width, height });
            const where = `at ${width} by ${height} px in ${colorScheme}`;
            const [paper, gap, tap, ...feet] = await Promise.all(
                [note(page), light(page), goOn(page), ...(await light(page).locator('span').all())].map((part) => part.boundingBox()),
            );

            await expect(note(page), where).toBeInViewport({ ratio: 1 });
            expect(await isOnTop(page, note(page)), where).toBe(true);
            // It looks the same in both themes.
            await expect(note(page), where).toHaveCSS('background-color', 'rgb(255, 224, 138)');
            await expect(note(page), where).toHaveCSS('color', 'rgb(20, 20, 20)');
            expect(Math.abs(paper.x + paper.width / 2 - width / 2), where).toBeLessThan(1);
            expect(Math.abs(paper.y + paper.height / 2 - height / 2), where).toBeLessThan(1);
            expect(tap.y, where).toBeGreaterThanOrEqual(paper.y + paper.height);
            expect(tap.y + tap.height, where).toBeLessThanOrEqual(height);
            await expect(goOn(page), where).toHaveCSS('opacity', '1');

            expect(feet, where).toHaveLength(2);
            for (const foot of feet) {
                expect(foot.x, where).toBeGreaterThan(0);
                expect(foot.x + foot.width, where).toBeLessThan(width);
                expect(foot.y, where).toBeGreaterThanOrEqual(gap.y);
                expect(foot.y + foot.height, where).toBeLessThanOrEqual(gap.y + gap.height);
            }
        }
    }
}
