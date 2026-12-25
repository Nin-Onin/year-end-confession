import { box, button, expect, logIn, send, sendAndGetCode, sentHeading, test, unique, writeAs } from './site.js';

/*
 * On a real phone, Back can show a page straight from memory, exactly as it was
 * left. Playwright's browsers never do, so these tests act it out: the next page
 * never arrives, and this one is told it has just come back from memory.
 */

const NO_CONTENT = 204; // Tells the browser to stay where it is.

/** Returns what is on the screen right after, before the server could answer. */
const comeBackFromMemory = (page) =>
    page.evaluate(() => {
        window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }));

        return document.documentElement.innerText;
    });

test('check 7: a Write page back from memory is empty and sends again', async ({ page, savedRows }) => {
    const mark = unique();
    await writeAs(page, 'Secret Admirer');
    const leaving = page.waitForResponse('**/sent');
    await page.route('**/sent', (route) => route.fulfill({ status: NO_CONTENT }));
    await send(page, `${mark} First`);
    await leaving;
    await expect(box(page)).toHaveValue('');

    await page.unroute('**/sent');
    await comeBackFromMemory(page);
    // The page that was torn off is whole again.
    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
    await send(page, `${mark} Second`);
    await expect(sentHeading(page)).toBeVisible();

    expect((await savedRows(mark)).map((row) => row.confession)).toEqual([`${mark} First`, `${mark} Second`]);
});

test('check 13: My confessions back from memory shows nothing after hiding', async ({ page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await sendAndGetCode(page, text);
    await button(page, 'My confessions').tap();
    await page.getByText('Hide from this device').tap();

    // The server does hide them, but this page never hears back.
    const hidden = page.waitForResponse('**/mine/hide');
    await page.route('**/mine/hide', async (route) => {
        await route.fetch({ maxRedirects: 0 });
        await route.fulfill({ status: NO_CONTENT });
    });
    await button(page, 'Hide').tap();
    await hidden;
    await expect(page.getByText(text)).toBeVisible();

    expect(await comeBackFromMemory(page)).toBe('');
    await expect(page.getByText('Nothing here yet.')).toBeVisible();
    await expect(page.getByText(text)).toHaveCount(0);
});

test('check 14: the admin page back from memory shows nothing after logging out', async ({ page, save }) => {
    const text = unique();
    await save([{ anonymous_name: 'Secret Admirer', confession: text }]);
    await logIn(page, text);

    // The server does log Onin out, but this page never hears back.
    const loggedOut = page.waitForResponse('**/admin/logout');
    await page.route('**/admin/logout', async (route) => {
        await route.fetch({ maxRedirects: 0 });
        await route.fulfill({ status: NO_CONTENT });
    });
    await button(page, 'Log out').tap();
    await loggedOut;
    await expect(page.getByText(text)).toBeVisible();

    expect(await comeBackFromMemory(page)).toBe('');
    await expect(page).toHaveURL('/admin/login');
});
