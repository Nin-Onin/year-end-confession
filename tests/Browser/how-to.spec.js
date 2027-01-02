import { check, WIDTHS } from './layout.js';
import { button, expect, nameBox, test } from './site.js';

/*
 * SPEC.md, section 15, check 19: the how-to animation on Welcome.
 *
 * Most tests stop the clock of the page and move it on by hand, so they can look at an
 * exact moment. Only what app.css moves, such as the envelope, takes real time.
 */

const PICK = '1 Pick a name';
const WRITE = '2 Write it';
const READ = '3 Read it later';
const MESSAGE = 'Salamat, Onin. You helped me more than you know.';
/** The label of the box for the message, the same as on Write. */
const HERE = 'Write your confession here';

// The day in the wireframes.
const START = Date.parse('2027-01-02T21:14:00+08:00');

test.beforeEach(({ page }) => page.setExtraHTTPHeaders({ 'X-Test-Clock': '2027-01-02 21:14' }));

/** The white copy, the pink copy and the text on them, in each theme (SPEC.md, section 8). */
const WHITE = { light: 'rgb(255, 255, 255)', dark: 'rgb(19, 19, 19)' };
const PINK = { light: 'rgb(253, 228, 231)', dark: 'rgb(58, 28, 33)' };
const INK = { light: 'rgb(20, 20, 20)', dark: 'rgb(244, 244, 242)' };

const howTo = (page) => page.getByRole('region', { name: 'How it works' });
/** The pictures that someone can see. */
const pictures = (page) => page.locator('.picture').filter({ visible: true });
const typed = (page) => pictures(page).locator('.typed');
/** The box with this label in the picture that shows. */
const slipBox = (page, label) =>
    pictures(page).locator('.slip-box', { has: page.getByText(label, { exact: true }) });

/** The captions that stand out from the others. That has to be one. */
const markedCaptions = (page) =>
    howTo(page)
        .getByRole('listitem')
        .evaluateAll((captions) => {
            const ink = getComputedStyle(document.body).color;

            return captions
                .filter((caption) => getComputedStyle(caption).backgroundColor === ink)
                .map((caption) => caption.textContent);
        });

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
    // While the white copy slides into the envelope, the pink one shows under it.
    const isSliding = second % 13 >= 7.8 && second % 13 < 8.5;

    expect(await markedCaptions(page), `at ${second} s`).toEqual([caption]);
    await expect(page.locator('.picture', { hasText: caption }), `at ${second} s`).toBeVisible();
    await expect(pictures(page), `at ${second} s`).toHaveCount(isSliding ? 2 : 1);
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
    const isOpen = /is-open/;
    const isWaiting = /is-waiting/;
    const strip = howTo(page).getByText('Your copy My confessions');
    const lineAround = (part) => part.evaluate((element) => getComputedStyle(element).outlineStyle);

    // The box for the name is open, and the name types itself. The one for the message waits.
    await expect(pictures(page)).toHaveCount(1);
    await expect(slipBox(page, 'Your anonymous name')).toHaveClass(isOpen);
    await expect(slipBox(page, 'To')).toHaveText('To Onin');
    await expect(slipBox(page, 'Date')).toHaveText('Date 2 Jan 2027');
    await expect(slipBox(page, HERE)).toHaveClass(isWaiting);
    await expect(typed(page)).toHaveText('');
    await goTo(1.1);
    await expect(typed(page)).toHaveText(/^Frie?$/);
    await goTo(2);
    await expect(typed(page)).toHaveText('Friend');
    expect(await moves(page)).toEqual([]);

    // On the same slip, that one opens, and the message types itself.
    const places = async () => Promise.all((await pictures(page).locator('.slip-box').all()).map((box) => box.boundingBox()));
    const before = await places();
    await goTo(3.6);
    expect(await places()).toEqual(before);
    expect(await moves(page)).toEqual([]);
    await expect(slipBox(page, 'Your anonymous name')).toHaveText('Your anonymous name Friend');
    await expect(slipBox(page, 'Your anonymous name')).not.toHaveClass(isOpen);
    await expect(slipBox(page, HERE)).toHaveClass(isOpen);
    await expect(typed(page)).toHaveText('');
    await goTo(5.1);
    await expect(typed(page)).toHaveText(/^Salamat, Onin\. You h[elpd]*$/);
    await goTo(6.4);
    await expect(typed(page)).toHaveText(MESSAGE);
    await expect(page.locator('.envelope-front')).toBeHidden();
    expect(await lineAround(strip)).toBe('none');

    // The red envelope comes up over the slip. Its back is behind the slip, its front before it.
    await goTo(7.1);
    expect(await moves(page)).toEqual(['envelope-comes', 'envelope-comes']);
    await settle(page);
    await expect(page.locator('.envelope-front').getByText('Onin')).toBeVisible();

    // The white copy slides into it. The pink one was under it all the time.
    await goTo(7.9);
    expect(await moves(page)).toEqual(['copy-slides-in']);
    await expect(pictures(page)).toHaveCount(2);
    await settle(page);
    const [white, picture] = await Promise.all(
        [page.locator('.picture').nth(1).locator('.slip'), page.locator('.pictures')].map((part) => part.boundingBox()),
    );
    expect(white.y).toBeGreaterThanOrEqual(picture.y + picture.height - 1);

    // The envelope goes to Onin. What stays is the pink copy, and the strip says where it is.
    await goTo(8.6);
    expect(await moves(page)).toEqual(['envelope-goes', 'envelope-goes']);
    await settle(page);
    const envelope = await page.locator('.envelope-front').boundingBox();
    expect(envelope.x).toBeGreaterThanOrEqual(picture.x + picture.width - 1);
    await expect(pictures(page)).toHaveCount(1);
    await expect(pictures(page).locator('.slip')).toHaveClass(/is-copy/);
    await expect(pictures(page).locator('.slip-box')).toHaveText([
        'Your anonymous name Friend',
        'To Onin',
        'Date 2 Jan 2027',
        `${HERE} ${MESSAGE}`,
    ]);
    expect(await lineAround(strip)).toBe('solid');
    await goTo(9.3);
    expect(await moves(page)).toEqual([]);
    await expect(page.locator('.envelope-front')).toBeHidden();

    // The caption under the slip never changes.
    await expect(howTo(page).getByText('How to use')).toBeVisible();
});

test('check 19: its button pauses it and plays it again', async ({ page }) => {
    const goTo = await open(page);
    const pauseIcon = howTo(page).locator('button svg').first();
    const playIcon = howTo(page).locator('button svg').last();
    await expect(pauseIcon).toBeVisible();
    await expect(playIcon).toBeHidden();

    // While the message is being typed, and while the envelope comes.
    for (const second of [5, 7.1]) {
        await goTo(second);
        await button(page, 'Pause').tap();
        await expect(button(page, 'Pause')).toBeHidden();
        await expect(pauseIcon).toBeHidden();
        await expect(playIcon).toBeVisible();

        const words = await typed(page).textContent();
        const places = () =>
            page.evaluate(() =>
                document.getAnimations().map(({ playState, pending, currentTime }) => [playState, pending, currentTime]),
            );
        // "Pending" means that the browser is still about to stop it.
        await expect.poll(async () => (await places()).every(([state, pending]) => state === 'paused' && !pending)).toBe(true);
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
    await pass(page, 1200);
    await expectStep(page, WRITE, 8.3);
    await pass(page, 300);
    await expectStep(page, READ, 8.6);
});

test('check 19: it follows the theme, also while it plays', async ({ page }) => {
    const goTo = await open(page);
    // The background and the text of the message on the slip that shows.
    const colors = () =>
        pictures(page).evaluate((picture) => {
            const box = getComputedStyle(picture.querySelector('.is-open, .is-copy .slip-confession'));

            return [box.backgroundColor, box.color];
        });

    for (const [second, paper] of [
        [2, WHITE],
        [6, WHITE],
        [10, PINK],
    ]) {
        await goTo(second);
        expect(await colors(), `at ${second} s`).toEqual([paper.light, INK.light]);
        await button(page, 'Dark').tap();
        expect(await colors(), `at ${second} s`).toEqual([paper.dark, INK.dark]);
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
        const slip = `Your anonymous name Friend To Onin Date 2 Jan 2027 ${HERE}`;
        await expect(page.locator('.picture')).toHaveText([
            `${PICK} ${slip}`,
            `${WRITE} ${slip} ${MESSAGE}`,
            `${READ} Onin ${slip} ${MESSAGE}`,
        ]);
        await expect(pictures(page)).toHaveCount(3);
        await expect(button(page, 'Pause')).toBeHidden();
        expect(await moves(page)).toEqual([]);

        const { seeThrough, places } = await howTo(page).evaluate((root) => ({
            seeThrough: [...root.querySelectorAll('.picture, .picture *')]
                .filter((element) => Number(getComputedStyle(element).opacity) < 1)
                .map((element) => element.className),
            // From top to bottom: a caption, its slip, the next caption. The envelope comes
            // before the pink copy, and then its strip and the caption of them all.
            places: [...root.querySelectorAll('.caption, .slip, .envelope, .your-copy, .how-to-end')].map((element) => {
                const { top, bottom } = element.getBoundingClientRect();

                return [top, bottom];
            }),
        }));
        expect(seeThrough).toEqual([]);
        expect(places).toHaveLength(9);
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
        await expect.poll(() => markedCaptions(page), { intervals: [50] }).toEqual([caption]);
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
            const { top } = document.querySelector('.how-to-slip').getBoundingClientRect();

            window.scrollBy(0, top - window.innerHeight * (1 - part));
        }, part);

    const { height } = await page.locator('.how-to-slip').boundingBox();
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
    - listitem: ${PICK}
    - listitem: ${WRITE}
    - listitem: ${READ}
  - button "Pause"
  - paragraph: How to use`;

    for (const second of [2, 6, 10]) {
        await goTo(second);
        expect(await howTo(page).ariaSnapshot(), `at ${second} s`).toBe(steps);
    }

    // The keyboard can't get into a picture either, and it works on Pause.
    await expect(page.locator('.picture').locator('a, button, input, textarea, [tabindex]')).toHaveCount(0);
    await button(page, 'Pause').press('Enter');
    await expect(button(page, 'Play')).toBeFocused();
});

test('it moves only with transform, and the page around it stays in place', async ({ page }) => {
    const goTo = await open(page);
    const changes = new Set();
    const sizes = [];

    for (const second of [2, 6, 7.1, 7.9, 8.6, 10]) {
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

        // Also while the envelope is on its way.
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

    expect([...changes]).toEqual(['transform']);
    for (const size of sizes) {
        expect(size).toEqual(sizes[0]);
    }
});

test('the main button works even if the script never loads', async ({ page }) => {
    await page.route('**/*.js', (route) => route.abort());
    await page.goto('/');

    // The first picture is there, with the three captions.
    await expect(pictures(page)).toHaveCount(1);
    await expect(pictures(page).locator('.slip-box')).toHaveText([
        /^\s*Your anonymous name\s+Friend\s*$/,
        /^\s*To\s+Onin\s*$/,
        /^\s*Date\s+\d+ \w+ \d+\s*$/,
        /^\s*Write your confession here\s*$/,
    ]);
    await expect(howTo(page).getByRole('listitem')).toHaveText([PICK, WRITE, READ]);
    await expect(button(page, 'Pause')).toBeHidden();
    await button(page, 'Say it Anonymously').tap();
    await expect(nameBox(page)).toBeVisible();
});

test('with text at twice its size, the captions stay apart and the date stays whole', async ({ page }) => {
    const goTo = await open(page);
    await goTo(2);

    for (const width of [360, 900, 1280]) {
        await page.setViewportSize({ width, height: 640 });
        await page.evaluate(() => (document.documentElement.style.fontSize = '200%'));

        const { overlaps, dateLines, tooWide } = await page.evaluate(() => {
            const parts = [...document.querySelectorAll('.steps li, .steps button')].map((part) => part.getBoundingClientRect());
            const date = document.createRange();
            date.selectNodeContents(document.querySelector('.slip-date .slip-text'));

            return {
                overlaps: parts.flatMap((one, i) =>
                    parts
                        .slice(i + 1)
                        .filter((other) => one.left < other.right && one.right > other.left && one.top < other.bottom && one.bottom > other.top),
                ).length,
                dateLines: new Set([...date.getClientRects()].map(({ top }) => top)).size,
                tooWide: document.documentElement.scrollWidth - window.innerWidth,
            };
        });
        expect(overlaps, `captions at ${width} px`).toBe(0);
        expect(dateLines, `the date at ${width} px`).toBe(1);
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
            const captions = await Promise.all((await howTo(page).getByRole('listitem').all()).map((caption) => caption.boundingBox()));

            // Side by side in one row, with a line between them.
            for (const [i, caption] of captions.slice(1).entries()) {
                expect(caption.x - captions[i].x - captions[i].width, `captions at ${width} px`).toBeCloseTo(1);
                expect(caption.y, `captions at ${width} px`).toBe(captions[0].y);
                expect(caption.height, `captions at ${width} px`).toBe(captions[0].height);
            }
        }
    });
}
