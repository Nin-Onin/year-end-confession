import { DOOR } from './layout.js';
import { button, expect, logIn, sendAndWait, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, section 15, check 18: lights on and lights off. The tests in screens.spec.js look at
 * every screen in both.
 */

const door = (page) => page.evaluate(() => getComputedStyle(document.documentElement).backgroundColor);
/** What the switch says while the lights are like this. */
const SWITCH = { light: 'Lights off', dark: 'Lights on' };

for (const [phone, choice] of [
    ['light', 'dark'],
    ['dark', 'light'],
]) {
    test(`check 18: "${SWITCH[phone]}" on a ${phone} phone counts on every screen from the start`, async ({ browser, context, page }) => {
        const chosen = DOOR[choice];
        const text = unique();

        await page.emulateMedia({ colorScheme: phone });
        await page.goto('/');
        expect(await door(page)).toBe(DOOR[phone]);
        await button(page, SWITCH[phone]).tap();
        expect(await door(page)).toBe(chosen);

        // With scripts turned off, a page shows only what the server sent. If that is right,
        // the wrong theme can't flash.
        const look = async (paths) => {
            const cookies = await context.storageState();
            const noScript = await browser.newContext({ storageState: cookies, colorScheme: phone, javaScriptEnabled: false });
            const fromServer = await noScript.newPage();

            for (const path of paths) {
                await fromServer.goto(path);
                expect(await door(fromServer), `${path} from the server`).toBe(chosen);
                // It couldn't do anything here.
                await expect(fromServer.locator('.switch')).toBeHidden();
                await page.goto(path);
                expect(await door(page), path).toBe(chosen);
                expect(new URL(page.url()).pathname).toBe(path);
            }

            await noScript.close();
        };

        await writeAs(page, 'Mango Float');
        await sendAndWait(page, text);
        await look(['/', '/name', '/write', '/sent', '/mine', '/privacy', '/no-such-page', '/admin/login']);
        await logIn(page, text);
        await look(['/admin']);
    });
}

test('check 18: until someone chooses, the page follows the phone', async ({ page }) => {
    await page.goto('/');

    for (const phone of ['dark', 'light', 'dark']) {
        await page.emulateMedia({ colorScheme: phone });
        await expect.poll(() => door(page)).toBe(DOOR[phone]);
        // It says what a tap does.
        await expect(page.locator('.switch')).toHaveText(SWITCH[phone]);
    }
});

test('check 18: Back opens a page in the last choice from the start', async ({ page }) => {
    // Notes the theme before the page's own script can change it.
    await page.addInitScript(() =>
        document.addEventListener('readystatechange', () => {
            window.startsIn ??= document.documentElement.dataset.theme ?? 'the theme of the phone';
        }),
    );
    await page.goto('/');
    expect(await page.evaluate(() => window.startsIn)).toBe('the theme of the phone');

    await page.getByRole('link', { name: 'What can Onin see?' }).tap();
    await expect(page.getByRole('heading', { name: "I can't see you." })).toBeVisible();
    await button(page, 'Lights off').tap();
    await page.goBack();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Knock, knock.');

    expect(await page.evaluate(() => window.startsIn)).toBe('dark');
});

test('check 18: a page back from memory gets the last choice', async ({ baseURL, context, page }) => {
    await page.goto('/');
    expect(await door(page)).toBe(DOOR.light);

    // Someone turned the lights off on the next page and went back. See back-button.spec.js.
    await context.addCookies([{ name: 'theme', value: 'dark', url: baseURL }]);
    await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));

    expect(await door(page)).toBe(DOOR.dark);
    await expect(button(page, 'Lights on')).toBeVisible();
});

test('the light switch works with the keyboard, its lever goes down, and the phone gets the color too', async ({ page }) => {
    const lever = page.locator('.lever');
    // What the phone's own browser paints at its top.
    const colors = () => page.locator('[name="theme-color"]').evaluateAll((all) => all.map(({ content }) => content.toLowerCase()));
    await page.goto('/');
    const up = (await lever.boundingBox()).y;
    expect(new Set(await colors())).toEqual(new Set(['#cf1020']));

    await button(page, 'Lights off').press('Enter');
    expect(await door(page)).toBe(DOOR.dark);
    await expect(button(page, 'Lights on')).toBeFocused();
    expect((await lever.boundingBox()).y).toBeGreaterThan(up + 4);
    expect(new Set(await colors())).toEqual(new Set(['#4a0a11']));

    await page.keyboard.press('Enter');
    expect(await door(page)).toBe(DOOR.light);
    await expect(button(page, 'Lights off')).toBeFocused();
    expect((await lever.boundingBox()).y).toBe(up);
    expect(new Set(await colors())).toEqual(new Set(['#cf1020']));
});

test('the logo can be seen in both themes', async ({ page }) => {
    await page.goto('/');
    const logo = page.locator('.logo img');

    // It has white letters and a dark arrow, so it's always on its own red.
    for (const phone of ['dark', 'light']) {
        await page.emulateMedia({ colorScheme: phone });
        await expect(logo).toBeVisible();
        await expect(logo).toHaveCSS('background-color', 'rgb(207, 16, 32)');
    }

    await expect(logo).toHaveAttribute('src', '/logo/logo.svg');
    expect(await logo.evaluate((image) => image.naturalWidth)).toBeGreaterThan(0);
});
