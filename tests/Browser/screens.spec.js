import { check } from './layout.js';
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
 * Check 17: opens every screen at every width, in light and in dark, and saves pictures of
 * each one in test-results/screens. Look at the pictures too: a test can't see everything.
 * how-to.spec.js does the same for Welcome at three moments of its animation.
 */

const LONGEST_NAME = 'W'.repeat(40);
const LONG_TEXT = `Salamat, Onin.\n\nhttps://example.com/${'a-very-long-address/'.repeat(8)}\n\n${'You helped me more than you know. '.repeat(6)}`;

test('Welcome', async ({ page }) => {
    // So the animation can't be halfway through a move while it's checked.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    await expect(button(page, 'Say it Anonymously')).toBeVisible();
    await check(page, 'welcome');
});

test('Name and What Onin can see', async ({ page }) => {
    await page.goto('/privacy');
    await check(page, 'privacy');

    await page.goto('/name');
    await check(page, 'name');
    await button(page, 'Continue to write your confession').tap();
    await expect(alert(page)).toHaveText('Type a name first. Anything works.');
    await check(page, 'name-blank');
    await nameBox(page).fill(`${LONGEST_NAME}W`);
    await button(page, 'Continue to write your confession').tap();
    await expect(alert(page)).toHaveText("That's over 40 characters. Shorten it a little and try again.");
    await check(page, 'name-too-long');
});

test('Write', async ({ page }) => {
    await writeAs(page, LONGEST_NAME);
    await button(page, 'Criticism').tap();
    await check(page, 'write');

    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toHaveText(BLANK);
    await check(page, 'write-blank');

    await box(page).fill('Salamat, Onin. '.repeat(310));
    await check(page, 'write-counter');
    await box(page).fill('Salamat, Onin. '.repeat(334));
    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toHaveText(TOO_LONG);
    await check(page, 'write-too-long');

    await page.setExtraHTTPHeaders({ 'X-Test-Database-Down': '1' });
    await box(page).fill(LONG_TEXT);
    await button(page, 'Send to ONIN').tap();
    await check(page, 'write-confirm');
    await button(page, 'Yes, send it').tap();
    await expect(alert(page)).toHaveText(NOT_SENT);
    await check(page, 'write-not-sent');

    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await button(page, 'Yes, send it').tap();
    await expect(alert(page)).toHaveText(CLOSED);
    await check(page, 'write-switched-off');
});

test('the door after sending', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await writeAs(page, 'Secret Admirer');
    // Opened without the script, it stays, so there's time to look at it. answer.spec.js covers
    // the real one.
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

    await writeAs(page, 'Seatmate');
    await sendAndWait(page, unique());
    await writeAs(page, LONGEST_NAME);
    await sendAndWait(page, unique(LONG_TEXT));
    await check(page, 'sent');

    await button(page, 'My confessions').tap();
    await expect(page.getByRole('listitem')).toHaveCount(2);
    await check(page, 'mine');
    await page.getByText('Hide from this device').tap();
    await expect(button(page, 'Yes, hide them')).toBeVisible();
    await check(page, 'mine-hide');
});

test('switched off', async ({ page }) => {
    // So the animation on Welcome can't be halfway through a move while it's checked.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await writeAs(page, 'Secret Admirer');
    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });

    for (const [path, name] of [
        ['/', 'welcome'],
        ['/name', 'name'],
        ['/write', 'write'],
        ['/mine', 'mine'],
    ]) {
        await page.goto(path);
        await expect(page.getByText(CLOSED)).toBeVisible();
        await check(page, `switched-off-${name}`);
    }

    // Someone who had just sent one.
    await page.setExtraHTTPHeaders({});
    await page.goto('/write');
    await sendAndWait(page, unique());
    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await page.goto('/sent');
    await expect(page.getByText(CLOSED)).toBeVisible();
    await check(page, 'switched-off-sent');
});

test("Onin's login", async ({ page }) => {
    await page.goto('/admin/login');
    await check(page, 'login');
    for (let i = 0; i < 5; i++) {
        await typeLogin(page, `${'someone.with.a.long.name'.repeat(2)}@example.com`, 'another password');
        await expect(alert(page)).toHaveText("That email or password isn't right. Try again.");
    }
    await check(page, 'login-wrong');
    await typeLogin(page, 'someone@example.com', 'another password');
    await expect(alert(page)).toHaveText('Too many failed logins. Wait 15 minutes and try again.');
    await check(page, 'login-too-many');
});

test("Onin's page", async ({ page, save }) => {
    const id = unique('').trim();
    await logIn(page, id);
    await check(page, 'admin-empty');

    await save([
        [LONGEST_NAME, LONG_TEXT],
        ['Seatmate', 'It bothered me when you stopped replying. I thought I did something wrong. '.repeat(3)],
        ['Secret Admirer', 'Salamat, Onin. You helped me more than you know.'],
        ['Ñ 😀', `=1+1\n\n\n${'w'.repeat(300)}`],
        ...Array.from({ length: 22 }, (_, i) => [`Sender ${i + 1}`, 'Salamat, Onin.']),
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

    const row = page.getByRole('row').filter({ has: page.locator('bdi', { hasText: 'Seatmate' }) });
    await row.locator('.delete summary').tap();
    await expect(row.getByText("Delete this? You can't get it back.")).toBeVisible();
    await check(page, 'admin-delete');

    await page.getByRole('link', { name: 'Older' }).tap();
    await expect(page.getByText('Page 2 of 2')).toBeVisible();
    await check(page, 'admin-last-page');
});

test("pictures from before, and Onin's page while switched off", async ({ addPictures, browser, page }) => {
    const text = unique();
    const sender = await (await browser.newContext()).newPage();
    await writeAs(sender, 'Secret Admirer');
    await sendAndWait(sender, text);
    // Upright, wide, very tall and tiny.
    await addPictures(text, [[300, 400], [1200, 400], [100, 1500], [2, 2]]);

    await logIn(page, text, { 'X-Test-Switched-Off': '1' });
    await expect(page.getByText('Accept new confessions: OFF')).toBeVisible();
    await allLoaded(page.locator('td img'));
    await check(page, 'admin-pictures');
});

test('the error pages', async ({ page }) => {
    await page.goto('/no-such-page');
    await expect(page.getByRole('heading', { name: 'Page not found' })).toBeVisible();
    await check(page, 'error-not-found');

    await page.goto('/_test/expired');
    await expect(page.getByRole('heading', { name: 'This page has expired' })).toBeVisible();
    await check(page, 'error-expired');

    await page.setExtraHTTPHeaders({ 'X-Test-Database-Down': '1' });
    await page.goto('/');
    await expect(page.getByRole('heading', { name: 'Something went wrong' })).toBeVisible();
    await check(page, 'error-server');

    await page.setExtraHTTPHeaders({});
    await button(page, 'Go to the first page').tap();
    await expect(button(page, 'Say it Anonymously')).toBeVisible();
});

test('every public screen starts with the logo and the way to My confessions', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');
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

    // On a phone it sits under the main button on Welcome, above the animation.
    await page.goto('/');
    const [start, mine, animation] = await Promise.all(
        [
            button(page, 'Say it Anonymously'),
            page.getByRole('main').getByRole('link', { name: 'My confessions' }),
            page.getByRole('region', { name: 'How it works' }),
        ].map((part) => part.boundingBox()),
    );
    expect(mine.y).toBeGreaterThan(start.y + start.height);
    expect(mine.y + mine.height).toBeLessThan(animation.y);
});

test('the keyboard gets to every control, and a line shows where it is', async ({ page, browserName }) => {
    // Safari skips links, unless someone turns that off in its settings. A test can't.
    const reachable = (browserName === 'webkit' ? '' : 'a, ') + 'button, summary, input, textarea';
    // The color of the text, and white on the red bar. check() measures how well those stand out.
    const LINE = { light: 'solid 3px rgb(20, 20, 20)', dark: 'solid 3px rgb(244, 244, 242)' };
    const LINE_ON_RED = 'solid 3px rgb(255, 255, 255)';
    // The last row of a slip fills it up to its own line, so its line is inside the red.
    const RED = '.bar *, .slip .button-main';
    const tabThrough = async (paths, prepare = async () => {}) => {
        for (const [path, colorScheme] of paths.flatMap((path) => [[path, 'light'], [path, 'dark']])) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
            await page.goto(path);
            await prepare();
            const controls = page.locator(reachable).filter({ visible: true });
            const lines = [];

            for (let i = await controls.count(); i > 0; i--) {
                await page.keyboard.press('Tab');
                lines.push(await page.evaluate(() => {
                    const one = document.activeElement;
                    // For an input on the slip, the line goes around its whole box.
                    const { outlineStyle, outlineWidth, outlineColor } = getComputedStyle(one.closest('.slip-field') ?? one);
                    const name = (one.getAttribute('aria-label') ?? (one.textContent.trim() || one.name)).slice(0, 30);

                    return [name, `${outlineStyle} ${outlineWidth} ${outlineColor}`];
                }));
            }

            const names = await controls.evaluateAll(
                (all, red) =>
                    all.map((one) => [
                        (one.getAttribute('aria-label') ?? (one.textContent.trim() || one.name)).slice(0, 30),
                        one.matches(red),
                    ]),
                RED,
            );
            expect(lines, `${path} in ${colorScheme}`).toEqual(
                names.map(([name, isOnRed]) => [name, isOnRed ? LINE_ON_RED : LINE[colorScheme]]),
            );
        }
    };

    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, unique());
    await tabThrough(['/', '/name', '/write', '/sent', '/mine', '/privacy', '/admin/login']);
    // Opened by the script, so the keyboard starts at the top of the page.
    await tabThrough(['/mine'], () => page.locator('.hide').evaluate((details) => (details.open = true)));
});

test('check 17: from 900 px the button is left of the animation, and below that it comes first', async ({ page }) => {
    await page.goto('/');
    const howTo = page.getByRole('region', { name: 'How it works' });
    const areas = () => Promise.all([button(page, 'Say it Anonymously'), howTo].map((part) => part.boundingBox()));

    for (const width of [320, 390, 768, 899]) {
        await page.setViewportSize({ width, height: 640 });
        const [start, animation] = await areas();
        expect(start.y + start.height, `at ${width} px`).toBeLessThan(animation.y);
        // Nobody has to scroll to find it.
        expect(start.y + start.height, `at ${width} px`).toBeLessThan(640);
    }

    for (const width of [900, 1024, 1440]) {
        await page.setViewportSize({ width, height: 640 });
        const [start, animation] = await areas();
        expect(start.x + start.width, `at ${width} px`).toBeLessThan(animation.x);
        expect(start.y, `at ${width} px`).toBeGreaterThan(animation.y);
        expect(start.y + start.height, `at ${width} px`).toBeLessThan(640);
    }
});

test('on a phone, the box for the name and the button under it are on the first screen', async ({ page }) => {
    await page.goto('/name');

    for (const width of [320, 360, 390]) {
        await page.setViewportSize({ width, height: 640 });
        const [name, next] = await Promise.all(
            [nameBox(page), button(page, 'Continue to write your confession')].map((part) => part.boundingBox()),
        );
        expect(next.y, `at ${width} px`).toBeGreaterThan(name.y + name.height);
        expect(next.y + next.height, `at ${width} px`).toBeLessThan(640);
    }
});

test('on a phone, the box to write in starts on the first screen', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');

    for (const width of [360, 390]) {
        await page.setViewportSize({ width, height: 640 });
        const { y } = await box(page).boundingBox();
        // With room for the first line.
        expect(y + 32, `at ${width} px`).toBeLessThan(640);
    }
});

test('on a phone, "Send to ONIN" stays in sight above the keyboard and never hides the text', async ({ page }) => {
    const LINE = 32;
    const SPACE_ABOVE = 3;
    // What an open keyboard leaves of the screen.
    const height = 300;
    await writeAs(page, 'Secret Admirer');
    await box(page).tap();
    await page.setViewportSize({ width: 360, height });

    for (let line = 1; line <= 10; line++) {
        await page.keyboard.type(`${line > 1 ? '\n' : ''}Line ${line}`);
        const [text, send] = await Promise.all([box(page), button(page, 'Send to ONIN')].map((part) => part.boundingBox()));
        const endOfText = text.y + SPACE_ABOVE + line * LINE;

        expect(send.y + send.height, `line ${line}`).toBeLessThanOrEqual(height);
        expect(endOfText, `line ${line}`).toBeLessThanOrEqual(send.y);
        expect(endOfText - LINE, `line ${line}`).toBeGreaterThanOrEqual(0);
    }
});

async function allLoaded(images) {
    await expect(images).toHaveCount(4);
    for (const image of await images.all()) {
        await image.scrollIntoViewIfNeeded();
        await expect(image).toHaveJSProperty('complete', true);
    }
}
