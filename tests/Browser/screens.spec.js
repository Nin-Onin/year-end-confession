import { check, WIDTHS } from './layout.js';
import {
    alert,
    answer,
    BLANK,
    box,
    button,
    CLOSED,
    expect,
    logIn,
    nameBox,
    NOT_SENT,
    sendAndWait,
    test,
    TOO_LONG,
    typeLogin,
    unique,
    writeAs,
} from './site.js';

/*
 * Check 17: opens every screen at every width, with the lights on and off, and saves pictures of
 * each one in test-results/screens. Look at the pictures too: a test can't see everything.
 * answer.spec.js and welcome.spec.js cover what moves.
 */

const LONGEST_NAME = 'W'.repeat(40);
const LONG_TEXT = `Salamat, Onin.\n\nhttps://example.com/${'a-very-long-address/'.repeat(8)}\n\n${'You helped me more than you know. '.repeat(6)}`;

// So nothing is halfway through a move while it's checked.
test.beforeEach(({ page }) => page.emulateMedia({ reducedMotion: 'reduce' }));

test('Welcome', async ({ page }) => {
    await page.goto('/');
    await check(page, 'welcome');

    await button(page, "That's me. Sort of.").tap();
    await expect(alert(page)).toHaveText('Even a mystery needs a name. Type anything.');
    await expect(nameBox(page)).toBeFocused();
    await check(page, 'welcome-blank');

    await nameBox(page).fill(`${LONGEST_NAME}W`);
    await button(page, "That's me. Sort of.").tap();
    await expect(alert(page)).toHaveText("That's over 40 characters. Try a shorter one.");
    await check(page, 'welcome-too-long');
});

test('What can Onin see?', async ({ page }) => {
    await page.goto('/privacy');
    await check(page, 'privacy');
});

test('Write', async ({ page }) => {
    await writeAs(page, LONGEST_NAME);
    await button(page, 'That hurt').tap();
    await check(page, 'write');

    await button(page, 'Slip it under the door').tap();
    await expect(alert(page)).toHaveText(BLANK);
    await check(page, 'write-blank');

    await box(page).fill('Salamat, Onin. '.repeat(310));
    await check(page, 'write-counter');
    await box(page).fill('Salamat, Onin. '.repeat(334));
    await button(page, 'Slip it under the door').tap();
    await expect(alert(page)).toHaveText(TOO_LONG);
    await check(page, 'write-too-long');

    await page.setExtraHTTPHeaders({ 'X-Test-Database-Down': '1' });
    await box(page).fill(LONG_TEXT);
    await button(page, 'Slip it under the door').tap();
    await check(page, 'write-confirm');
    await button(page, 'Let it go').tap();
    await expect(alert(page)).toHaveText(NOT_SENT);
    await check(page, 'write-not-sent');

    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await button(page, 'Let it go').tap();
    await expect(alert(page)).toHaveText(CLOSED);
    await check(page, 'write-shut');
});

test('after sending', async ({ page }) => {
    await writeAs(page, 'Mango Float');
    // Without the script it stays, so there's time to look at it. answer.spec.js covers the real one.
    await page.locator('[data-answer]').evaluate((scene) => {
        scene.querySelector('[data-quote]').textContent =
            "2027 didn't come with instructions. Neither did you, and look how far you got.";
        scene.hidden = false;
    });
    await expect(answer(page)).toBeVisible();
    await check(page, 'answer');
});

test('Sent and My confessions', async ({ page }) => {
    await page.goto('/mine');
    await check(page, 'mine-empty');

    await writeAs(page, 'Extra Rice');
    await sendAndWait(page, unique());
    await writeAs(page, LONGEST_NAME);
    await sendAndWait(page, unique(LONG_TEXT));
    await check(page, 'sent');

    await button(page, 'My confessions').tap();
    await expect(page.getByRole('listitem')).toHaveCount(2);
    await check(page, 'mine');
    await page.getByText('Sharing this phone? Hide these.').tap();
    await expect(button(page, 'Yes, hide them')).toBeVisible();
    await check(page, 'mine-hide');
});

test('while the door is shut', async ({ page }) => {
    await writeAs(page, 'Mango Float');
    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });

    for (const [path, name] of [
        ['/', 'welcome'],
        ['/write', 'write'],
        ['/mine', 'mine'],
    ]) {
        await page.goto(path);
        await expect(page.getByText(CLOSED)).toBeVisible();
        await check(page, `shut-${name}`);
    }

    // Someone who had just sent one.
    await page.setExtraHTTPHeaders({});
    await page.goto('/write');
    await sendAndWait(page, unique());
    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await page.goto('/sent');
    await expect(page.getByText(CLOSED)).toBeVisible();
    await check(page, 'shut-sent');
});

test("Onin's login", async ({ page }) => {
    await page.goto('/admin/login');
    await check(page, 'login');
    for (let i = 0; i < 5; i++) {
        await typeLogin(page, `${'someone.with.a.long.name'.repeat(2)}@example.com`, 'another password');
        await expect(alert(page)).toHaveText('Wrong key. Check the email and the password, then try again.');
    }
    await check(page, 'login-wrong');
    await typeLogin(page, 'someone@example.com', 'another password');
    await expect(alert(page)).toHaveText('Too many wrong keys. Wait 15 minutes and try again.');
    await check(page, 'login-too-many');
});

test("Onin's page", async ({ page, save }) => {
    const id = unique('').trim();
    await logIn(page, id);
    await check(page, 'admin-empty');

    await save([
        [LONGEST_NAME, LONG_TEXT],
        ['Extra Rice', 'It bothered me when you stopped replying. I thought I did something wrong. '.repeat(3)],
        ['Mango Float', 'Salamat, Onin. You helped me more than you know.'],
        ['Ñ 😀', `=1+1\n\n\n${'w'.repeat(300)}`],
        ...Array.from({ length: 22 }, (_, i) => [`Definitely Not Me ${i + 1}`, 'Salamat, Onin.']),
    ].map(([preferred_name, confession], i) => ({
        preferred_name,
        confession: `${confession}\n${id}`,
        confessed_at: new Date(Date.UTC(2027, 0, 2, 13, 14) - i * 3_600_000).toISOString(),
    })));
    await page.goto('/admin');
    await expect(page.getByText('Page 1 of 2')).toBeVisible();
    await check(page, 'admin');

    while ((await button(page, 'Read all').count()) > 0) {
        await button(page, 'Read all').first().tap();
    }
    await check(page, 'admin-read-all');

    const row = page.getByRole('row').filter({ has: page.locator('bdi', { hasText: 'Extra Rice' }) });
    await row.locator('.delete summary').tap();
    await expect(row.getByText("Delete this for good? You can't get it back.")).toBeVisible();
    await check(page, 'admin-delete');

    await page.getByRole('link', { name: 'Older' }).tap();
    await expect(page.getByText('Page 2 of 2')).toBeVisible();
    await check(page, 'admin-last-page');
});

test("pictures from before, and Onin's page while the door is shut", async ({ addPictures, browser, page }) => {
    const text = unique();
    const sender = await (await browser.newContext()).newPage();
    await writeAs(sender, 'Mango Float');
    await sendAndWait(sender, text);
    // Upright, wide, very tall and tiny.
    await addPictures(text, [[300, 400], [1200, 400], [100, 1500], [2, 2]]);

    await logIn(page, text, { 'X-Test-Switched-Off': '1' });
    await expect(button(page, 'Open the door')).toBeVisible();
    await allLoaded(page.locator('td img'));
    await check(page, 'admin-pictures');
});

test('the error pages', async ({ page }) => {
    await page.goto('/no-such-page');
    await expect(page.getByRole('heading', { name: 'Wrong door.' })).toBeVisible();
    await check(page, 'error-not-found');

    await page.goto('/_test/expired');
    await expect(page.getByRole('heading', { name: 'You stood here too long.' })).toBeVisible();
    await check(page, 'error-expired');

    await page.setExtraHTTPHeaders({ 'X-Test-Database-Down': '1' });
    await page.goto('/');
    await expect(page.getByRole('heading', { name: 'The door is stuck.' })).toBeVisible();
    await check(page, 'error-server');

    await page.setExtraHTTPHeaders({});
    await button(page, 'Try the door again').tap();
    await expect(nameBox(page)).toBeVisible();
});

test('every public screen starts with the logo and the way to My confessions', async ({ page }) => {
    await writeAs(page, 'Mango Float');
    await sendAndWait(page, unique());
    const top = page.getByRole('banner');
    const link = (name) => top.getByRole('link', { name, exact: true });

    for (const path of ['/', '/name', '/write', '/sent', '/mine', '/privacy', '/no-such-page']) {
        await page.goto(path);
        await page.setViewportSize({ width: 1024, height: 640 });
        await expect(link('Say It to Onin'), path).toHaveAttribute('href', '/');
        await expect(link('My confessions'), path).toHaveAttribute('href', '/mine');

        await page.setViewportSize({ width: 360, height: 640 });
        await expect(link('Say It to Onin'), path).toHaveAttribute('href', '/');
        await expect(link('My confessions'), path).toHaveCount(0);
    }

    // On a phone it sits under the main button on Welcome.
    await page.goto('/');
    const [start, mine, next] = await Promise.all(
        [
            button(page, "That's me. Sort of."),
            page.getByRole('main').getByRole('link', { name: 'My confessions' }),
            page.getByRole('heading', { name: 'One fake name. One true thing.' }),
        ].map((part) => part.boundingBox()),
    );
    expect(mine.y).toBeGreaterThan(start.y + start.height);
    expect(mine.y + mine.height).toBeLessThan(next.y);
});

test('the keyboard gets to every control, and a line shows where it is', async ({ page, browserName }) => {
    // Safari skips links, unless someone turns that off in its settings. A test can't.
    const reachable = (browserName === 'webkit' ? '' : 'a, ') + 'button, summary, input, textarea';
    const tabThrough = async (path, prepare = async () => {}) => {
        for (const colorScheme of ['light', 'dark']) {
            await page.emulateMedia({ colorScheme });
            await page.goto(path);
            await prepare();
            const controls = await page.locator(reachable).filter({ visible: true }).count();
            const reached = new Set();

            // After the last one, the keyboard leaves the page once and starts at its top again.
            for (let i = 0; i < controls + 5 && reached.size < controls; i++) {
                await page.keyboard.press('Tab');
                const found = await page.evaluate(() => {
                    const one = document.activeElement;

                    if (one === document.body) {
                        return null;
                    }

                    // In a box to write in, the line goes around the whole note.
                    const lined = one.matches('input, textarea') ? one.closest('.note') : one;
                    const { outlineStyle, outlineWidth, outlineColor } = getComputedStyle(lined);
                    const behind = (part) => {
                        const { backgroundColor } = getComputedStyle(part);

                        return backgroundColor === 'rgba(0, 0, 0, 0)' ? behind(part.parentElement) : backgroundColor;
                    };

                    return {
                        place: [...document.querySelectorAll('*')].indexOf(one),
                        words: one.getAttribute('aria-label') ?? (one.textContent.trim() || one.name),
                        line: `${outlineStyle} ${outlineWidth}`,
                        colors: [outlineColor, behind(lined.parentElement)],
                    };
                });

                if (found) {
                    const where = `"${found.words}" on ${path} in ${colorScheme}`;
                    expect(found.line, where).toBe('solid 3px');
                    expect(contrastBetween(...found.colors), where).toBeGreaterThanOrEqual(3);
                    reached.add(found.place);
                }
            }

            expect(reached.size, `${path} in ${colorScheme}`).toBe(controls);
        }
    };

    const text = unique();
    await writeAs(page, 'Mango Float');
    await sendAndWait(page, text);
    for (const path of ['/', '/name', '/sent', '/privacy', '/admin/login']) {
        await tabThrough(path);
    }
    await tabThrough('/mine', () => page.getByText('Sharing this phone? Hide these.').tap());
    // With a starter that was tapped, and with the last question.
    await tabThrough('/write', async () => {
        await button(page, 'Crush').tap();
        await box(page).fill('Okay. I like…');
        await button(page, 'Slip it under the door').tap();
    });
    await logIn(page, text);
    await tabThrough('/admin', () => page.locator('.delete summary').tap());
});

test('check 17: from 900 px the door has two leaves, and below that the first thing to do comes first', async ({ page }) => {
    await writeAs(page, 'Mango Float');
    await sendAndWait(page, unique());

    for (const path of ['/', '/write', '/sent', '/privacy', '/admin/login']) {
        await page.goto(path);
        const leaves = page.locator('.leaf');
        await expect(leaves).toHaveCount(2);

        for (const width of WIDTHS) {
            await page.setViewportSize({ width, height: 640 });
            const [first, second] = await Promise.all([0, 1].map((one) => leaves.nth(one).boundingBox()));
            const where = `${path} at ${width} px`;

            if (width < 900) {
                expect(first.y + first.height, where).toBeLessThanOrEqual(second.y);
                expect(first.x, where).toBe(second.x);
            } else {
                expect(first.x + first.width, where).toBeLessThanOrEqual(second.x);
                expect(first.y, where).toBe(second.y);
                // The gap is in the middle of the door.
                expect(Math.abs(first.width - second.width), where).toBeLessThanOrEqual(1);
            }
        }
    }
});

test('check 32: people find what to do on the first screen', async ({ page }) => {
    await page.goto('/');

    for (const [width, height] of [[360, 640], [390, 664], [430, 740], [768, 1024], [1024, 640], [1366, 650], [1440, 800]]) {
        await page.setViewportSize({ width, height });
        const { y, height: high } = await nameBox(page).boundingBox();
        expect(y + high, `the box for the name at ${width} by ${height} px`).toBeLessThan(height);
    }

    await page.setViewportSize({ width: 360, height: 640 });
    await writeAs(page, 'Mango Float');

    for (const [width, height] of [[360, 640], [390, 664], [1366, 650]]) {
        await page.setViewportSize({ width, height });
        const { y } = await box(page).boundingBox();
        // With room for the first line.
        expect(y + 32, `the box to write in at ${width} by ${height} px`).toBeLessThan(height);
    }
});

test('on a phone, the button to send stays in sight above the keyboard and never hides the text', async ({ page }) => {
    const LINE = 32;
    // What an open keyboard leaves of the screen.
    const height = 300;
    await writeAs(page, 'Mango Float');
    await box(page).tap();
    await page.setViewportSize({ width: 360, height });

    for (let line = 1; line <= 10; line++) {
        await page.keyboard.type(`${line > 1 ? '\n' : ''}Line ${line}`);
        const [text, send] = await Promise.all([box(page), button(page, 'Slip it under the door')].map((part) => part.boundingBox()));
        const endOfText = text.y + line * LINE;

        expect(send.y + send.height, `line ${line}`).toBeLessThanOrEqual(height);
        expect(endOfText, `line ${line}`).toBeLessThanOrEqual(send.y);
        expect(endOfText - LINE, `line ${line}`).toBeGreaterThanOrEqual(0);
    }
});

/** From 1 to 21, as WCAG counts it. */
function contrastBetween(...colors) {
    const [darker, lighter] = colors
        .map((color) => color.match(/[\d.]+/g).map((part) => part / 255))
        .map((color) => color.map((part) => (part <= 0.04045 ? part / 12.92 : ((part + 0.055) / 1.055) ** 2.4)))
        .map(([red, green, blue]) => 0.2126 * red + 0.7152 * green + 0.0722 * blue)
        .sort((one, other) => one - other);

    return (lighter + 0.05) / (darker + 0.05);
}

async function allLoaded(images) {
    await expect(images).toHaveCount(4);
    for (const image of await images.all()) {
        await image.scrollIntoViewIfNeeded();
        await expect(image).toHaveJSProperty('complete', true);
    }
}
