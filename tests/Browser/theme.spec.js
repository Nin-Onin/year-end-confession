import { WALL } from './layout.js';
import { button, expect, logIn, sendAndGetCode, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, section 15, check 18: light and dark. The tests in screens.spec.js look at every
 * screen in both.
 */

const wall = (page) => page.evaluate(() => getComputedStyle(document.documentElement).backgroundColor);

for (const [phone, choice] of [
    ['light', 'Dark'],
    ['dark', 'Light'],
]) {
    test(`check 18: ${choice} on a ${phone} phone is on every screen from the start`, async ({ browser, context, page }) => {
        const chosen = WALL[choice.toLowerCase()];
        const text = unique();

        await page.emulateMedia({ colorScheme: phone });
        await page.goto('/');
        expect(await wall(page)).toBe(WALL[phone]);
        await button(page, choice).tap();
        expect(await wall(page)).toBe(chosen);

        // With scripts turned off, a page shows only what the server sent. If that is right,
        // the wrong theme can't flash.
        const look = async (paths) => {
            const cookies = await context.storageState();
            const noScript = await browser.newContext({ storageState: cookies, colorScheme: phone, javaScriptEnabled: false });
            const fromServer = await noScript.newPage();

            for (const path of paths) {
                await fromServer.goto(path);
                expect(await wall(fromServer), `${path} from the server`).toBe(chosen);
                await page.goto(path);
                expect(await wall(page), path).toBe(chosen);
                expect(new URL(page.url()).pathname).toBe(path);
            }

            await noScript.close();
        };

        await writeAs(page, 'Secret Admirer');
        await sendAndGetCode(page, text);
        await look(['/', '/name', '/write', '/sent', '/mine', '/privacy', '/no-such-page', '/admin/login']);
        await logIn(page, text);
        await look(['/admin']);
    });
}

test('check 18: until someone chooses, the page follows the phone', async ({ page }) => {
    await page.goto('/');

    for (const [phone, other, current] of [
        ['dark', 'Light', 'Dark'],
        ['light', 'Dark', 'Light'],
    ]) {
        await page.emulateMedia({ colorScheme: phone });
        await expect.poll(() => wall(page)).toBe(WALL[phone]);
        // On a phone, only the other choice is there to tap.
        await expect(button(page, other)).toBeVisible();
        await expect(button(page, current)).toBeHidden();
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

    await page.getByRole('link', { name: 'What Onin can see' }).tap();
    await expect(page.getByRole('heading', { name: 'What Onin can see' })).toBeVisible();
    await button(page, 'Dark').tap();
    await page.goBack();
    await expect(button(page, 'Message as Anonymous')).toBeVisible();

    expect(await page.evaluate(() => window.startsIn)).toBe('dark');
});

test('check 18: a page back from memory gets the last choice', async ({ baseURL, context, page }) => {
    await page.goto('/');
    expect(await wall(page)).toBe(WALL.light);

    // Someone chose Dark on the next page and went back. See back-button.spec.js.
    await context.addCookies([{ name: 'theme', value: 'dark', url: baseURL }]);
    await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));

    expect(await wall(page)).toBe(WALL.dark);
    await expect(button(page, 'Light')).toBeVisible();
});

test('on a wide screen, the one that is on is solid and the other one is an outline', async ({ page }) => {
    await page.setViewportSize({ width: 1024, height: 640 });
    await page.goto('/');
    const icon = (name) => button(page, name).locator('svg');

    for (const [on, off] of [
        ['Dark', 'Light'],
        ['Light', 'Dark'],
    ]) {
        await button(page, on).tap();
        await expect(icon(on)).not.toHaveCSS('fill', 'none');
        await expect(icon(off)).toHaveCSS('fill', 'none');
    }
});

test('the switch works with the keyboard and says which one is on', async ({ page }) => {
    await page.goto('/');
    await button(page, 'Dark').press('Enter');
    expect(await wall(page)).toBe(WALL.dark);
    // On a phone "Light" takes the place of "Dark", so the keyboard goes there too.
    await expect(button(page, 'Light')).toBeFocused();

    await page.setViewportSize({ width: 1024, height: 640 });
    await expect(button(page, 'Dark')).toHaveAttribute('aria-pressed', 'true');
    await button(page, 'Light').press('Enter');
    expect(await wall(page)).toBe(WALL.light);
    await expect(button(page, 'Light')).toBeFocused();
    await expect(button(page, 'Light')).toHaveAttribute('aria-pressed', 'true');
    await expect(button(page, 'Dark')).toHaveAttribute('aria-pressed', 'false');
});
