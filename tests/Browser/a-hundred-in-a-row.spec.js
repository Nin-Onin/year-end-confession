import { box, button, expect, test, unique, writeAs } from './site.js';

/*
 * This takes the longest, so it comes first in the alphabet: the tests start in
 * that order, and all the others run beside it.
 */

test('check 10: one browser sends 100 in a row', async ({ browserName, page, savedRows }) => {
    test.skip(browserName !== 'chromium', 'Any limit would be on the server, so one browser is enough.');
    test.setTimeout(300_000);
    const mark = unique();
    const confessions = Array.from({ length: 100 }, (_, i) => `${mark} Confession ${i + 1}`);

    // Saves a minute: the page doesn't tear off each time.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await writeAs(page, 'Secret Admirer');

    for (const confession of confessions) {
        await box(page).fill(confession);
        // With the keyboard, which doesn't have to wait for a double tap to pass.
        await button(page, 'Send to ONIN').press('Enter');
        await button(page, 'Yes, send it').press('Enter');
        // A warning or a wait would keep it from reaching the Sent page.
        await page.waitForURL('**/sent');
        await button(page, 'Write another').tap();
        await page.waitForURL('**/write');
    }

    expect((await savedRows(mark)).map((row) => row.confession)).toEqual(confessions);
});
