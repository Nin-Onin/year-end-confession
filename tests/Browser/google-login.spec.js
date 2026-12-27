import {
    alert,
    box,
    button,
    CLOSED,
    expect,
    expectAccount,
    goOnToSent,
    LOGGED_OUT,
    logInWithGoogle,
    LOGIN_FAILED,
    MESSENGER_ON_ANDROID,
    nameBox,
    passGoogle,
    send,
    sendAndWait,
    sentHeading,
    someEmail,
    test,
    typeName,
    unique,
    writeAs,
} from './site.js';

/*
 * SPEC.md, checks 29 and 31: the login page and Google's login, as far as a browser is needed.
 * A page of the test server plays Google's part. tests/Feature/GoogleLoginTest.php covers the
 * real one's.
 */

const heading = (page) => page.getByRole('heading', { level: 1 });

test('check 31: the link opens the login page, and Welcome comes after it', async ({ context, page }) => {
    const email = someEmail();

    await page.goto('/');
    await expect(heading(page)).toHaveText('Log in to message Onin');
    await expect(page.getByText('When you send a message, Onin sees your Google name and email')).toBeVisible();
    await expect(button(page, 'Message to Onin')).toHaveCount(0);

    await button(page, 'Continue with Google').tap();
    await passGoogle(page, email);
    await expect(button(page, 'Message to Onin')).toBeVisible();
    await expect(page).toHaveURL('/');
    await expect(heading(page)).not.toHaveText(/Log in/);
    await expect(button(page, 'Continue with Google')).toHaveCount(0);

    // Someone who is still logged in gets Welcome right away.
    const later = await context.newPage();
    await later.goto('/');
    await button(later, 'Message to Onin').tap();
    await expect(nameBox(later)).toBeVisible();
    await expectAccount(later, email);

    await button(page, 'Log out').tap();
    await expect(heading(page)).toHaveText('Log in to message Onin');
});

test('check 31: while switched off, people can still log in to read what they sent', async ({ context, page }) => {
    const text = unique();
    const email = someEmail();
    await logInWithGoogle(page, email);
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, text);
    await context.clearCookies({ name: 'sender' });

    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await page.goto('/');
    await expect(heading(page)).toHaveText('Log in to read what you sent');
    await expect(page.getByText(CLOSED)).toBeVisible();

    await button(page, 'Continue with Google').tap();
    await passGoogle(page, email);
    await expect(button(page, 'Log out')).toBeVisible();
    await expect(page.getByText(CLOSED)).toBeVisible();
    await expect(button(page, 'Message to Onin')).toHaveCount(0);
    await page.getByRole('main').getByRole('link', { name: 'My confessions' }).tap();
    await expect(page.getByText(text)).toBeVisible();
});

test('a cancelled login leads back to where it started, and the next one works', async ({ page }) => {
    const email = someEmail();

    for (const start of ['/', '/mine']) {
        await page.goto(start);
        await button(page, 'Continue with Google').tap();
        await page.getByRole('link', { name: 'Cancel' }).tap();
        await expect(page).toHaveURL(start);
        await expect(alert(page)).toHaveText(LOGIN_FAILED);
    }

    await button(page, 'Continue with Google').tap();
    await passGoogle(page, email);
    await expect(page).toHaveURL('/mine');
    await expect(page.getByText('Nothing sent with this account yet.')).toBeVisible();
    await expect(alert(page)).toHaveCount(0);

    await button(page, 'Message to Onin').tap();
    await expect(nameBox(page)).toBeVisible();
    await expectAccount(page, email);
});

test('without a login, Name, Write and Sent lead to the login page', async ({ page }) => {
    for (const path of ['/name', '/write', '/sent']) {
        await page.goto(path);
        await expect(page).toHaveURL('/');
        await expect(button(page, 'Continue with Google')).toBeVisible();
    }
});

test('someone who was logged out while writing logs in again, and the text is still there', async ({ context, page, savedRows }) => {
    const text = unique('Two lines\nand 😀');
    const email = someEmail();
    await logInWithGoogle(page, email);
    await writeAs(page, 'Secret Admirer');

    // "Log out" in another tab does the same, and so do 30 days.
    await context.clearCookies({ name: 'sender' });
    await send(page, text);
    await expect(alert(page)).toHaveText(LOGGED_OUT);
    await expect(box(page)).toHaveValue(text);
    await expect(button(page, 'Yes, send it')).toBeHidden();
    expect(await savedRows(text)).toHaveLength(0);

    await button(page, 'Continue with Google').tap();
    await passGoogle(page, email);
    await typeName(page, 'Secret Admirer');
    await expect(box(page)).toHaveValue(text);
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();
    await goOnToSent(page);
    expect(await savedRows(text)).toMatchObject([{ preferred_name: 'Secret Admirer', google_email: email }]);
});

test("one person's words never go out under another person's account", async ({ context, page, savedRows }) => {
    const text = unique();
    const [maria, ben] = [someEmail('maria'), someEmail('ben')];
    await logInWithGoogle(page, maria);
    await writeAs(page, 'Secret Admirer');

    // They share a phone, and Ben logs in while Maria's page is still open in another tab.
    const tab = await context.newPage();
    await logInWithGoogle(tab, ben);
    await writeAs(tab, 'Seatmate');

    await send(page, text);
    await expect(alert(page)).toHaveText(LOGGED_OUT);
    await expect(box(page)).toHaveValue(text);
    expect(await savedRows(text)).toHaveLength(0);

    // Maria logs in again in that other tab. Then this page can go on.
    await logInWithGoogle(tab, maria);
    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toHaveCount(0);
    await button(page, 'Yes, send it').tap();
    await goOnToSent(page);
    expect(await savedRows(text)).toMatchObject([{ preferred_name: 'Secret Admirer', google_email: maria }]);
});

test('the login uses this tab only if the browser keeps the text', async ({ browser, page }) => {
    const link = (page) => page.locator('.button-google');
    await writeAs(page, 'Secret Admirer');
    expect(await link(page).getAttribute('target')).toBeNull();

    // Some browsers block this storage. The text would be gone after the login.
    const other = await (await browser.newContext()).newPage();
    await other.addInitScript(() => {
        Object.defineProperty(window, 'sessionStorage', {
            get() {
                throw new Error('Blocked.');
            },
        });
    });
    await writeAs(other, 'Secret Admirer');
    await expect(link(other)).toHaveAttribute('target', '_blank');
});

test.describe('without the script', () => {
    test.use({ javaScriptEnabled: false });

    test('the way from the link to Name works too', async ({ page }) => {
        await page.goto('/');
        await button(page, 'Continue with Google').tap();
        await passGoogle(page, someEmail());
        await button(page, 'Message to Onin').tap();
        await expect(nameBox(page)).toBeVisible();
    });

    test('the login opens in a new tab, and the text stays in this one', async ({ context, page, savedRows }) => {
        const text = unique();
        const email = someEmail();
        await logInWithGoogle(page, email);
        await writeAs(page, 'Secret Admirer');
        await box(page).fill(text);
        await context.clearCookies({ name: 'sender' });
        await button(page, 'Send to ONIN').tap();
        await expect(alert(page)).toHaveText(LOGGED_OUT);

        const opened = context.waitForEvent('page');
        await button(page, 'Continue with Google').tap();
        const tab = await opened;
        await passGoogle(tab, email);
        await expect(nameBox(tab)).toBeVisible();

        await expect(box(page)).toHaveValue(text);
        await button(page, 'Send to ONIN').tap();
        await button(page, 'Yes, send it').tap();
        await expect(sentHeading(page)).toBeVisible();
        expect(await savedRows(text)).toHaveLength(1);
    });
});

/*
 * Inside other apps, Google refuses its login. Messenger, Facebook and Instagram can open it in
 * Chrome or Safari. Only a phone can follow those links, so here nothing opens after a tap.
 */
const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/22B83';
const APPS = {
    'Messenger on Android': [MESSENGER_ON_ANDROID, (login) => `intent://${login}#Intent;scheme=http;package=com.android.chrome;end`],
    'Messenger on an iPhone': [`${IPHONE} [FBAN/MessengerForiOS;FBAV/485.0.0.36.108;FBDV/iPhone15,2]`, (login) => `x-safari-http://${login}`],
    'Facebook on an iPhone': [`${IPHONE} [FBAN/FBIOS;FBAV/485.0.0.36.108;FBDV/iPhone15,2]`, (login) => `x-safari-http://${login}`],
};
const howToGoOn = (page) => page.getByText('To log in, open this page in Chrome or Safari.');

/** Copies the link, with a stand-in, so the tests never touch the real clipboard. */
async function checkCopyLink(page, baseURL, isOverHttps) {
    await button(page, 'Copy link').tap();
    await expect(button(page, 'Copied')).toBeVisible();
    expect(await page.evaluate(() => window.copied)).toBe(isOverHttps ? baseURL : `copy: ${baseURL}`);
    await expect(button(page, 'Copy link')).toBeVisible();
}

/** Browsers offer "navigator.clipboard" only over https and on localhost. */
const fakeClipboard = (page, isOverHttps) =>
    page.addInitScript((isOverHttps) => {
        const writeText = async (text) => (window.copied = text);
        Object.defineProperty(navigator, 'clipboard', { value: isOverHttps ? { writeText } : undefined });

        document.execCommand = (command) => {
            const { value, selectionStart, selectionEnd } = document.activeElement;
            window.copied = `${command}: ${value.slice(selectionStart, selectionEnd)}`;

            return true;
        };
    }, isOverHttps);

for (const [app, [userAgent, linkTo]] of Object.entries(APPS)) {
    test.describe(`inside ${app}`, () => {
        test.use({ userAgent, viewport: { width: 320, height: 560 } });

        test("the link opens the landing page, and the login opens in the phone's own browser", async ({ baseURL, page }) => {
            const { host } = new URL(baseURL);
            await page.addInitScript(() => (window.open = (address) => (window.opened = address)));

            for (const [path, to] of [['/', 'welcome'], ['/mine', 'mine']]) {
                const link = linkTo(`${host}/login/google?to=${to}`);
                await page.goto(path);
                await expect(button(page, 'Continue with Google')).toHaveAttribute('href', link);
                await expect(button(page, 'Continue with Google')).toBeInViewport({ ratio: 1 });
                await expect(howToGoOn(page)).toBeHidden();

                await button(page, 'Continue with Google').tap();
                // The other browser covers the app. Whoever comes back finds the page as it was.
                await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
                await page.waitForTimeout(3000);
                await expect(howToGoOn(page)).toBeHidden();
                expect(await page.evaluate(() => window.opened)).toBe(app.startsWith('Facebook') ? link : undefined);
            }
        });

        test('if nothing opens, the page says how to go on', async ({ baseURL, page }) => {
            await fakeClipboard(page, false);
            await page.addInitScript(() => (window.open = () => null));

            for (const path of ['/', '/mine']) {
                await page.goto(path);
                await button(page, 'Continue with Google').tap();
                await expect(howToGoOn(page)).toBeInViewport({ ratio: 1 });
                await expect(button(page, 'Copy link')).toBeInViewport({ ratio: 1 });
                await checkCopyLink(page, baseURL, false);
            }
        });
    });
}

test.describe('inside any other app', () => {
    test.use({ userAgent: IPHONE });

    for (const isOverHttps of [true, false]) {
        test(`"Copy link" takes the place of the button ${isOverHttps ? 'over https' : 'and works on plain http too'}`, async ({ baseURL, page }) => {
            await fakeClipboard(page, isOverHttps);

            for (const path of ['/', '/mine']) {
                await page.goto(path);
                await expect(howToGoOn(page)).toBeVisible();
                await expect(button(page, 'Continue with Google')).toHaveCount(0);
                await checkCopyLink(page, baseURL, isOverHttps);
            }
        });
    }
});

test('someone who comes from Messenger can log in without opening the site first', async ({ page }) => {
    const email = someEmail();

    await page.goto('/login/google?to=mine');
    await passGoogle(page, email);
    await expect(page).toHaveURL('/mine');
    await expect(page.getByText('Nothing sent with this account yet.')).toBeVisible();
    await expectAccount(page, email);
});
