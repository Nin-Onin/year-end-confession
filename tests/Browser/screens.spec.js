import { check } from './layout.js';
import {
    alert,
    box,
    button,
    CLOSED,
    expect,
    LOGGED_OUT,
    logIn,
    logInWithGoogle,
    LOGIN_FAILED,
    nameBox,
    newYear,
    NOT_SENT,
    sendAndWait,
    someEmail,
    test,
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
const longEmail = () => someEmail('maria.clara.santos.de.la.cruz.of.a.very.long.family.');
const LONG_TEXT = `Salamat, Onin.\n\nhttps://example.com/${'a-very-long-address/'.repeat(8)}\n\n${'You helped me more than you know. '.repeat(6)}`;

test('the login page', async ({ browser, page }) => {
    await page.goto('/');
    await check(page, 'google-login');

    // On this phone screen, nobody has to scroll to find the button.
    for (const width of [320, 390, 768, 1024, 1440]) {
        await page.setViewportSize({ width, height: 640 });
        const { y, height } = await button(page, 'Continue with Google').boundingBox();
        expect(y + height, `at ${width} px`).toBeLessThan(640);
    }

    await button(page, 'Continue with Google').tap();
    await page.getByRole('link', { name: 'Cancel' }).tap();
    await expect(alert(page)).toHaveText(LOGIN_FAILED);
    await check(page, 'google-login-failed');

    await logInWithGoogle(page, someEmail());
    await page.goto('/');
    await button(page, 'Log out').tap();
    // The same page again, with nothing more on it.
    await expect(button(page, 'Continue with Google')).toBeVisible();
    await expect(page.getByText("You're logged out")).toHaveCount(0);

    const instagram = await browser.newContext({
        userAgent:
            'Mozilla/5.0 (Linux; Android 14; SM-A546E Build/UP1A.231005.007; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/131.0.6778.135 Mobile Safari/537.36 Instagram 361.0.0.46.88 Android',
    });
    const inside = await instagram.newPage();
    await inside.goto('/');

    // The app's own bars take a part of the screen, so this one is less high.
    for (const width of [320, 360, 390, 768]) {
        await inside.setViewportSize({ width, height: 560 });
        const { y, height } = await button(inside, 'Continue with Google').boundingBox();
        expect(y + height, `inside Instagram at ${width} px`).toBeLessThan(560);
    }

    // Nothing opens here after a tap, so the page says how to go on.
    await button(inside, 'Continue with Google').click();
    await expect(button(inside, 'Copy link')).toBeVisible();
    await check(inside, 'google-login-in-instagram');
});

test('the login page inside any other app', async ({ browser }) => {
    const other = await browser.newContext({
        userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/22B83',
    });
    const page = await other.newPage();
    await page.goto('/');
    await expect(button(page, 'Copy link')).toBeVisible();
    await check(page, 'google-login-in-another-app');
});

test('Welcome', async ({ page }) => {
    // So the animation can't be halfway through a move while it's checked.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await logInWithGoogle(page, longEmail());
    await page.goto('/');
    await expect(button(page, 'Message to Onin')).toBeVisible();
    await check(page, 'welcome');
});

test('Name and What Onin can see', async ({ page }) => {
    await page.goto('/privacy');
    await check(page, 'privacy');

    await logInWithGoogle(page, someEmail());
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

test('Write', async ({ context, page }) => {
    await logInWithGoogle(page, longEmail());
    await writeAs(page, LONGEST_NAME);
    await button(page, 'Criticism').tap();
    await check(page, 'write');

    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toHaveText('Write something first.');
    await check(page, 'write-blank');

    await box(page).fill('Salamat, Onin. '.repeat(310));
    await check(page, 'write-counter');
    await box(page).fill('Salamat, Onin. '.repeat(334));
    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toContainText("That's over 5,000 characters.");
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

    await page.setExtraHTTPHeaders({});
    await page.reload();
    await context.clearCookies({ name: 'sender' });
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();
    await expect(alert(page)).toHaveText(LOGGED_OUT);
    await check(page, 'write-logged-out');
});

test('the pop-up after sending', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await writeAs(page, 'Secret Admirer');
    // Without the script it stays open, so there's time to look at it. new-year.spec.js covers
    // the real one.
    await page.locator('[data-new-year]').evaluate((popUp) => (popUp.hidden = false));
    await expect(newYear(page)).toBeVisible();
    await check(page, 'new-year');
});

test('Sent and My confessions', async ({ page }) => {
    await page.goto('/mine');
    await check(page, 'mine-before-the-login');

    await logInWithGoogle(page, longEmail());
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
});

test('switched off', async ({ page }) => {
    // So the animation on Welcome can't be halfway through a move while it's checked.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await page.goto('/');
    await expect(page.getByText(CLOSED)).toBeVisible();
    await check(page, 'switched-off-google-login');

    await page.setExtraHTTPHeaders({});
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

test("Onin's page", async ({ page, request, save }) => {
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
        confessed_at: new Date(Date.UTC(2026, 11, 28, 13, 14) - i * 3_600_000).toISOString(),
        google_name: i === 0 ? null : 'Maria Clara Santos',
        google_email: i === 0 ? longEmail() : 'maria.santos@gmail.com',
    })));
    expect(await request.post('/_test/save-old', {
        data: { preferred_name: 'From before', confession: `Without an account.\n${id}`, confessed_at: '2026-12-28 12:30:00+00' },
    })).toBeOK();
    await page.goto('/admin');
    await expect(page.getByText('Page 1 of 2')).toBeVisible();
    await check(page, 'admin');

    while ((await button(page, 'Read all').count()) > 0) {
        await button(page, 'Read all').first().tap();
    }
    await check(page, 'admin-read-all');

    const row = (name) => page.getByRole('row').filter({ has: page.locator('bdi', { hasText: name }) });
    for (const name of [LONGEST_NAME, 'Secret Admirer']) {
        await row(name).locator('.sender summary').tap();
        await expect(row(name).getByRole('link', { name: /@gmail\.com/ })).toBeVisible();
    }
    await check(page, 'admin-accounts');

    await row('Seatmate').locator('.delete summary').tap();
    await expect(row('Seatmate').getByText("Delete this? You can't get it back.")).toBeVisible();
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
    await expect(button(page, 'Continue with Google')).toBeVisible();
});

test('every public screen starts with the logo and the way to My confessions', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, unique());
    const top = page.getByRole('banner');
    const link = (name) => top.getByRole('link', { name, exact: true });
    const checkTop = async (screen) => {
        await page.setViewportSize({ width: 1024, height: 640 });
        await expect(link('Say It to Onin'), screen).toHaveAttribute('href', '/');
        await expect(link('My confessions'), screen).toHaveAttribute('href', '/mine');

        await page.setViewportSize({ width: 360, height: 640 });
        await expect(link('Say It to Onin'), screen).toHaveAttribute('href', '/');
        await expect(link('My confessions'), screen).toHaveCount(0);
    };

    for (const path of ['/', '/name', '/write', '/sent', '/mine', '/privacy', '/no-such-page']) {
        await page.goto(path);
        await checkTop(path);
    }

    // On a phone it sits under the main button on Welcome, above the animation.
    await page.goto('/');
    const [start, mine, animation] = await Promise.all(
        [
            button(page, 'Message to Onin'),
            page.getByRole('main').getByRole('link', { name: 'My confessions' }),
            page.getByRole('region', { name: 'How it works' }),
        ].map((part) => part.boundingBox()),
    );
    expect(mine.y).toBeGreaterThan(start.y + start.height);
    expect(mine.y + mine.height).toBeLessThan(animation.y);

    await button(page, 'Log out').tap();
    await expect(button(page, 'Continue with Google')).toBeVisible();
    await checkTop('the login page');
});

test('the keyboard gets to every control, and a line shows where it is', async ({ page, browserName }) => {
    // Safari skips links, unless someone turns that off in its settings. A test can't.
    const reachable = (browserName === 'webkit' ? '' : 'a, ') + 'button, summary, input, textarea';
    // The color of the text, and white on the red bar. check() measures how well those stand out.
    const LINE = { light: 'solid 3px rgb(20, 20, 20)', dark: 'solid 3px rgb(244, 244, 242)' };
    const LINE_ON_RED = 'solid 3px rgb(255, 255, 255)';
    // The last row of a slip fills it up to its own line, so its line is inside the red.
    const RED = '.bar *, .slip .button-main';
    const tabThrough = async (paths) => {
        for (const [path, colorScheme] of paths.flatMap((path) => [[path, 'light'], [path, 'dark']])) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
            await page.goto(path);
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

    // The login page, and then everything behind it.
    await tabThrough(['/']);
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, unique());
    await tabThrough(['/', '/name', '/write', '/sent', '/mine', '/privacy', '/admin/login']);
});

test('check 17: from 900 px the button is left of the animation, and below that it comes first', async ({ page }) => {
    await logInWithGoogle(page, someEmail());
    await page.goto('/');
    const howTo = page.getByRole('region', { name: 'How it works' });
    const areas = () => Promise.all([button(page, 'Message to Onin'), howTo].map((part) => part.boundingBox()));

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
    await logInWithGoogle(page, someEmail());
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
