import { answer, box, button, expect, goOnToSent, sendAndWait, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, section 9: when Sent opens, the white copy slides into the envelope and the pink
 * copy stays. answer.spec.js covers what comes before it.
 */

const envelope = (page) => page.locator('.envelope');
const front = (page) => page.locator('.envelope-front');
const whiteCopy = (page) => page.locator('.white-copy');
const pinkCopy = (page) => page.locator('.slip.is-copy');

test('the white copy slides into the envelope in 600 ms, once, and the pink one stays', async ({ page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, text);

    const moves = await page.evaluate(() =>
        document.getAnimations().map(({ effect }) => ({
            what: effect.target.className,
            takes: effect.getTiming().duration,
            times: effect.getTiming().iterations,
            changes: effect
                .getKeyframes()
                .flatMap(({ offset, computedOffset, easing, composite, ...changes }) => Object.keys(changes)),
        })),
    );
    expect(moves.map(({ what }) => what)).toEqual(['white-copy', 'envelope-front']);
    for (const { takes, times, changes } of moves) {
        expect([takes, times]).toEqual([600, 1]);
        expect(new Set(changes)).toEqual(new Set(['transform']));
    }

    for (const width of [360, 1024]) {
        await page.setViewportSize({ width, height: 640 });

        // First the white copy sticks out of the envelope, with the name on it.
        await stopAt(page, 'the start');
        const area = await envelope(page).boundingBox();
        const pink = await pinkCopy(page).boundingBox();
        const height = await heightOf(page);
        expect((await whiteCopy(page).boundingBox()).y).toBeCloseTo(area.y, 0);
        expect((await front(page).boundingBox()).y).toBeGreaterThan(area.y + area.height / 3);
        await expect(whiteCopy(page).getByText('Secret Admirer')).toBeInViewport({ ratio: 1 });

        // At the end the envelope is closed, and nothing else has moved. The white copy is all
        // the way in. Otherwise its top line would show at the end of the envelope.
        await stopAt(page, 'the end');
        expect((await whiteCopy(page).boundingBox()).y).toBeGreaterThan(area.y + area.height + 1);
        expect(await front(page).boundingBox()).toEqual(area);
        expect(await pinkCopy(page).boundingBox()).toEqual(pink);
        expect(await heightOf(page)).toEqual(height);
    }
    await expect(pinkCopy(page).getByText(text)).toBeVisible();

    // The next time, the envelope is closed from the start.
    await page.reload();
    await expectClosed(page);
    await expect(whiteCopy(page)).toHaveCount(0);
    await expect(pinkCopy(page).getByText(text)).toBeVisible();
});

test('with reduced motion, the envelope is closed right away', async ({ page }) => {
    const text = unique();
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, text);

    await expectClosed(page);
    await expect(whiteCopy(page)).toBeHidden();
    await expect(pinkCopy(page).getByText(text)).toBeVisible();
});

test('until it is saved, the text stays on the screen and the button says "Sending…"', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');

    // The answer waits, so there's time to look at this page.
    let letItCome;
    const waiting = new Promise((resolve) => (letItCome = resolve));
    await page.route('**/write', async (route) => {
        const response = await route.fetch();
        await waiting;
        await route.fulfill({ response });
    });
    await box(page).fill(text);
    await button(page, 'Send to ONIN').tap();
    const before = await button(page, 'Yes, send it').boundingBox();
    await button(page, 'Yes, send it').tap();

    await expect.poll(() => savedRows(text)).toHaveLength(1);
    await expect(box(page)).toHaveValue(text);
    await expect(button(page, 'Sending…')).toBeVisible();
    // It keeps its place, so nothing moves under the finger.
    const { x, width } = await button(page, 'Sending…').boundingBox();
    expect([x, width]).toEqual([before.x, before.width]);
    // This page doesn't know yet that it worked.
    await expect(answer(page)).toBeHidden();

    letItCome();
    await goOnToSent(page);
});

test('on the pink copy, a tap on "My confessions" opens them', async ({ page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, text);

    await pinkCopy(page).getByRole('link', { name: 'My confessions' }).tap();
    await expect(page.getByRole('heading', { name: 'My confessions' })).toBeVisible();
    await expect(pinkCopy(page).getByText(text)).toBeVisible();
});

const stopAt = (page, moment) =>
    page.evaluate((moment) => {
        for (const animation of document.getAnimations()) {
            const { delay, endTime } = animation.effect.getComputedTiming();
            animation.pause();
            animation.currentTime = moment === 'the end' ? endTime : delay;
        }
    }, moment);

async function expectClosed(page) {
    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
    expect(await front(page).boundingBox()).toEqual(await envelope(page).boundingBox());
}

/** How far the page can scroll, sideways too. */
const heightOf = (page) =>
    page.evaluate(() => [document.documentElement.scrollWidth - window.innerWidth, document.documentElement.scrollHeight]);
