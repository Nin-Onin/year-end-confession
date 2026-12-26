import { check, WIDTHS } from './layout.js';
import { button, expect, logInWithGoogle, nameBox, someEmail, test } from './site.js';

/*
 * SPEC.md, section 15, check 19: the how-to animation on Welcome.
 *
 * Most tests stop the clock of the page and move it on by hand, so they can look at an
 * exact moment. Only what app.css moves, such as the page that tears off, takes real time.
 */

const PICK = '1 Pick a name';
const WRITE = '2 Write it';
const READ = '3 Read it later';
const MESSAGE = 'Salamat, Onin. You helped me more than you know.';

// The day in the wireframes.
const START = Date.parse('2026-12-28T21:14:00+08:00');

test.beforeEach(async ({ page }) => {
    await logInWithGoogle(page, someEmail());
    await page.setExtraHTTPHeaders({ 'X-Test-Clock': '2026-12-28 21:14' });
});

/** The sheet and the text on it, in each theme (SPEC.md, section 8). */
const SHEET = { light: 'rgb(255, 255, 255)', dark: 'rgb(28, 39, 55)' };
const INK = { light: 'rgb(23, 32, 46)', dark: 'rgb(241, 244, 247)' };

const howTo = (page) => page.getByRole('region', { name: 'How it works' });
/** The pictures that someone can see. */
const pictures = (page) => page.locator('.picture').filter({ visible: true });
const typed = (page) => pictures(page).locator('.typed');

/**
 * Moves the clock of the page on. Every frame takes WebKit about 15 ms, so these frames are
 * as long as on a very slow phone. The test "in real time" has the usual ones.
 */
async function pass(page, milliseconds) {
    let left = milliseconds;

    // The first frame is short, because after a pause it only starts the clock again.
    for (let frame = 16; left > 0; frame = 96) {
        await page.clock.fastForward(Math.min(left, frame));
        left -= frame;
    }
}

/** Opens Welcome with the animation at its start. Returns a way to go to any later second. */
async function open(page) {
    await page.clock.install({ time: START });
    await page.clock.pauseAt(START + 1000);
    await page.goto('/');
    await howTo(page).scrollIntoViewIfNeeded();
    await expect(howTo(page)).toHaveClass(/is-playing/);
    // The first frame starts the clock.
    await page.clock.runFor(16);

    let now = 0;

    return async (second) => {
        await pass(page, Math.round((second - now) * 1000));
        now = second;
    };
}

/** The names of everything that app.css is moving, or has moved at this moment. */
const moves = (page) => page.evaluate(() => document.getAnimations().map(({ animationName }) => animationName).sort());

/** Waits until nothing moves anymore. */
const settle = (page) =>
    page.evaluate(async () => {
        await Promise.all(document.getAnimations().map(({ finished }) => finished));
    });

async function expectStep(page, caption, second) {
    await expect(page.locator('.is-current .caption'), `at ${second} s`).toHaveText(caption);
    await expect(pictures(page), `at ${second} s`).toHaveCount(1);
    await expect(page.locator('.is-current .picture'), `at ${second} s`).toBeVisible();
}

test('check 19: it goes through its three steps in 13 seconds, again and again', async ({ page }) => {
    const goTo = await open(page);

    for (const [second, caption] of [
        [0, PICK],
        [3.4, PICK],
        [3.6, WRITE],
        [8.4, WRITE],
        [8.6, READ],
        [12.9, READ],
        [13.1, PICK],
        [16.4, PICK],
        [16.6, WRITE],
    ]) {
        await goTo(second);
        await expectStep(page, caption, second);
    }
});

test('check 19: each step shows what the spec says', async ({ page }) => {
    const goTo = await open(page);
    const picture = pictures(page);

    // The name types itself, and a tap mark presses Continue.
    await expect(picture).toContainText('What should Onin call you?');
    await expect(typed(page)).toHaveText('');
    await goTo(1.1);
    await expect(typed(page)).toHaveText(/^Frie?$/);
    await goTo(2);
    await expect(typed(page)).toHaveText('Friend');
    expect(await moves(page)).toEqual([]);
    await goTo(2.7);
    expect(await moves(page)).toEqual(['press', 'tap']);
    await expect(picture.locator('.button', { hasText: 'Continue' }).locator('.tap-mark')).toBeVisible();

    // The same sheet becomes the writing page, and the message types itself.
    const sheet = await picture.locator('.sheet').boundingBox();
    await goTo(3.6);
    expect(await picture.locator('.sheet').boundingBox()).toEqual(sheet);
    expect(await moves(page)).toEqual([]);
    await expect(typed(page)).toHaveText('');
    await goTo(5.1);
    await expect(typed(page)).toHaveText(/^Salamat, Onin\. You h[elpd]*$/);
    await goTo(6.4);
    await expect(typed(page)).toHaveText(MESSAGE);

    // The tap mark presses Send to ONIN, and the sheet tears off. The strip stays.
    await goTo(7.1);
    expect(await moves(page)).toEqual(['press', 'tap']);
    await expect(picture.locator('.button', { hasText: 'Send to ONIN' }).locator('.tap-mark')).toBeVisible();
    await goTo(8);
    expect(await moves(page)).toEqual(['tear']);
    await settle(page);
    await expect(picture.locator('.leaf')).toHaveCSS('opacity', '0');
    await expect(picture.locator('.strip')).toHaveCSS('opacity', '1');

    // It lands under "How to use" with today's date, the name and the text.
    await goTo(8.6);
    expect(await moves(page)).toEqual(['land']);
    await settle(page);
    await expect(picture).toHaveText(`How to use 28 Dec 2026 Friend ${MESSAGE}`);
    const title = picture.getByText('How to use');
    await expect(title).toHaveCSS('font-weight', '400');
    await expect(title).toHaveCSS('text-decoration-line', 'underline');
    await expect(title).toHaveCSS('opacity', '0.8');
});

test('check 19: its button pauses it and plays it again', async ({ page }) => {
    const goTo = await open(page);
    const pauseIcon = howTo(page).locator('button svg').first();
    const playIcon = howTo(page).locator('button svg').last();
    await expect(pauseIcon).toBeVisible();
    await expect(playIcon).toBeHidden();

    // While the message is being typed, and while the page is falling.
    for (const second of [5, 8.1]) {
        await goTo(second);
        await button(page, 'Pause').tap();
        await expect(button(page, 'Pause')).toBeHidden();
        await expect(pauseIcon).toBeHidden();
        await expect(playIcon).toBeVisible();

        const words = await typed(page).textContent();
        const places = () =>
            page.evaluate(() => document.getAnimations().map(({ playState, currentTime }) => [playState, currentTime]));
        await expect.poll(async () => (await places()).every(([state]) => state === 'paused')).toBe(true);
        const stopped = await places();

        await page.clock.runFor(20_000);
        await expectStep(page, WRITE, second);
        await expect(typed(page)).toHaveText(words);
        expect(await places()).toEqual(stopped);

        await button(page, 'Play').tap();
        await expect(button(page, 'Pause')).toBeVisible();
        await expect(pauseIcon).toBeVisible();
        await expect(playIcon).toBeHidden();
    }

    // It goes on from the same moment.
    await pass(page, 200);
    await expectStep(page, WRITE, 8.3);
    await pass(page, 300);
    await expectStep(page, READ, 8.6);
});

test('check 19: it follows the theme, also while it plays', async ({ page }) => {
    const goTo = await open(page);
    const colors = () =>
        pictures(page).evaluate((picture) => {
            const paper = getComputedStyle(picture.querySelector('.leaf, .torn'));

            return [paper.backgroundColor, paper.color];
        });

    for (const second of [2, 6, 10]) {
        await goTo(second);
        expect(await colors(), `at ${second} s`).toEqual([SHEET.light, INK.light]);
        await button(page, 'Dark').tap();
        expect(await colors(), `at ${second} s`).toEqual([SHEET.dark, INK.dark]);
        await button(page, 'Light').tap();
        await howTo(page).scrollIntoViewIfNeeded();
        await expect(howTo(page)).toHaveClass(/is-playing/);
    }
});

test('check 19: with reduced motion on, it is three still pictures with their captions', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.clock.install({ time: START });
    await page.goto('/');

    const expectStill = async () => {
        await expect(howTo(page).getByRole('listitem')).toHaveText([
            `${PICK} December 2026 28 What should Onin call you? Friend Continue`,
            `${WRITE} December 2026 28 ${MESSAGE} Send to ONIN`,
            `${READ} How to use 28 Dec 2026 Friend ${MESSAGE}`,
        ]);
        await expect(pictures(page)).toHaveCount(3);
        await expect(button(page, 'Pause')).toBeHidden();
        expect(await moves(page)).toEqual([]);

        const { seeThrough, places } = await howTo(page).evaluate((root) => ({
            // The tap marks are the only thing that nobody can see.
            seeThrough: [...root.querySelectorAll('.picture, .picture *')]
                .filter((element) => Number(getComputedStyle(element).opacity) < 0.7)
                .map((element) => element.className),
            places: [...root.querySelectorAll('.caption, .picture')].map((element) => {
                const { top, bottom } = element.getBoundingClientRect();

                return [top, bottom];
            }),
        }));
        expect(seeThrough).toEqual(['tap-mark', 'tap-mark']);
        // From top to bottom: a caption, its picture, the next caption.
        expect(places).toHaveLength(6);
        expect(places.flat()).toEqual(places.flat().sort((one, other) => one - other));
    };

    await expectStill();
    const before = await howTo(page).innerHTML();
    await howTo(page).scrollIntoViewIfNeeded();
    await page.clock.runFor(15_000);
    expect(await howTo(page).innerHTML()).toBe(before);
    await check(page, 'welcome-still');

    // Someone can also change it while the page is open.
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await howTo(page).scrollIntoViewIfNeeded();
    await pass(page, 8000);
    await expect(pictures(page)).toHaveCount(1);
    await expect(button(page, 'Pause')).toBeVisible();
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await expectStill();
});

test('check 19: it plays by itself, in real time', async ({ page }) => {
    await page.goto('/');
    await howTo(page).scrollIntoViewIfNeeded();
    const start = Date.now();

    for (const [caption, second] of [
        [WRITE, 3.5],
        [READ, 8.5],
        [PICK, 13],
    ]) {
        await expect(page.locator('.is-current .caption')).toHaveText(caption);
        // Never too early. On a busy computer it may be a little late.
        expect((Date.now() - start) / 1000).toBeGreaterThan(second - 0.5);
    }
});

test('it plays only while at least half of it is on the screen', async ({ page }) => {
    const goTo = await open(page);
    await goTo(3);
    await expectStep(page, PICK, 3);

    // On this phone, only its top is in sight until someone scrolls.
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(howTo(page)).not.toHaveClass(/is-playing/);
    await page.clock.runFor(60_000);
    await expectStep(page, PICK, 3);

    await howTo(page).scrollIntoViewIfNeeded();
    await expect(howTo(page)).toHaveClass(/is-playing/);
    await pass(page, 700);
    await expectStep(page, WRITE, 3.7);
});

test('with large text on a small screen, it plays while it fills half of that screen', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 440 });
    await page.goto('/');
    await page.evaluate(() => (document.documentElement.style.fontSize = '200%'));

    // Scrolls until this much of the screen shows the animation.
    const show = (part) =>
        page.evaluate((part) => {
            const { top } = document.querySelector('.how-to ol').getBoundingClientRect();

            window.scrollBy(0, top - window.innerHeight * (1 - part));
        }, part);

    const { height } = await howTo(page).getByRole('list').boundingBox();
    expect(height).toBeGreaterThan(2 * 440);

    await show(0.2);
    await expect(howTo(page)).not.toHaveClass(/is-playing/);
    await show(0.9);
    await expect(howTo(page)).toHaveClass(/is-playing/);
    await show(0.2);
    await expect(howTo(page)).not.toHaveClass(/is-playing/);
});

test('screen readers get the three steps as a list, and nothing of the pictures', async ({ page }) => {
    const goTo = await open(page);
    const steps = `- region "How it works":
  - list:
    - listitem:
      - paragraph: ${PICK}
    - listitem:
      - paragraph: ${WRITE}
    - listitem:
      - paragraph: ${READ}
  - button "Pause"`;

    for (const second of [2, 6, 10]) {
        await goTo(second);
        expect(await howTo(page).ariaSnapshot(), `at ${second} s`).toBe(steps);
    }

    // The keyboard can't get into a picture either, and it works on Pause.
    await expect(page.locator('.picture').locator('a, button, input, textarea, [tabindex]')).toHaveCount(0);
    await button(page, 'Pause').press('Enter');
    await expect(button(page, 'Play')).toBeFocused();
});

test('it moves only with transform and opacity, and the page around it stays in place', async ({ page }) => {
    const goTo = await open(page);
    const changes = new Set();
    const sizes = [];

    for (const second of [2, 2.7, 6, 7.1, 8, 8.6, 10]) {
        await page.setViewportSize({ width: 360, height: 640 });
        await howTo(page).scrollIntoViewIfNeeded();
        await expect(howTo(page)).toHaveClass(/is-playing/);
        await goTo(second);

        for (const change of await page.evaluate(() =>
            document
                .getAnimations()
                .flatMap(({ effect }) => effect.getKeyframes())
                .flatMap(({ offset, computedOffset, easing, composite, ...changes }) => Object.keys(changes)),
        )) {
            changes.add(change);
        }

        // Also while a page is halfway through falling.
        const size = {};
        for (const width of WIDTHS) {
            await page.setViewportSize({ width, height: 640 });
            size[width] = await page.evaluate(() => {
                const { width, height } = document.querySelector('.how-to').getBoundingClientRect();

                return [width, height, document.documentElement.scrollHeight, document.documentElement.scrollWidth - window.innerWidth];
            });
            expect(size[width][3], `${width} px at ${second} s`).toBe(0);
        }
        sizes.push(size);
    }

    expect([...changes].sort()).toEqual(['opacity', 'transform']);
    for (const size of sizes) {
        expect(size).toEqual(sizes[0]);
    }
});

test('the main button works even if the script never loads', async ({ page }) => {
    await page.route('**/*.js', (route) => route.abort());
    await page.goto('/');

    // The first picture is there, with the three captions.
    await expect(pictures(page)).toHaveText(/What should Onin call you\?\s+Friend\s+Continue/);
    await expect(howTo(page).getByRole('listitem')).toHaveText([PICK, WRITE, READ].map((caption) => new RegExp(`^\\s*${caption}`)));
    await expect(button(page, 'Pause')).toBeHidden();
    await button(page, 'Message to Onin').tap();
    await expect(nameBox(page)).toBeVisible();
});

test('with text at twice its size, the captions stay apart and the date stays whole', async ({ page }) => {
    const goTo = await open(page);
    await goTo(2);

    for (const width of [360, 900, 1280]) {
        await page.setViewportSize({ width, height: 640 });
        await page.evaluate(() => (document.documentElement.style.fontSize = '200%'));

        const { captions, dayLines, monthLines, tooWide } = await page.evaluate(() => {
            const linesOf = (element) => {
                const text = document.createRange();
                text.selectNodeContents(element);

                return new Set([...text.getClientRects()].map(({ top }) => top)).size;
            };

            return {
                captions: [...document.querySelectorAll('.caption')].map((caption) => {
                    const { left, right } = caption.getBoundingClientRect();

                    return [left, right];
                }),
                dayLines: linesOf(document.querySelector('.day')),
                monthLines: linesOf(document.querySelector('.month')),
                tooWide: document.documentElement.scrollWidth - window.innerWidth,
            };
        });
        expect(captions.flat(), `captions at ${width} px`).toEqual(captions.flat().sort((one, other) => one - other));
        expect(dayLines, `the day at ${width} px`).toBe(1);
        expect(monthLines, `the month at ${width} px`).toBeLessThanOrEqual(2);
        expect(tooWide, `at ${width} px`).toBe(0);
    }
});

// Saves the pictures "welcome-2s", "welcome-6s" and "welcome-10s" in test-results/screens.
for (const second of [2, 6, 10]) {
    test(`checks 17 and 19: at ${second} seconds, it fits and is easy to read at every width`, async ({ page }) => {
        const goTo = await open(page);
        await goTo(second);
        await settle(page);
        await check(page, `welcome-${second}s`);

        for (const width of WIDTHS) {
            await page.setViewportSize({ width, height: 640 });
            const captions = await Promise.all((await page.locator('.caption').all()).map((caption) => caption.boundingBox()));

            for (const [i, caption] of captions.slice(1).entries()) {
                expect(caption.x - captions[i].x - captions[i].width, `captions at ${width} px`).toBeGreaterThan(4);
                expect(caption.y, `captions at ${width} px`).toBe(captions[0].y);
                expect(caption.height, `captions at ${width} px`).toBe(captions[0].height);
            }
        }
    });
}
