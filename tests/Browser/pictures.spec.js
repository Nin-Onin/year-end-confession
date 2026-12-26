import { button, expect, sendAndGetCode, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, check 27: senders can't add pictures, and the ones from before still show.
 * tests/Feature/PicturesTest.php covers what the server does.
 */

test('check 27: pictures from before still open, and only for their sender', async ({ addPictures, browser, page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await expect(page.locator('input[type="file"]')).toHaveCount(0);
    await sendAndGetCode(page, text);
    await addPictures(text, [[200, 300], [400, 300]]);

    await button(page, 'My confessions').tap();
    const pictures = page.getByRole('listitem').getByRole('img');
    await expect(pictures).toHaveCount(2);
    for (const [i, width] of [200, 400].entries()) {
        await pictures.nth(i).scrollIntoViewIfNeeded();
        await expect(pictures.nth(i)).toHaveJSProperty('naturalWidth', width);
    }

    const complaints = [];
    page.on('console', (message) => message.type() === 'error' && complaints.push(message.text()));
    const link = page.getByRole('link', { name: 'Picture 1' });
    const address = await link.getAttribute('href');
    await link.tap();
    await expect(page).toHaveURL(address);
    await expect(page.locator('img')).toHaveJSProperty('naturalWidth', 200);
    // The browser's own picture viewer isn't blocked by the site's security policy.
    expect(complaints).toEqual([]);

    const stranger = await (await browser.newContext()).newPage();
    expect((await stranger.goto(address)).status()).toBe(404);
});
