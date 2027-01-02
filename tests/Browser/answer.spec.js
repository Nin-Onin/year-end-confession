import { answer, box, button, comeBackFromMemory, expect, sentHeading, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, section 9, and check 33: what happens right after a confession is saved. Two other
 * files cover someone who leaves halfway (back-button.spec.js) and a confession that isn't
 * saved (nothing-is-lost.spec.js).
 *
 * The page's clock stands still here, and each test moves it on. So it doesn't matter how fast
 * the computer is.
 */

const THANKS =
    'for finally hitting send on what your heart kept saving as a draft, because it landed safely, it was truly felt, and it matters more than you know.';
const QUOTE =
    "The voice that shook while telling the truth is the same one that can someday say, 'I made it.' Start scared, stay true, and don't stop until your dream knows your name.";

/* From the table in the spec, in milliseconds. */
const IS_A_SHEET = 600;
const IS_A_PLANE = 2150;
const IS_GONE = 3000;
const HAS_LANDED = 5200;
const QUOTE_OPENS = 7000;
const THE_END = 20_000;

/** A phone, the same phone on its side, and a computer. */
const SCREENS = [[360, 640], [740, 360], [1366, 700]];

const slip = (page) => answer(page).locator('.slip');
const quoteBox = (page) => page.locator('.answer-quote');
const shook = (page) => page.locator('[aria-hidden] .shook');
const seeYourCopy = (page) => button(page, 'See your copy');
/** The words of the thank-you that are there so far, and the typed letters of the quote. */
const said = async (page) => (await page.locator('.answer-thanks .is-in').allTextContents()).join(' ');
const typed = async (page) => (await page.locator('.answer-quote .is-typed').allTextContents()).join('');

/** Sends something, and stops the clock in the moment when the animation starts. */
async function sendAndStop(page, text = unique(), name = 'Secret Admirer') {
    // The next page never comes, so there's time to look at this one.
    await page.route('**/sent', (route) => route.fulfill({ status: 204 }));
    await page.clock.install();
    await writeAs(page, name);
    await sendFromHere(page, text);
}

/** Lets this much time pass, in the longest steps that the script takes: a tenth of a second. */
async function pass(page, time) {
    for (; time > 0; time -= 100) {
        await page.clock.fastForward(Math.min(time, 100));
    }
}

async function sendFromHere(page, text) {
    await page.clock.resume();
    await box(page).fill(text);
    await button(page, 'Send to ONIN').tap();
    await page.clock.pauseAt(await page.evaluate(() => Date.now() + 500));
    await button(page, 'Yes, send it').tap();
    await expect(answer(page)).toBeVisible();
}

test('check 33: once it is saved, it flies to the thank-you, which stays until someone goes on', async ({ page, savedRows }) => {
    const text = unique();
    await sendAndStop(page, text);

    expect(await savedRows(text)).toHaveLength(1);
    // Nothing of the page behind it is left to tap.
    expect(await answer(page).boundingBox()).toEqual({ x: 0, y: 0, width: 360, height: 640 });

    await pass(page, THE_END);
    await page.clock.fastForward(60_000);
    await expectTheEnd(page);

    await page.unroute('**/sent');
    await seeYourCopy(page).tap();
    await expect(sentHeading(page)).toBeVisible();
});

test("the paper is the sender's own slip, and it lifts off from the same place", async ({ page }) => {
    await sendAndStop(page, `  <b>Salamat</b>, Onin.\n\n${'You helped me more than you know. '.repeat(20)}`, 'W'.repeat(40));

    const written = await page.locator('[data-write] .slip').boundingBox();
    const sheet = await shapeOf(page);
    expect(Math.abs(sheet.left - written.x)).toBeLessThan(1);
    expect(Math.abs(sheet.right - written.x - written.width)).toBeLessThan(1);

    const print = page.locator('.paper-print');
    await expect(print.locator('text')).toHaveText([
        'Your anonymous name', `${'W'.repeat(22)}…`,
        'To', 'Onin',
        'Date', /^\d{1,2} \w{3} \d{4}$/,
        'Write your confession here', /^<b>Salamat<\/b>, Onin\./,
    ]);
    // As much of it as fits.
    const lines = await print.locator('tspan').allTextContents();
    expect(lines).toHaveLength(8);
    expect(Math.max(...lines.map((line) => line.length))).toBeLessThanOrEqual(23);
    expect(lines.join(' ')).toMatch(/^<b>Salamat<\/b>, Onin\. You helped me more than you know\. You helped/);
});

test('words that are wider than most stay on the paper too', async ({ page }) => {
    await sendAndStop(page, `${'😂'.repeat(25)} ${'谢'.repeat(25)} ${'ha'.repeat(20)}`, '😂'.repeat(40));

    const sheet = await shapeOf(page);
    const print = await page.locator('.plane g[transform]:not([hidden]) use').boundingBox();
    // Some browsers count the lines around it too.
    expect(print.x).toBeGreaterThan(sheet.left - 4);
    expect(print.x + print.width).toBeLessThan(sheet.right + 4);

    const lines = await page.locator('.paper-print tspan').allTextContents();
    expect(lines).not.toContain('');
    expect(lines.join('').replaceAll(' ', '')).toBe(`${'😂'.repeat(25)}${'谢'.repeat(25)}${'ha'.repeat(20)}`);
});

for (const [width, height] of SCREENS) {
    test(`it folds itself, flies off and lands on the slip, at ${width} by ${height} px`, async ({ page }) => {
        await page.setViewportSize({ width, height });
        await sendAndStop(page);

        // The whole sheet, with room around it.
        await pass(page, IS_A_SHEET);
        const sheet = await shapeOf(page);
        expect((sheet.bottom - sheet.top) / (sheet.right - sheet.left)).toBeCloseTo(326 / 240, 2);
        expect(isOnScreen(sheet, width, height)).toBe(true);

        // Folded, with its red side out. It's still all there.
        await pass(page, IS_A_PLANE - IS_A_SHEET);
        const plane = await shapeOf(page);
        expect(plane.right - plane.left).toBeLessThan(0.5 * (sheet.right - sheet.left));
        expect(plane.redParts).toBeGreaterThanOrEqual(2);
        expect(isOnScreen(plane, width, height)).toBe(true);

        // Away. It went over the right edge of the screen, and comes back from the left.
        await pass(page, IS_GONE - IS_A_PLANE);
        let last = await shapeOf(page);
        expect(last.right).toBeLessThan(0);

        // From here it never jumps, and no part of it ever gets into the slip.
        for (let moment = IS_GONE + 50; moment <= HAS_LANDED; moment += 50) {
            await page.clock.fastForward(50);
            const now = await shapeOf(page);
            const where = `after ${moment} ms`;

            expect(Math.hypot(now.nose.x - last.nose.x, now.nose.y - last.nose.y), where).toBeLessThan(80);
            expect(now.bottom, where).toBeLessThan((await topOf(slip(page))) + 1);
            last = now;
        }

        await pass(page, 500);
        await expectItSitsOnTheSlip(page, '');
    });
}

test('the thank-you comes word by word, and "landed safely" as the plane lands', async ({ page }) => {
    await sendAndStop(page);

    await pass(page, IS_GONE);
    expect(await said(page)).toBe('');

    await pass(page, HAS_LANDED - IS_GONE);
    expect(await said(page)).toBe('Thank you Secret Admirer for finally hitting send on what your heart kept saving as a draft, because it landed safely,');
    await expectItSitsOnTheSlip(page, '');

    await pass(page, QUOTE_OPENS - HAS_LANDED);
    expect(await said(page)).toBe(`Thank you Secret Admirer ${THANKS}`);
});

test('then the quote types itself, with a voice that is steady at "I made it."', async ({ page }) => {
    await sendAndStop(page);
    const typeUntil = async (words) => {
        for (let tries = 0; !(await typed(page)).includes(words); tries++) {
            expect(tries, `"${words}" never came`).toBeLessThan(100);
            expect(QUOTE.startsWith(await typed(page))).toBe(true);
            await pass(page, 100);
        }
    };

    await pass(page, QUOTE_OPENS - 100);
    await expect(quoteBox(page)).toHaveClass(/is-waiting/);
    await pass(page, 200);
    await expect(quoteBox(page)).toHaveClass(/is-open/);
    expect(await typed(page)).toBe('');

    await typeUntil('The voice that shook');
    await expect(shook(page)).toHaveClass(/is-shaking/);
    await typeUntil("'I made it.' S");
    await expect(shook(page)).not.toHaveClass(/is-shaking/);
    await typeUntil(QUOTE);
    await expect(page.locator('.has-caret')).toHaveCount(1);

    await pass(page, 2000);
    await expect(page.locator('.has-caret')).toHaveCount(0);
    await expect(quoteBox(page)).not.toHaveClass(/is-open/);
});

test('nobody has to wait: a tap shows all of it, and then a key goes on', async ({ page }) => {
    await sendAndStop(page);
    await pass(page, 1000);

    await page.touchscreen.tap(180, 40);
    await pass(page, 50);
    await expectTheEnd(page);

    await page.unroute('**/sent');
    await page.keyboard.press('Enter');
    await expect(sentHeading(page)).toBeVisible();
});

test('someone with a keyboard can go on at any moment', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');

    for (const goOn of [
        () => page.keyboard.press('Escape'),
        async () => {
            // The page behind it is finished, so this is the only place to go to.
            await page.keyboard.press('Tab');
            await page.keyboard.press('Tab');
            await expect(seeYourCopy(page)).toBeFocused();
            // It skips the second tap of a double tap, which is no more than 0.4 seconds later.
            await page.waitForTimeout(450);
            await page.keyboard.press('Enter');
        },
    ]) {
        await box(page).fill(unique());
        await button(page, 'Send to ONIN').tap();
        await button(page, 'Yes, send it').tap();
        await expect(answer(page)).toBeFocused();
        await goOn();
        await expect(sentHeading(page), String(goOn)).toBeVisible();
        await button(page, 'Write another').tap();
    }
});

test('a double tap on "Yes, send it" and a key that is held down skip nothing', async ({ page }) => {
    let opensSent = false;
    await sendAndStop(page);
    page.on('request', (request) => (opensSent ||= request.url().endsWith('/sent')));
    const press = (init) =>
        answer(page).evaluate((scene, init) => scene.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', ...init })), init);

    // In the same moment as it opens.
    await answer(page).evaluate((scene) => {
        scene.click();
        scene.querySelector('button').click();
    });
    await press({});
    await pass(page, 500);
    await press({ repeat: true });
    await pass(page, 100);

    // It's still a sheet of paper, and nothing else is there yet.
    expect(await said(page)).toBe('');
    expect((await shapeOf(page)).redParts).toBe(0);
    expect(opensSent).toBe(false);
});

test('a browser that is too old for the paper plane opens Sent right away', async ({ page }) => {
    await page.addInitScript(() => delete window.ResizeObserver);
    await writeAs(page, 'Secret Admirer');
    await box(page).fill(unique());
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();

    await expect(sentHeading(page)).toBeVisible();
});

test('with reduced motion, all of it is there from the start and nothing moves', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await sendAndStop(page);

    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
    await expectTheEnd(page);
});

test('a small screen and very large text only make it longer', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await sendAndStop(page, unique(), 'The One Who Never Said A Single Word Yet');

    for (const size of ['100%', '200%']) {
        await page.evaluate((size) => (document.documentElement.style.fontSize = size), size);

        for (const [width, height] of [[320, 454], [568, 320], [360, 640], [1280, 720]]) {
            await page.setViewportSize({ width, height });
            const where = `at ${width} by ${height} px with text at ${size}`;

            await seeYourCopy(page).scrollIntoViewIfNeeded();
            await expectInSight(page, seeYourCopy(page), where);
            expect(await answer(page).evaluate((scene) => scene.scrollWidth - scene.clientWidth), where).toBe(0);
            expect(await brokenWords(page), where).toEqual([]);
            await expectItSitsOnTheSlip(page, where);
        }
    }
});

test('a quote that is out of sight comes into view before it is typed', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 454 });
    await sendAndStop(page);

    await pass(page, QUOTE_OPENS - 100);
    expect(await isInSight(page, quoteBox(page))).toBe(false);
    await pass(page, 200);
    await expectInSight(page, quoteBox(page));
    await expectInSight(page, seeYourCopy(page));
});

test('a second confession from the same page flies with its own words', async ({ page }) => {
    await sendAndStop(page, 'First');
    await pass(page, THE_END);
    const parts = await page.locator('.plane > g').count();
    await expect(page.locator('[data-words]')).toHaveText('First');

    await comeBackFromMemory(page);
    await expect(answer(page)).toBeHidden();
    await sendFromHere(page, 'Second');
    expect(await said(page)).toBe('');
    await expect(page.locator('[data-words]')).toHaveText('Second');

    await pass(page, THE_END);
    await expectTheEnd(page);
    await expect(page.locator('.plane > g')).toHaveCount(parts);
});

test('screen readers get both texts in one piece, and nothing of the paper', async ({ page }) => {
    await sendAndStop(page);

    await expect(answer(page)).toBeFocused();
    await expect(answer(page)).toHaveAccessibleDescription(`${THANKS} ${QUOTE}`);
    expect(await answer(page).ariaSnapshot()).toBe(
        [
            '- dialog "Thank you Secret Admirer":',
            '  - heading "Thank you Secret Admirer" [level=2]',
            `  - paragraph: ${THANKS}`,
            '  - paragraph:',
            '    - text: The voice that shook while telling the truth is the same one that can someday say,',
            `    - emphasis: "'I made it.'"`,
            "    - text: Start scared, stay true, and don't stop until your dream knows your name.",
            '  - button "See your copy"',
        ].join('\n'),
    );
});

/** What shows of the paper, in pixels on the screen: its outline, its nose, and its red parts. */
const shapeOf = (page) =>
    page.locator('.plane').evaluate((plane) => {
        const parts = [...plane.querySelectorAll('g[transform]:not([hidden])')];
        const corners = parts.flatMap((part) =>
            part
                .querySelector('.paper-edge')
                .getAttribute('d')
                .match(/-?[\d.]+,-?[\d.]+/g)
                .map((corner) => new DOMPoint(...corner.split(',').map(Number)).matrixTransform(part.getScreenCTM())),
        );
        const xs = corners.map(({ x }) => x);
        const ys = corners.map(({ y }) => y);
        // Every crease goes through the nose, so it's in the same place for all parts.
        const { x, y } = new DOMPoint(0, 0).matrixTransform(parts[0].getScreenCTM());

        return {
            left: Math.min(...xs),
            right: Math.max(...xs),
            top: Math.min(...ys),
            bottom: Math.max(...ys),
            nose: { x, y },
            redParts: parts.filter((part) => part.querySelector('.paper-back')).length,
        };
    });

const isOnScreen = ({ left, right, top, bottom }, width, height) => left > 0 && right < width && top > 0 && bottom < height;

const topOf = async (part) => (await part.boundingBox()).y;

/** Whether all of it is on the screen, from top to bottom. */
async function isInSight(page, part) {
    const { y, height } = await part.boundingBox();

    return y >= 0 && y + height <= page.viewportSize().height;
}

/** It can still be on its way. */
const expectInSight = (page, part, message) => expect.poll(() => isInSight(page, part), { message }).toBe(true);

/** Its keel lies on the edge of the slip, with the nose near the right corner. */
async function expectItSitsOnTheSlip(page, where) {
    // After another screen size, the script has to measure again first.
    await expect(async () => {
        const { bottom, nose } = await shapeOf(page);
        const { x, y, width } = await slip(page).boundingBox();

        expect(Math.abs(bottom - y), where).toBeLessThan(3);
        expect(Math.abs(nose.y - y), where).toBeLessThan(3);
        expect(nose.x, where).toBeGreaterThan(x + width - 60);
        expect(nose.x, where).toBeLessThan(x + width);
    }).toPass({ timeout: 5000 });
}

/** The words that go on in the next line. Each letter of the quote is an element of its own. */
const brokenWords = (page) =>
    page.locator('.answer-quote [aria-hidden]').evaluate((quote) => {
        const tops = new Map();
        let word = 0;

        for (const letter of quote.querySelectorAll('.is-typed')) {
            word += letter.textContent === ' ';
            tops.set(word, [...(tops.get(word) ?? []), ...(letter.textContent === ' ' ? [] : [Math.round(letter.getBoundingClientRect().top)])]);
        }

        return [...tops].filter(([, tops]) => new Set(tops).size > 1).map(([word]) => quote.textContent.split(' ')[word]);
    });

/** Everything is in its place, in both themes and on each screen. */
async function expectTheEnd(page) {
    const isDone = () => page.evaluate(() => document.getAnimations().length === 0);

    expect(await said(page)).toMatch(/^Thank you /);
    expect(await said(page)).toContain(THANKS);
    expect(await typed(page)).toBe(QUOTE);
    // The last words still fade in.
    await expect.poll(isDone).toBe(true);

    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme });

        for (const [width, height] of SCREENS) {
            await page.setViewportSize({ width, height });
            const where = `at ${width} by ${height} px in ${colorScheme}`;

            await expectItSitsOnTheSlip(page, where);
            await expectInSight(page, slip(page), where);
            // Paper is white and red, also over a dark page.
            await expect(page.locator('.paper').first(), where).toHaveCSS('fill', 'rgb(255, 255, 255)');
            await expect(page.locator('.paper-back').first(), where).toHaveCSS('fill', 'rgb(207, 16, 32)');
        }
    }

    await page.emulateMedia({ colorScheme: 'light' });
    await page.setViewportSize({ width: 360, height: 640 });
}
