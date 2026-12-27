import { box, button, expect, logIn, newYear, send, sendAndWait, test, unique, writeAs } from './site.js';

/*
 * On a real phone, Back can show a page straight from memory, exactly as it was
 * left. Playwright's browsers never do, so these tests act it out: the next page
 * never arrives, and this one is told it has just come back from memory.
 */

const NO_CONTENT = 204; // Tells the browser to stay where it is.

/** Returns what is on the screen right after, before the server could answer. */
const comeBackFromMemory = (page) =>
    page.evaluate(() => {
        window.dispatchEvent(new PageTransitionEvent('pagehide', { persisted: true }));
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
    // The pop-up stays until the next page is there.
    await expect(newYear(page)).toBeVisible();

    await page.unroute('**/sent');
    await comeBackFromMemory(page);
    await expect(newYear(page)).toBeHidden();
    await expect(box(page)).toHaveValue('');
    await expect(button(page, 'Sending…')).toHaveCount(0);
    await sendAndWait(page, `${mark} Second`);

    expect((await savedRows(mark)).map((row) => row.confession)).toEqual([`${mark} First`, `${mark} Second`]);
});

test('someone who leaves during the pop-up and comes back finds an empty Write page', async ({ page, savedRows }) => {
    const text = unique();
    await page.clock.install();
    await writeAs(page, 'Secret Admirer');
    await send(page, text);
    await expect(newYear(page)).toBeVisible();

    await comeBackFromMemory(page);
    await expect(newYear(page)).toBeHidden();
    await expect(box(page)).toHaveValue('');

    // Sent doesn't open by itself anymore.
    await page.clock.fastForward(10_000);
    await expect(button(page, 'Send to ONIN')).toBeVisible();
    await expect(page).toHaveURL('/write');
    expect(await savedRows(text)).toHaveLength(1);
});

test('check 13: My confessions back from memory shows nothing after logging out', async ({ context, page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, text);
    await button(page, 'My confessions').tap();
    await expect(page.getByText(text)).toBeVisible();

    // From here, someone goes to Welcome and logs out. A second tab does that, because this
    // page has to stay as it was left. Then this tab gets what the other one remembers.
    const next = await context.newPage();
    await next.goto('/');
    await button(next, 'Log out').tap();
    await expect(button(next, 'Continue with Google')).toBeVisible();
    const remembered = await next.evaluate(() => Object.entries(sessionStorage));
    expect(remembered).toHaveLength(1);
    await page.evaluate((all) => all.forEach(([name, value]) => sessionStorage.setItem(name, value)), remembered);
    await expect(page.getByText(text)).toBeVisible();

    expect(await comeBackFromMemory(page)).toBe('');
    await expect(page.getByText('Log in to read what you sent.')).toBeVisible();
    await expect(page.getByText(text)).toHaveCount(0);
});

test('check 14: the admin page back from memory shows nothing after logging out', async ({ page, save }) => {
    const text = unique();
    await save([{ preferred_name: 'Secret Admirer', confession: text }]);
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
