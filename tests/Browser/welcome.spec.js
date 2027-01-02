import { WIDTHS } from './layout.js';
import { expect, nameBox, test } from './site.js';

/*
 * SPEC.md, section 9, and check 19: what moves on Welcome. First two knocks, and then the two notes
 * on the floor at the end of the page.
 */

const scene = (page) => page.locator('[data-scene]');
const white = (page) => page.locator('.scene-yours');
const yellow = (page) => page.getByRole('link', { name: 'Your turn.' });
const scrollToTheFloor = (page) => page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));

/** Everything in this part that app.css is moving at this moment. */
const moves = (part) =>
    part.evaluate((part) =>
        part.getAnimations({ subtree: true }).map(({ animationName, effect }) => ({
            name: animationName,
            ends: effect.getComputedTiming().endTime,
            times: effect.getTiming().iterations,
            changes: effect
                .getKeyframes()
                .flatMap(({ offset, computedOffset, easing, composite, ...changes }) => Object.keys(changes)),
        })),
    );

/** Stops everything at this moment, in milliseconds from the start. */
const stopAt = (page, moment) =>
    page.evaluate((moment) => {
        for (const animation of document.getAnimations()) {
            animation.pause();
            animation.currentTime = moment;
        }
    }, moment);

test('two knocks when the page opens', async ({ page }) => {
    await page.goto('/');
    const knocks = await moves(page.getByRole('heading', { level: 1 }));

    expect(knocks.map(({ name }) => name)).toEqual(['knock', 'knock']);
    for (const { changes, ends, times } of knocks) {
        expect(new Set(changes)).toEqual(new Set(['transform']));
        expect(ends).toBeLessThanOrEqual(1100);
        expect(times).toBe(1);
    }
});

test('check 19: when someone scrolls there, a note slides under the door and a yellow one comes back', async ({ page }) => {
    await page.goto('/');
    await expect(scene(page)).toHaveClass(/is-waiting/);
    await expect(yellow(page)).toBeHidden();
    await expect(white(page)).toBeVisible();

    await scrollToTheFloor(page);
    await expect(scene(page)).toHaveClass(/is-playing/);
    const all = await moves(scene(page));
    expect(all.map(({ name }) => name).sort()).toEqual(['scene-comes-back', 'scene-goes-under', 'steps-up', 'steps-up']);
    for (const { changes, ends, times } of all) {
        expect(new Set(changes)).toEqual(new Set(['transform']));
        expect(ends).toBeLessThanOrEqual(3600);
        expect(times).toBe(1);
    }

    const floor = await page.locator('.scene-floor').boundingBox();
    const bottomOf = async (note) => {
        const { y, height } = await note.boundingBox();

        return y + height;
    };

    // The white one lies there, and then it's under the door. The yellow one isn't there yet.
    await stopAt(page, 400);
    expect(await bottomOf(white(page))).toBeGreaterThan(floor.y + 20);
    expect(await bottomOf(yellow(page))).toBeLessThanOrEqual(floor.y);
    await stopAt(page, 2000);
    expect(await bottomOf(white(page))).toBeLessThanOrEqual(floor.y);
    // At the end, the yellow one lies where the white one was.
    await stopAt(page, 3600);
    expect(await bottomOf(white(page))).toBeLessThanOrEqual(floor.y);
    expect(await bottomOf(yellow(page))).toBeGreaterThan(floor.y + 20);

    // Coming back to it doesn't start it again.
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(yellow(page)).not.toBeInViewport();
    await scrollToTheFloor(page);
    expect(await moves(scene(page))).toHaveLength(4);
    expect(await bottomOf(white(page))).toBeLessThanOrEqual(floor.y);
});

test('"Your turn." leads to the box for the name', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    await scrollToTheFloor(page);
    await expect(nameBox(page)).not.toBeInViewport();

    await yellow(page).tap();
    await expect(nameBox(page)).toBeInViewport({ ratio: 0.9 });
    await expect(nameBox(page)).toBeFocused();
});

test('the page around it stays in place while it plays', async ({ page }) => {
    await page.goto('/');
    await scrollToTheFloor(page);
    await expect(scene(page)).toHaveClass(/is-playing/);

    for (const width of WIDTHS) {
        await page.setViewportSize({ width, height: 640 });
        const sizes = [];

        for (const moment of [0, 800, 1600, 2000, 3000, 3600]) {
            await stopAt(page, moment);
            sizes.push(
                await page.evaluate(() => [
                    document.documentElement.scrollWidth - window.innerWidth,
                    document.documentElement.scrollHeight,
                ]),
            );
        }

        expect(sizes, `at ${width} px`).toEqual(Array(6).fill([0, sizes[0][1]]));
    }
});

test('check 19: with reduced motion on, everything is there from the start', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');

    expect(await moves(page.locator('body'))).toEqual([]);
    await expect(yellow(page)).toBeVisible();
    await expect(white(page)).toBeHidden();
    await scrollToTheFloor(page);
    expect(await moves(page.locator('body'))).toEqual([]);
});

test('without the script, the yellow note is there, and while the door is shut, nothing is', async ({ page }) => {
    await page.route('**/*.js', (route) => route.abort());
    await page.goto('/');
    await expect(yellow(page)).toBeVisible();
    await expect(white(page)).toBeHidden();

    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await page.goto('/');
    await expect(scene(page)).toHaveCount(0);
});
