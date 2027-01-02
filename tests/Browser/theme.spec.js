import { WALL } from './layout.js';
import { button, expect, logIn, sendAndWait, test, unique, writeAs } from './site.js';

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
                // It couldn't do anything here.
                await expect(button(fromServer, phone === 'light' ? 'Light' : 'Dark')).toBeHidden();
                await page.goto(path);
                expect(await wall(page), path).toBe(chosen);
                expect(new URL(page.url()).pathname).toBe(path);
            }

            await noScript.close();
        };

        await writeAs(page, 'Secret Admirer');
        await sendAndWait(page, text);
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
        // Only the other choice is there to tap.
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
    await expect(button(page, 'Say it Anonymously')).toBeVisible();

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

test('check 18: only the moon or only the sun shows, at every width', async ({ page }) => {
    const icons = page.getByRole('banner').locator('svg').filter({ visible: true });
    const sun = icons.filter({ has: page.locator('circle') });

    for (const width of [360, 1024]) {
        await page.setViewportSize({ width, height: 640 });
        await page.goto('/');
        await expect(icons, `at ${width} px`).toHaveCount(1);
        await expect(sun, `at ${width} px`).toHaveCount(0);

        await button(page, 'Dark').tap();
        await expect(icons, `at ${width} px`).toHaveCount(1);
        await expect(sun, `at ${width} px`).toHaveCount(1);
        await button(page, 'Light').tap();
    }
});

test('the light/dark button works with the keyboard and keeps its place', async ({ page }) => {
    await page.goto('/');
    await button(page, 'Dark').press('Enter');
    expect(await wall(page)).toBe(WALL.dark);
    await expect(button(page, 'Light')).toBeFocused();

    await page.keyboard.press('Enter');
    expect(await wall(page)).toBe(WALL.light);
    await expect(button(page, 'Dark')).toBeFocused();
});

test('"never" in the first heading is red in both themes, in a font of its own', async ({ page }) => {
    const loadedFonts = () =>
        page.evaluate(async () => {
            await document.fonts.ready;

            return [...document.fonts].filter(({ status }) => status === 'loaded').map(({ family }) => family.replaceAll('"', ''));
        });

    await page.goto('/');
    const never = page.getByRole('heading', { name: 'Say what you never could.' }).getByText('never', { exact: true });

    for (const [phone, red] of [
        ['light', 'rgb(207, 16, 32)'],
        ['dark', 'rgb(255, 68, 80)'],
    ]) {
        await page.emulateMedia({ colorScheme: phone });
        await expect(never).toHaveCSS('color', red);
    }

    await expect(never).toHaveCSS('font-family', /^"?Instrument Serif/);
    expect(await loadedFonts()).toContain('Instrument Serif');

    // No other page has to load it.
    await page.goto('/name');
    expect(await loadedFonts()).toContain('Archivo Variable');
    expect(await loadedFonts()).not.toContain('Instrument Serif');
});

test('the logo can be seen in both themes', async ({ page }) => {
    await page.goto('/');
    const logo = page.locator('.logo img');

    // One logo, with white letters, on a bar that is red in both.
    for (const phone of ['dark', 'light']) {
        await page.emulateMedia({ colorScheme: phone });
        await expect(logo).toBeVisible();
        await expect(page.getByRole('banner')).toHaveCSS('background-color', 'rgb(207, 16, 32)');
    }

    await expect(logo).toHaveAttribute('src', '/logo/logo.svg');
    expect(await logo.evaluate((image) => image.naturalWidth)).toBeGreaterThan(0);
});
